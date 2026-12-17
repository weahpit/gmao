<?php

namespace App\Service\Production;

use App\Entity\Logistique\Dossier;
use App\Entity\Logistique\Magasin;
use App\Entity\User;
use App\Entity\Production\CasierMagasin;
use App\Entity\Production\Lot;
use App\Entity\Production\TransfertLot;
use App\Entity\Production\TransfertLotLigne;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\LockMode;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Fiches de transfert de lots : création à partir des lots disponibles,
 * soumission, validation Direction Logistique / DG puis exécution
 * (stockage en casier ou empotage sur un ordre de transport).
 */
final class TransfertLotService
{
    private const STATUTS_ACTIFS = [TransfertLot::BROUILLON, TransfertLot::EN_ATTENTE, TransfertLot::VALIDE];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MagasinageService $magasinage,
        private readonly LoggerInterface $logger,
        private readonly MailerInterface $mailer,
        private readonly UrlGeneratorInterface $urlGenerator,
        #[Autowire('%mail_from%')] private readonly string $mailFrom = 'support.citrac@ndiasoft.com',
    ) {
    }

    /** @return Lot[] */
    public function lotsDisponibles(Magasin $magasin): array
    {
        return $this->em->createQueryBuilder()
            ->select('l', 'pr', 'po')
            ->from(Lot::class, 'l')
            ->leftJoin('l.code_produit', 'pr')
            ->leftJoin('l.code_proprio', 'po')
            ->where('l.code_magasin = :magasin')
            ->andWhere('l.poids_net_dispo > 0')
            ->andWhere('NOT EXISTS (SELECT c.id FROM ' . CasierMagasin::class . ' c WHERE c.lot = l)')
            ->andWhere('NOT EXISTS (SELECT tl.id FROM ' . TransfertLotLigne::class . ' tl JOIN tl.transfert t WHERE tl.lot = l AND t.statut IN (:actifs))')
            ->setParameter('magasin', $magasin)
            ->setParameter('actifs', self::STATUTS_ACTIFS)
            ->orderBy('l.numero_lot', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return CasierMagasin[] */
    public function casiersLibres(Magasin $magasin): array
    {
        $plan = $this->magasinage->planExistant($magasin);
        if ($plan === null) {
            return [];
        }
        $casiers = $this->em->getRepository(CasierMagasin::class)->findBy(['plan' => $plan, 'lot' => null]);
        usort($casiers, static fn (CasierMagasin $a, CasierMagasin $b): int => strnatcasecmp($a->getNom(), $b->getNom()));

        return $casiers;
    }

    /**
     * Casiers libres de tous les magasins, regroupés par magasin : la fiche
     * peut être stockée dans un magasin différent du magasin source.
     *
     * @return array<int,array{magasin:Magasin,casiers:CasierMagasin[]}>
     */
    public function casiersLibresGroupes(): array
    {
        $casiers = $this->em->getRepository(CasierMagasin::class)->findBy(['lot' => null]);
        $groupes = [];
        foreach ($casiers as $casier) {
            $magasin = $casier->getPlan()->getMagasin();
            $cle = (string) $magasin->getId();
            if (!isset($groupes[$cle])) {
                $groupes[$cle] = ['magasin' => $magasin, 'casiers' => []];
            }
            $groupes[$cle]['casiers'][] = $casier;
        }
        foreach (array_keys($groupes) as $cle) {
            usort($groupes[$cle]['casiers'], static fn (CasierMagasin $a, CasierMagasin $b): int => strnatcasecmp($a->getNom(), $b->getNom()));
        }
        $groupes = array_values($groupes);
        usort($groupes, static fn (array $a, array $b): int => strnatcasecmp($a['magasin']->getLibelle(), $b['magasin']->getLibelle()));

        return $groupes;
    }

    /** @return Dossier[] */
    public function dossiersOuverts(int $limite = 400): array
    {
        return $this->em->getRepository(Dossier::class)->createQueryBuilder('d')
            ->where('d.cloture = false OR d.cloture IS NULL')
            ->orderBy('d.numero_ot', 'DESC')
            ->setMaxResults(max(1, min(1000, $limite)))
            ->getQuery()
            ->getResult();
    }

    /**
     * @param array<int,array{lot_id?:string,poids?:mixed}> $lignes
     */
    public function creer(Magasin $magasin, string $type, array $lignes, ?string $commentaire, string $auteur, ?Dossier $destinationDossier = null): TransfertLot
    {
        $type = strtoupper(trim($type));
        if (!array_key_exists($type, TransfertLot::TYPES)) {
            throw new \DomainException('Type de fiche invalide : choisissez le stockage ou l’empotage.');
        }
        $commentaire = trim((string) $commentaire);
        if ($commentaire !== '' && mb_strlen($commentaire) > 1000) {
            throw new \DomainException('Le commentaire ne doit pas dépasser 1 000 caractères.');
        }

        $lignes = array_values(array_filter($lignes, static fn ($l): bool => is_array($l) && trim((string) ($l['lot_id'] ?? '')) !== ''));
        if ($lignes === []) {
            throw new \DomainException('Cochez au moins un lot à transférer.');
        }
        if (count($lignes) > 200) {
            throw new \DomainException('Une fiche ne peut pas contenir plus de 200 lots.');
        }
        if ($type === TransfertLot::STOCKAGE) {
            $destinationDossier = null;
        } else {
            if ($destinationDossier === null) {
                throw new \DomainException('Choisissez l’ordre de transport (OT) de destination.');
            }
            if ($destinationDossier->isCloture() === true) {
                throw new \DomainException('Cet ordre de transport est clôturé : choisissez un OT ouvert.');
            }
        }

        $fiche = (new TransfertLot())
            ->setNumero($this->numero())
            ->setType($type)
            ->setMagasinSource($magasin)
            ->setDestinationDossier($destinationDossier)
            ->setCommentaire($commentaire !== '' ? $commentaire : null)
            ->setCreePar($auteur);

        $vus = [];
        $casiersVus = [];
        $dernierCasier = null;
        foreach ($lignes as $donnee) {
            $id = trim((string) $donnee['lot_id']);
            if (!Uuid::isValid($id)) {
                throw new \DomainException('Un lot sélectionné est invalide : rechargez la page puis recommencez.');
            }
            if (isset($vus[$id])) {
                throw new \DomainException('Le même lot est présent deux fois dans la fiche.');
            }
            $vus[$id] = true;

            $lot = $this->em->find(Lot::class, Uuid::fromString($id));
            if (!$lot instanceof Lot) {
                throw new \DomainException('Lot introuvable : rechargez la page puis recommencez.');
            }
            $this->verifierLot($fiche, $lot);

            $poids = $this->poids((string) ($donnee['poids'] ?? ''));
            $dispo = (float) ($lot->getPoidsNetDispo() ?? 0.0);
            if ($poids > $dispo + 0.0005) {
                throw new \DomainException(sprintf('Lot %s : le poids demandé (%s kg) dépasse le disponible (%s kg).', $lot->getNumeroLot(), $this->kg($poids), $this->kg($dispo)));
            }
            $autre = $this->ficheActivePour($lot);
            if ($autre !== null) {
                throw new \DomainException(sprintf('Le lot %s figure déjà dans la fiche %s (%s).', $lot->getNumeroLot(), $autre->getNumero(), $autre->getStatutLibelle()));
            }

            $destinationMagasin = null;
            $destinationCasier = null;
            if ($type === TransfertLot::STOCKAGE) {
                $destinationMagasin = $this->magasinDestination($donnee['destination_magasin'] ?? '');
                $destinationCasier = $this->casierDestination($donnee['destination_casier'] ?? '');
                if ($destinationCasier->getLot() !== null) {
                    throw new \DomainException('Le casier ' . $destinationCasier->getNom() . ' est déjà occupé. Choisissez un casier libre.');
                }
                if (!$destinationCasier->getPlan()->getMagasin()->getId()->equals($destinationMagasin->getId())) {
                    throw new \DomainException('Le casier ' . $destinationCasier->getNom() . ' n’appartient pas au magasin de destination choisi.');
                }
                $cleCasier = (string) $destinationCasier->getId();
                if (isset($casiersVus[$cleCasier])) {
                    throw new \DomainException('Le casier ' . $destinationCasier->getNom() . ' est choisi pour deux lots : un casier ne contient qu’un lot.');
                }
                $casiersVus[$cleCasier] = true;
                $dernierCasier = $destinationCasier;
            }

            $ligne = (new TransfertLotLigne())
                ->setLot($lot)
                ->setLotNumero($lot->getNumeroLot())
                ->setProduit($lot->getCodeProduit()?->getLibelle())
                ->setPoidsKg($poids)
                ->setDestinationMagasin($destinationMagasin)
                ->setDestinationCasier($destinationCasier);
            $fiche->addLigne($ligne);
        }

        if ($type === TransfertLot::STOCKAGE && $fiche->getLignes()->count() === 1) {
            $fiche->setDestinationCasier($dernierCasier);
        }

        $this->em->persist($fiche);
        $this->em->flush();
        $this->logger->notice('Fiche de transfert créée', ['numero' => $fiche->getNumero(), 'type' => $type, 'auteur' => $auteur]);

        return $fiche;
    }

    public function soumettre(TransfertLot $fiche, string $auteur): TransfertLot
    {
        if (!$fiche->estModifiable()) {
            throw new \DomainException('Cette fiche ne peut plus être soumise : son statut est « ' . $fiche->getStatutLibelle() . ' ».');
        }
        if ($fiche->getStatut() === TransfertLot::REFUSE) {
            throw new \DomainException('Reprenez d’abord la fiche refusée en brouillon avant de la soumettre à nouveau.');
        }
        if ($fiche->getLignes()->isEmpty()) {
            throw new \DomainException('La fiche ne contient aucun lot.');
        }
        if ($fiche->getType() === TransfertLot::STOCKAGE) {
            $this->verifierDestinationsStockage($fiche);
        }

        foreach ($fiche->getLignes() as $ligne) {
            $lot = $ligne->getLot();
            $this->verifierLot($fiche, $lot);
            $autre = $this->ficheActivePour($lot);
            if ($autre !== null && !$autre->getId()->equals($fiche->getId())) {
                throw new \DomainException(sprintf('Le lot %s figure déjà dans la fiche %s. Terminez ou refusez cette fiche avant de soumettre celle-ci.', $lot->getNumeroLot(), $autre->getNumero()));
            }
            $dispo = (float) ($lot->getPoidsNetDispo() ?? 0.0);
            if ((float) $ligne->getPoidsKg() > $dispo + 0.0005) {
                throw new \DomainException(sprintf('Lot %s : le poids de la fiche (%s kg) dépasse le disponible actuel (%s kg). Corrigez la fiche ou choisissez un autre lot.', $lot->getNumeroLot(), $this->kg($ligne->getPoidsKg()), $this->kg($dispo)));
            }
        }

        $fiche->marquerSoumis($auteur);
        $this->em->flush();

        return $fiche;
    }

    public function valider(TransfertLot $fiche, bool $valide, ?string $commentaire, string $auteur): TransfertLot
    {
        if (!$fiche->estEnAttente()) {
            throw new \DomainException('Seule une fiche en attente peut être validée ou refusée.');
        }
        $commentaire = trim((string) $commentaire);
        if (!$valide && $commentaire === '') {
            throw new \DomainException('Indiquez le motif du refus.');
        }
        if (mb_strlen($commentaire) > 1000) {
            throw new \DomainException('Le commentaire de validation ne doit pas dépasser 1 000 caractères.');
        }

        $fiche->marquerValidation($valide, $auteur, $commentaire !== '' ? $commentaire : null);
        $this->em->flush();
        $this->logger->notice('Fiche de transfert ' . ($valide ? 'validée' : 'refusée'), ['numero' => $fiche->getNumero(), 'auteur' => $auteur]);

        return $fiche;
    }

    public function reprendre(TransfertLot $fiche, string $auteur): TransfertLot
    {
        if ($fiche->getStatut() !== TransfertLot::REFUSE) {
            throw new \DomainException('Seule une fiche refusée peut être reprise en brouillon.');
        }
        $fiche->remettreEnBrouillon();
        $this->em->flush();

        return $fiche;
    }

    public function executer(TransfertLot $fiche, ?CasierMagasin $casier, ?Dossier $dossier, string $auteur): TransfertLot
    {
        if (!$fiche->estValide()) {
            throw new \DomainException('La fiche doit être validée par la Direction Logistique ou la Direction Générale avant exécution.');
        }

        if ($fiche->getType() === TransfertLot::STOCKAGE) {
            $dossier = null;
        } else {
            if ($dossier === null) {
                throw new \DomainException('Choisissez l’ordre de transport (OT) à empoter.');
            }
            if ($dossier->isCloture() === true) {
                throw new \DomainException('Cet ordre de transport est clôturé : choisissez un OT ouvert.');
            }
            $casier = null;
        }

        $this->em->wrapInTransaction(function () use ($fiche, $casier, $dossier, $auteur): void {
            foreach ($fiche->getLignes() as $ligne) {
                $lot = $this->em->getRepository(Lot::class)->createQueryBuilder('l')
                    ->where('l.id = :id')
                    ->setParameter('id', (string) $ligne->getLot()->getId())
                    ->getQuery()
                    ->setLockMode(LockMode::PESSIMISTIC_WRITE)
                    ->getOneOrNullResult();
                if (!$lot instanceof Lot) {
                    throw new \DomainException('Lot ' . $ligne->getLotNumero() . ' introuvable : la fiche ne peut pas être exécutée.');
                }

                $poids = (float) $ligne->getPoidsKg();
                $dispo = (float) ($lot->getPoidsNetDispo() ?? 0.0);
                if ($poids > $dispo + 0.0005) {
                    throw new \DomainException(sprintf('Lot %s : le disponible a changé (%s kg) et ne couvre plus le poids de la fiche (%s kg).', $lot->getNumeroLot(), $this->kg($dispo), $this->kg($poids)));
                }

                $casierLigne = null;
                $magasinLigne = null;
                if ($fiche->getType() === TransfertLot::STOCKAGE) {
                    $casierLigne = $ligne->getDestinationCasier() ?? $casier ?? $fiche->getDestinationCasier();
                    if (!$casierLigne instanceof CasierMagasin) {
                        throw new \DomainException('Lot ' . $ligne->getLotNumero() . ' : aucune destination n’est enregistrée pour ce lot.');
                    }
                    $casierLigne = $this->em->find(CasierMagasin::class, $casierLigne->getId(), LockMode::PESSIMISTIC_WRITE);
                    if (!$casierLigne instanceof CasierMagasin || $casierLigne->getLot() !== null) {
                        throw new \DomainException('Lot ' . $ligne->getLotNumero() . ' : le casier de destination est désormais occupé. Reprenez la fiche pour choisir un casier libre.');
                    }
                    $magasinLigne = $ligne->getDestinationMagasin() ?? $casierLigne->getPlan()->getMagasin();
                    if (!$casierLigne->getPlan()->getMagasin()->getId()->equals($magasinLigne->getId())) {
                        throw new \DomainException('Lot ' . $ligne->getLotNumero() . ' : le casier et le magasin de destination ne correspondent plus.');
                    }
                }

                $detail = ['poids' => $poids, 'avant' => $dispo];
                if ($poids + 0.0005 < $dispo) {
                    $nouveau = $this->fractionner($lot, $poids, $auteur);
                    $detail['scission'] = $nouveau->getNumeroLot();
                    $detail['reste'] = $dispo - $poids;
                    $lot = $nouveau;
                } else {
                    $lot->setPoidsNetDispo(0.0);
                    $lot->setUpdatedAt(new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->setUpdatedBy($auteur);
                }

                $casierActuel = $this->em->getRepository(CasierMagasin::class)->findOneBy(['lot' => $lot]);
                if ($casierActuel !== null) {
                    $this->magasinage->retirerLot($casierActuel, $auteur, false);
                    $detail['retire_de'] = $casierActuel->getNom();
                }

                if ($fiche->getType() === TransfertLot::STOCKAGE) {
                    $magasinCible = $magasinLigne ?? $casierLigne->getPlan()->getMagasin();
                    if ($lot->getCodeMagasin() === null || !$lot->getCodeMagasin()->getId()->equals($magasinCible->getId())) {
                        $lot->setCodeMagasin($magasinCible);
                        $detail['magasin_destination'] = $magasinCible->getLibelle();
                    }
                    $this->magasinage->placerLot($casierLigne, $lot, $auteur, false);
                    $detail['casier'] = $casierLigne->getNom();
                } elseif ($dossier !== null) {
                    $lot->addCodeDossier($dossier);
                    $detail['ot'] = $dossier->getNumeroOt();
                }

                $ligne->marquerExecute($detail);
            }

            $casierFiche = null;
            if ($fiche->getType() === TransfertLot::STOCKAGE && $fiche->getLignes()->count() === 1) {
                $casierFiche = $fiche->getLignes()->first()->getDestinationCasier() ?? $fiche->getDestinationCasier();
            }
            $fiche->setStatut(TransfertLot::EXECUTE)
                ->setDestinationCasier($casierFiche)
                ->setDestinationDossier($dossier)
                ->setExecutePar($auteur)
                ->setExecuteLe(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        });

        $this->logger->notice('Fiche de transfert exécutée', ['numero' => $fiche->getNumero(), 'auteur' => $auteur]);

        return $fiche;
    }

    /** Nombre de fiches par statut pour le tableau de bord. @return array<string,int> */
    public function compteParStatut(): array
    {
        $rows = $this->em->getRepository(TransfertLot::class)->createQueryBuilder('t')
            ->select('t.statut AS statut, COUNT(t.id) AS total')
            ->groupBy('t.statut')
            ->getQuery()
            ->getArrayResult();
        $comptes = array_fill_keys(array_keys(TransfertLot::STATUTS), 0);
        foreach ($rows as $row) {
            $comptes[(string) $row['statut']] = (int) $row['total'];
        }

        return $comptes;
    }

    private function verifierDestinationsStockage(TransfertLot $fiche): void
    {
        $casiers = [];
        foreach ($fiche->getLignes() as $ligne) {
            $casier = $ligne->getDestinationCasier() ?? $fiche->getDestinationCasier();
            if (!$casier instanceof CasierMagasin) {
                throw new \DomainException('Lot ' . $ligne->getLotNumero() . ' : choisissez le magasin et le casier de destination.');
            }
            $magasin = $ligne->getDestinationMagasin() ?? $casier->getPlan()->getMagasin();
            if (!$casier->getPlan()->getMagasin()->getId()->equals($magasin->getId())) {
                throw new \DomainException('Lot ' . $ligne->getLotNumero() . ' : le casier choisi n’appartient pas au magasin de destination.');
            }
            if ($casier->getLot() !== null) {
                throw new \DomainException('Lot ' . $ligne->getLotNumero() . ' : le casier ' . $casier->getNom() . ' est déjà occupé.');
            }
            $cle = (string) $casier->getId();
            if (isset($casiers[$cle])) {
                throw new \DomainException('Le casier ' . $casier->getNom() . ' est choisi pour deux lots : un casier ne contient qu’un lot.');
            }
            $casiers[$cle] = true;
        }
    }

    private function magasinDestination(mixed $id): Magasin
    {
        $id = trim((string) $id);
        if (!Uuid::isValid($id)) {
            throw new \DomainException('Choisissez le magasin de destination de chaque lot.');
        }
        $magasin = $this->em->find(Magasin::class, Uuid::fromString($id));
        if (!$magasin instanceof Magasin) {
            throw new \DomainException('Le magasin de destination choisi est introuvable.');
        }

        return $magasin;
    }

    private function casierDestination(mixed $id): CasierMagasin
    {
        $id = trim((string) $id);
        if (!Uuid::isValid($id)) {
            throw new \DomainException('Choisissez le casier de destination de chaque lot.');
        }
        $casier = $this->em->find(CasierMagasin::class, Uuid::fromString($id));
        if (!$casier instanceof CasierMagasin) {
            throw new \DomainException('Le casier de destination choisi est introuvable.');
        }

        return $casier;
    }

    private function verifierLot(TransfertLot $fiche, Lot $lot): void
    {
        $magasin = $lot->getCodeMagasin();
        if ($magasin === null || !$magasin->getId()->equals($fiche->getMagasinSource()->getId())) {
            throw new \DomainException(sprintf('Le lot %s n’appartient pas au magasin « %s ».', $lot->getNumeroLot(), $fiche->getMagasinSource()->getLibelle()));
        }
    }

    private function ficheActivePour(Lot $lot): ?TransfertLot
    {
        return $this->em->getRepository(TransfertLot::class)->createQueryBuilder('t')
            ->innerJoin('t.lignes', 'l')
            ->where('l.lot = :lot')
            ->andWhere('t.statut IN (:statuts)')
            ->setParameter('lot', $lot)
            ->setParameter('statuts', self::STATUTS_ACTIFS)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @return list<string> */
    public function adressesDirectionLogistique(): array
    {
        $adresses = [];
        $utilisateurs = $this->em->getRepository(User::class)->createQueryBuilder('u')
            ->where('u.active = true')
            ->andWhere('u.bloque = false OR u.bloque IS NULL')
            ->getQuery()
            ->getResult();
        foreach ($utilisateurs as $utilisateur) {
            $email = mb_strtolower(trim((string) $utilisateur->getEmail()));
            if (in_array('ROLE_DL', $utilisateur->getRoles(), true) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $adresses[$email] = $email;
            }
        }

        return array_values($adresses);
    }

    public function notifierDirectionLogistique(TransfertLot $fiche): int
    {
        $destinataires = $this->adressesDirectionLogistique();
        if ($destinataires === []) {
            $this->logger->warning('Fiche de transfert soumise sans destinataire ROLE_DL actif.', ['numero' => $fiche->getNumero()]);

            return 0;
        }

        $lignes = [];
        foreach ($fiche->getLignes() as $ligne) {
            $destination = '';
            if ($fiche->getType() === TransfertLot::STOCKAGE) {
                $magasin = $ligne->getDestinationMagasin()?->getLibelle();
                $casier = $ligne->getDestinationCasier()?->getNom();
                if ($magasin !== null || $casier !== null) {
                    $destination = ' → ' . ($magasin ?? 'magasin non précisé') . ' / casier ' . ($casier ?? 'non précisé');
                }
            }
            $lignes[] = '- ' . $ligne->getLotNumero() . ' : ' . number_format((float) $ligne->getPoidsKg(), 3, ',', ' ') . ' kg' . $destination;
        }

        $destinationGenerale = $fiche->getDestinationDossier() !== null
            ? 'OT ' . $fiche->getDestinationDossier()->getNumeroOt()
            : 'destinations indiquées lot par lot';
        $texte = "Bonjour,\n\n"
            . 'La fiche de transfert ' . $fiche->getNumero() . ' a été soumise par ' . $fiche->getSoumisPar() . " et attend votre décision.\n\n"
            . 'Type : ' . $fiche->getTypeLibelle() . "\n"
            . 'Magasin source : ' . $fiche->getMagasinSource()->getLibelle() . "\n"
            . 'Destination : ' . $destinationGenerale . "\n\n"
            . implode("\n", $lignes) . "\n\n"
            . 'Vous pouvez consulter la fiche, la modifier si nécessaire, puis la valider ou l’invalider :' . "\n"
            . $this->urlGenerator->generate('production_magasinage_transfert_detail', ['id' => (string) $fiche->getId()], UrlGeneratorInterface::ABSOLUTE_URL) . "\n\n"
            . "Cordialement,\nCITRAC";

        $envoyes = 0;
        foreach ($destinataires as $destinataire) {
            try {
                $this->mailer->send((new Email())
                    ->from(\App\Service\Notifications\IdentiteExpediteurV96::adresse($this->mailFrom))
                    ->to($destinataire)
                    ->subject('CITRAC — Fiche de transfert ' . $fiche->getNumero() . ' à valider')
                    ->text($texte));
                ++$envoyes;
            } catch (\Throwable $e) {
                $this->logger->error('Notification de fiche de transfert non envoyée', ['numero' => $fiche->getNumero(), 'destinataire' => $destinataire, 'exception' => $e]);
            }
        }

        return $envoyes;
    }

    private function poids(string $valeur): float
    {
        $valeur = trim(str_replace([' ', ','], ['', '.'], $valeur));
        if ($valeur === '' || !is_numeric($valeur)) {
            throw new \DomainException('Indiquez un poids valide pour chaque lot coché.');
        }
        $poids = (float) $valeur;
        if ($poids <= 0) {
            throw new \DomainException('Le poids à transférer doit être supérieur à zéro.');
        }
        if ($poids > 100000000) {
            throw new \DomainException('Le poids à transférer est trop élevé.');
        }

        return round($poids, 3);
    }

    private function fractionner(Lot $source, float $poids, string $auteur): Lot
    {
        $dispo = (float) $source->getPoidsNetDispo();
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        $nouveau = (new Lot())
            ->setNumeroLot($this->numeroLotFille($source))
            ->setPoidsNetDispo($poids)
            ->setPnTh($this->proportion($source->getPnTh(), $poids, $dispo))
            ->setPbTht($this->proportion($source->getPbTht(), $poids, $dispo))
            ->setCodeMagasin($source->getCodeMagasin())
            ->setCodeProprio($source->getCodeProprio())
            ->setCodeProduit($source->getCodeProduit())
            ->setQualite($source->getQualite())
            ->setCampagne($source->getCampagne())
            ->setSousCampagne($source->getSousCampagne())
            ->setOrigine($source->getOrigine())
            ->setDateProd($source->getDateProd())
            ->setScission(true)
            ->setScissionParent($source)
            ->setCreatedAt($now)
            ->setCreatedBy($auteur)
            ->setUpdatedAt($now)
            ->setUpdatedBy($auteur);

        $sacs = $source->getNbSacs();
        if ($sacs !== null && $dispo > 0) {
            $nouveau->setNbSacs(round($sacs * $poids / $dispo, 3));
        }

        $source->setPoidsNetDispo($dispo - $poids);
        $source->setUpdatedAt($now)->setUpdatedBy($auteur);
        $this->em->persist($nouveau);

        return $nouveau;
    }

    private function proportion(?float $valeur, float $poids, float $dispo): ?float
    {
        if ($valeur === null || $dispo <= 0) {
            return $valeur;
        }

        return round($valeur * $poids / $dispo, 3);
    }

    private function numeroLotFille(Lot $source): string
    {
        $base = mb_substr($source->getNumeroLot(), 0, 33);
        $repo = $this->em->getRepository(Lot::class);
        for ($i = 0; $i < 20; ++$i) {
            $numero = $base . '-T' . strtoupper(bin2hex(random_bytes(2)));
            if ($repo->findOneBy(['numero_lot' => $numero]) === null) {
                return $numero;
            }
        }

        throw new \DomainException('Impossible de numéroter le lot issu de la scission : réessayez.');
    }

    private function numero(): string
    {
        $repo = $this->em->getRepository(TransfertLot::class);
        for ($i = 0; $i < 30; ++$i) {
            $numero = 'TRF-' . (new \DateTimeImmutable('now'))->format('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            if ($repo->findOneBy(['numero' => $numero]) === null) {
                return $numero;
            }
        }

        throw new \DomainException('Impossible de numéroter la fiche : réessayez.');
    }

    private function kg(float $poids): string
    {
        return number_format($poids, 3, ',', ' ');
    }
}
