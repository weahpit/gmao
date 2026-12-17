<?php

namespace App\Service\Production;

use App\Entity\Logistique\Magasin;
use App\Entity\Production\CasierMagasin;
use App\Entity\Production\JournalCasierMagasin;
use App\Entity\Production\Lot;
use App\Entity\Production\MagasinPlan;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Magasinage des lots : plans de magasins, casiers dessinés, placement et
 * déplacement des lots, historique et disponibilité à une date.
 *
 * Toutes les positions sont exprimées en centièmes de pour cent du plan
 * (0 à 10 000), ce qui rend le dessin indépendant de la taille de l'écran.
 */
final class MagasinageService
{
    private const TAILLE_MIN = 300;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
    ) {
    }

    // ------------------------------------------------------------------ plans

    public function planExistant(Magasin $magasin): ?MagasinPlan
    {
        return $this->em->getRepository(MagasinPlan::class)->findOneBy(['magasin' => $magasin]);
    }

    public function planPourMagasin(Magasin $magasin, string $auteur, bool $creer = true): ?MagasinPlan
    {
        $plan = $this->planExistant($magasin);
        if ($plan !== null || !$creer) {
            return $plan;
        }

        return $this->enregistrerPlan($magasin, null, [], $auteur);
    }

    /** @param array<string,mixed> $v */
    public function enregistrerPlan(Magasin $magasin, ?MagasinPlan $plan, array $v, string $auteur): MagasinPlan
    {
        $plan ??= (new MagasinPlan())->setMagasin($magasin);
        $titre = trim((string) ($v['titre'] ?? ''));
        if ($titre === '') {
            $titre = 'Plan · ' . $magasin->getLibelle();
        }
        if (mb_strlen($titre) > 120) {
            throw new \DomainException('Le titre du plan ne doit pas dépasser 120 caractères.');
        }
        $type = strtoupper(trim((string) ($v['type_magasin'] ?? $plan->getTypeMagasin())));
        if (!array_key_exists($type, MagasinPlan::TYPES)) {
            throw new \DomainException('Type de magasin invalide : choisissez Fèves, Masse, Beurre ou Tourteaux.');
        }
        $largeur = $this->entier($v['largeur'] ?? $plan->getLargeur(), 'largeur du plan', 400, 6000);
        $hauteur = $this->entier($v['hauteur'] ?? $plan->getHauteur(), 'hauteur du plan', 400, 6000);
        $largeurDefaut = $this->pourcent($v['largeur_defaut'] ?? null, $plan->getLargeurDefaut(), 'largeur par défaut', 3, 100);
        $hauteurDefaut = $this->pourcent($v['hauteur_defaut'] ?? null, $plan->getHauteurDefaut(), 'hauteur par défaut', 3, 100);
        $rayonDefaut = $this->entier(
            (($v['rayon_defaut'] ?? null) === null || $v['rayon_defaut'] === '') ? $plan->getRayonDefaut() : $v['rayon_defaut'],
            'arrondi par défaut',
            0,
            50
        );

        $plan->setTitre($titre)->setTypeMagasin($type)->setLargeur($largeur)->setHauteur($hauteur)
            ->setLargeurDefaut($largeurDefaut)->setHauteurDefaut($hauteurDefaut)->setRayonDefaut($rayonDefaut)
            ->toucher();
        $this->em->persist($plan);
        $this->em->flush();

        return $plan;
    }

    /**
     * Harmonise la taille et l'arrondi de tous les casiers du plan sans
     * changer leur position. Si un casier agrandi dépasse le bord du plan,
     * il est seulement décalé du minimum nécessaire pour rester visible.
     *
     * @param array<string,mixed> $v
     */
    public function harmoniserCasiers(MagasinPlan $plan, array $v, string $auteur): int
    {
        $largeur = $this->pourcent($v['largeur'] ?? null, $plan->getLargeurDefaut(), 'largeur des casiers', 3, 100);
        $hauteur = $this->pourcent($v['hauteur'] ?? null, $plan->getHauteurDefaut(), 'hauteur des casiers', 3, 100);
        $rayon = $this->entier(
            (($v['rayon'] ?? null) === null || $v['rayon'] === '') ? $plan->getRayonDefaut() : $v['rayon'],
            'valeur d’arrondi des coins',
            0,
            50
        );

        $casiers = $this->casiers($plan);
        foreach ($casiers as $casier) {
            $x = max(0, min(10000 - $largeur, $casier->getX()));
            $y = max(0, min(10000 - $hauteur, $casier->getY()));
            $casier->setLargeur($largeur)
                ->setHauteur($hauteur)
                ->setRayon($rayon)
                ->setX($x)
                ->setY($y)
                ->toucher();
        }
        if ($casiers !== []) {
            $this->em->flush();
        }

        return count($casiers);
    }

    /** @return CasierMagasin[] */
    public function casiers(MagasinPlan $plan): array
    {
        $casiers = $this->em->getRepository(CasierMagasin::class)->findBy(['plan' => $plan]);
        usort($casiers, static fn (CasierMagasin $a, CasierMagasin $b): int => strnatcasecmp($a->getNom(), $b->getNom()));

        return $casiers;
    }

    // ---------------------------------------------------------------- casiers

    /** @param array<string,mixed> $v */
    public function ajouterCasier(MagasinPlan $plan, array $v, string $auteur): CasierMagasin
    {
        $casier = (new CasierMagasin())->setPlan($plan);
        $this->remplirCasier($casier, $v, true);
        $casier->toucher();
        $this->em->persist($casier);
        $this->em->flush();

        return $casier;
    }

    /** @param array<string,mixed> $v */
    public function modifierCasier(CasierMagasin $casier, array $v, string $auteur): CasierMagasin
    {
        $ancienLot = $casier->getLot();
        $this->remplirCasier($casier, $v, false);
        $casier->toucher();

        $demande = array_key_exists('lot_id', $v) ? trim((string) $v['lot_id']) : null;
        if ($demande !== null) {
            if ($demande === '') {
                if ($ancienLot !== null) {
                    $this->retirerLot($casier, $auteur, false);
                }
            } else {
                $lot = $this->lotParId($demande);
                if ($lot === null) {
                    throw new \DomainException('Lot introuvable : rechargez la page et réessayez.');
                }
                if ($ancienLot === null || !$ancienLot->getId()->equals($lot->getId())) {
                    if ($ancienLot !== null) {
                        $this->retirerLot($casier, $auteur, false);
                    }
                    $this->placerLot($casier, $lot, $auteur, false);
                }
            }
        }

        $this->em->flush();

        return $casier;
    }

    /** @param array<string,mixed> $v */
    private function remplirCasier(CasierMagasin $casier, array $v, bool $creation): void
    {
        $nom = trim((string) ($v['nom'] ?? ''));
        if ($nom === '') {
            throw new \DomainException('Le nom du casier est obligatoire (exemple : A1, P10).');
        }
        if (mb_strlen($nom) > 40) {
            throw new \DomainException('Le nom du casier ne doit pas dépasser 40 caractères.');
        }
        $this->verifierNomLibre($casier, $nom);

        $geometry = $this->rectangle($v, $casier, $creation);
        $rayon = $this->entier(
            (($v['rayon'] ?? null) === null || $v['rayon'] === '')
                ? ($creation ? $casier->getPlan()->getRayonDefaut() : $casier->getRayon())
                : $v['rayon'],
            'valeur d’arrondi des coins',
            0,
            50
        );
        $casier->setNom($nom)
            ->setX($geometry['x'])
            ->setY($geometry['y'])
            ->setLargeur($geometry['largeur'])
            ->setHauteur($geometry['hauteur'])
            ->setRayon($rayon);
    }

    private function verifierNomLibre(CasierMagasin $casier, string $nom): void
    {
        $qb = $this->em->getRepository(CasierMagasin::class)->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.plan = :plan')
            ->andWhere('LOWER(c.nom) = LOWER(:nom)')
            ->setParameter('plan', $casier->getPlan())
            ->setParameter('nom', $nom);
        if ($casier->getId() !== null) {
            $qb->andWhere('c.id <> :id')->setParameter('id', $casier->getId());
        }
        if ((int) $qb->getQuery()->getSingleScalarResult() > 0) {
            throw new \DomainException('Un casier porte déjà le nom « ' . $nom . ' » sur ce plan.');
        }
    }

    /** @param array<string,mixed> $v @return array{x:int,y:int,largeur:int,hauteur:int} */
    private function rectangle(array $v, CasierMagasin $casier, bool $creation): array
    {
        $nb = count($this->casiers($casier->getPlan()));
        $defautX = 200 + ($nb % 8) * 1150;
        $defautY = 200 + intdiv($nb, 8) * 950;

        $x = $this->centiemes($v['x'] ?? null, $creation ? $defautX : $casier->getX(), 'position X');
        $y = $this->centiemes($v['y'] ?? null, $creation ? $defautY : $casier->getY(), 'position Y');
        $largeur = $this->centiemes($v['largeur'] ?? null, $creation ? $casier->getPlan()->getLargeurDefaut() : $casier->getLargeur(), 'largeur');
        $hauteur = $this->centiemes($v['hauteur'] ?? null, $creation ? $casier->getPlan()->getHauteurDefaut() : $casier->getHauteur(), 'hauteur');

        $largeur = max(self::TAILLE_MIN, $largeur);
        $hauteur = max(self::TAILLE_MIN, $hauteur);
        if ($largeur > 10000 || $hauteur > 10000) {
            throw new \DomainException('La taille d’un casier ne peut pas dépasser 100 % du plan.');
        }
        $x = max(0, min(10000 - $largeur, $x));
        $y = max(0, min(10000 - $hauteur, $y));

        return ['x' => $x, 'y' => $y, 'largeur' => $largeur, 'hauteur' => $hauteur];
    }

    public function enregistrerPosition(CasierMagasin $casier, array $v): CasierMagasin
    {
        $geometry = $this->rectangle($v, $casier, false);
        $casier->setX($geometry['x'])->setY($geometry['y'])
            ->setLargeur($geometry['largeur'])->setHauteur($geometry['hauteur'])->toucher();
        $this->em->flush();

        return $casier;
    }

    public function supprimerCasier(CasierMagasin $casier, string $auteur): void
    {
        if ($casier->getLot() !== null) {
            throw new \DomainException('Le casier ' . $casier->getNom() . ' contient le lot ' . $casier->getLot()->getNumeroLot() . ' : déplacez ou retirez le lot avant de supprimer le casier.');
        }
        $this->em->remove($casier);
        $this->em->flush();
    }

    // ------------------------------------------------------------------- lots

    /** @return Lot[] lots du magasin non encore placés dans un casier */
    public function lotsDisponibles(MagasinPlan $plan): array
    {
        return $this->em->createQueryBuilder()
            ->select('l', 'pr', 'po')
            ->from(Lot::class, 'l')
            ->leftJoin('l.code_produit', 'pr')
            ->leftJoin('l.code_proprio', 'po')
            ->where('l.code_magasin = :magasin')
            ->andWhere('NOT EXISTS (SELECT c.id FROM ' . CasierMagasin::class . ' c WHERE c.lot = l)')
            ->setParameter('magasin', $plan->getMagasin())
            ->orderBy('l.numero_lot', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return array<string, Lot> casierId => lot */
    public function lotsPlaces(MagasinPlan $plan): array
    {
        $places = [];
        foreach ($this->casiers($plan) as $casier) {
            if ($casier->getLot() !== null) {
                $places[(string) $casier->getId()] = $casier->getLot();
            }
        }

        return $places;
    }

    public function placerLot(CasierMagasin $casier, Lot $lot, string $auteur, bool $flush = true): void
    {
        $this->verifierLotPourCasier($casier, $lot);
        if ($casier->getLot() !== null) {
            throw new \DomainException('Le casier ' . $casier->getNom() . ' contient déjà le lot ' . $casier->getLot()->getNumeroLot() . '. Déplacez-le d’abord vers un casier libre.');
        }
        $casier->setLot($lot)->setPlaceLe(new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->toucher();
        $this->journaliser($casier, $lot, JournalCasierMagasin::ENTREE, null, $auteur);
        if ($flush) {
            $this->em->flush();
        }
    }

    public function retirerLot(CasierMagasin $casier, string $auteur, bool $flush = true): void
    {
        $lot = $casier->getLot();
        if ($lot === null) {
            throw new \DomainException('Ce casier ne contient aucun lot.');
        }
        $casier->setLot(null)->setPlaceLe(null)->toucher();
        $this->journaliser($casier, $lot, JournalCasierMagasin::SORTIE, ['motif' => 'retrait'], $auteur);
        if ($flush) {
            $this->em->flush();
        }
    }

    public function deplacerLot(CasierMagasin $source, CasierMagasin $cible, string $auteur): void
    {
        if (!$source->getPlan()->getId()->equals($cible->getPlan()->getId())) {
            throw new \DomainException('Les deux casiers doivent appartenir au même plan de magasin.');
        }
        $lot = $source->getLot();
        if ($lot === null) {
            throw new \DomainException('Le casier ' . $source->getNom() . ' ne contient aucun lot à déplacer.');
        }
        if ($cible->getLot() !== null) {
            throw new \DomainException('Le casier ' . $cible->getNom() . ' contient déjà le lot ' . $cible->getLot()->getNumeroLot() . '. Choisissez un casier vide.');
        }

        $this->em->wrapInTransaction(function () use ($source, $cible, $lot, $auteur): void {
            $detail = ['de' => $source->getNom(), 'vers' => $cible->getNom()];
            $source->setLot(null)->setPlaceLe(null)->toucher();
            $this->journaliser($source, $lot, JournalCasierMagasin::DEPLACEMENT, $detail, $auteur);
            // Libérer la source avant d'occuper la cible : l'index unique sur lot_id
            // interdit qu'un même lot figure deux fois, même pendant la transaction.
            $this->em->flush();
            $cible->setLot($lot)->setPlaceLe(new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->toucher();
            $this->journaliser($cible, $lot, JournalCasierMagasin::DEPLACEMENT, $detail, $auteur);
        });
    }

    private function verifierLotPourCasier(CasierMagasin $casier, Lot $lot): void
    {
        $magasinPlan = $casier->getPlan()->getMagasin();
        $magasinLot = $lot->getCodeMagasin();
        if ($magasinLot === null || !$magasinLot->getId()->equals($magasinPlan->getId())) {
            throw new \DomainException('Le lot ' . $lot->getNumeroLot() . ' n’est pas rattaché au magasin « ' . $magasinPlan->getLibelle() . ' ». Modifiez d’abord son magasin dans la fiche du lot.');
        }
        $autre = $this->em->getRepository(CasierMagasin::class)->findOneBy(['lot' => $lot]);
        if ($autre !== null && !$autre->getId()->equals($casier->getId())) {
            throw new \DomainException('Le lot ' . $lot->getNumeroLot() . ' est déjà placé dans le casier ' . $autre->getNom() . '.');
        }
    }

    private function lotParId(string $id): ?Lot
    {
        if (!\Symfony\Component\Uid\Uuid::isValid($id)) {
            return null;
        }

        return $this->em->find(Lot::class, \Symfony\Component\Uid\Uuid::fromString($id));
    }

    private function journaliser(CasierMagasin $casier, ?Lot $lot, string $action, ?array $detail, string $auteur): void
    {
        $ligne = (new JournalCasierMagasin())
            ->setCasier($casier)
            ->setCasierNom($casier->getNom())
            ->setLot($lot)
            ->setLotNumero($lot?->getNumeroLot())
            ->setAction($action)
            ->setPoidsKg($lot?->getPoidsNetDispo())
            ->setDetail($detail)
            ->setAuteur($auteur);
        $this->em->persist($ligne);
    }

    // -------------------------------------------------------------- synthèse

    /** @return array{casiers:int,occupes:int,vides:int,poids:float,lots:float} */
    public function resume(MagasinPlan $plan): array
    {
        $casiers = $this->casiers($plan);
        $occupes = 0;
        $poids = 0.0;
        foreach ($casiers as $casier) {
            if ($casier->getLot() !== null) {
                ++$occupes;
                $poids += (float) ($casier->getLot()->getPoidsNetDispo() ?? 0.0);
            }
        }

        return ['casiers' => count($casiers), 'occupes' => $occupes, 'vides' => count($casiers) - $occupes, 'poids' => $poids];
    }

    /**
     * Disponibilité du magasin à une date : état actuel pour aujourd'hui ou le
     * futur, relecture du journal pour une date passée.
     *
     * @return array{date:string,actuel:bool,lignes:array<int,array{casier:string,lot:?string,poids:float,depuis:?string}>,occupes:int,vides:int,poids:float,lots:int}
     */
    public function occupationAu(MagasinPlan $plan, \DateTimeImmutable $date): array
    {
        $aujourdhui = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
        $actuel = $date >= $aujourdhui;
        $lignes = [];

        if ($actuel) {
            foreach ($this->casiers($plan) as $casier) {
                $lot = $casier->getLot();
                $lignes[] = [
                    'casier' => $casier->getNom(),
                    'lot' => $lot?->getNumeroLot(),
                    'poids' => (float) ($lot?->getPoidsNetDispo() ?? 0.0),
                    'depuis' => $casier->getPlaceLe()?->format('d/m/Y H:i'),
                ];
            }
        } else {
            $etats = $this->etatsHistoriques($plan, $date);
            $noms = [];
            foreach ($this->casiers($plan) as $casier) {
                $noms[(string) $casier->getId()] = ['nom' => $casier->getNom(), 'cree' => $casier->getCreeLe()];
            }
            $limite = $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            foreach ($noms as $id => $info) {
                if ($info['cree']->format('Y-m-d H:i:s') > $limite && !isset($etats[$id])) {
                    continue;
                }
                $etat = $etats[$id] ?? null;
                $lignes[] = [
                    'casier' => $info['nom'],
                    'lot' => $etat['lot'] ?? null,
                    'poids' => (float) ($etat['poids'] ?? 0.0),
                    'depuis' => $etat['depuis'] ?? null,
                ];
            }
            usort($lignes, static fn (array $a, array $b): int => strnatcasecmp($a['casier'], $b['casier']));
        }

        $occupes = 0;
        $poids = 0.0;
        foreach ($lignes as $ligne) {
            if ($ligne['lot'] !== null) {
                ++$occupes;
                $poids += $ligne['poids'];
            }
        }

        return [
            'date' => $date->format('Y-m-d'),
            'actuel' => $actuel,
            'lignes' => $lignes,
            'occupes' => $occupes,
            'vides' => count($lignes) - $occupes,
            'poids' => $poids,
            'lots' => $occupes,
        ];
    }

    /** @return array<string,array{lot:string,poids:float,depuis:string}> */
    private function etatsHistoriques(MagasinPlan $plan, \DateTimeImmutable $date): array
    {
        $db = $this->em->getConnection();
        $rows = $db->fetchAllAssociative(
            "SELECT j.casier_id, j.lot_numero, j.action, j.poids_kg, j.cree_le
               FROM production.magasin_casier_journal j
               INNER JOIN production.magasin_casier c ON c.id = j.casier_id
              WHERE c.plan_id = ?::uuid AND j.cree_le <= ?::timestamp
              ORDER BY j.cree_le ASC, j.id ASC",
            [(string) $plan->getId(), $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s')]
        );

        $etats = [];
        foreach ($rows as $row) {
            $id = (string) $row['casier_id'];
            if ($row['action'] === JournalCasierMagasin::ENTREE || $row['action'] === JournalCasierMagasin::DEPLACEMENT) {
                // Une entrée (ou l'entrée d'un déplacement) occupe le casier.
                if ($row['lot_numero'] !== null) {
                    $etats[$id] = [
                        'lot' => (string) $row['lot_numero'],
                        'poids' => (float) ($row['poids_kg'] ?? 0.0),
                        'depuis' => (new \DateTimeImmutable((string) $row['cree_le'], new \DateTimeZone('UTC')))->format('d/m/Y H:i'),
                    ];
                }
            } elseif ($row['action'] === JournalCasierMagasin::SORTIE) {
                unset($etats[$id]);
            }
        }

        return $etats;
    }

    /**
     * Historique lisible d'un lot : placements, déplacements, retraits.
     *
     * @return array<int,array{date:string,action:string,texte:string}>
     */
    public function historiqueLot(Lot $lot, int $limite = 12): array
    {
        $db = $this->em->getConnection();
        $rows = $db->fetchAllAssociative(
            "SELECT casier_nom, action, detail, cree_le
               FROM production.magasin_casier_journal
              WHERE lot_id = ?::uuid
              ORDER BY cree_le DESC, id DESC
              LIMIT " . max(1, min(50, $limite)),
            [(string) $lot->getId()]
        );

        $historique = [];
        foreach ($rows as $row) {
            $detail = null;
            if (is_array($row['detail'])) {
                $detail = $row['detail'];
            } elseif ($row['detail'] !== null && $row['detail'] !== '') {
                $detail = json_decode((string) $row['detail'], true);
            }
            $action = (string) $row['action'];
            if ($action === JournalCasierMagasin::ENTREE) {
                $texte = 'Placé dans le casier ' . $row['casier_nom'];
            } elseif ($action === JournalCasierMagasin::SORTIE) {
                $texte = 'Retiré du casier ' . $row['casier_nom'];
            } else {
                $texte = 'Déplacé de ' . (($detail['de'] ?? '?') . ' vers ' . ($detail['vers'] ?? '?'))
                    . ' (casier ' . $row['casier_nom'] . ')';
            }
            $historique[] = [
                'date' => (new \DateTimeImmutable((string) $row['cree_le'], new \DateTimeZone('UTC')))->format('d/m/Y H:i'),
                'action' => $action,
                'texte' => $texte,
            ];
        }

        return $historique;
    }

    /**
     * Détail d'un lot pour le popup de survol.
     *
     * @return array<string,mixed>
     */
    public function detailLot(Lot $lot): array
    {
        $casier = $this->em->getRepository(CasierMagasin::class)->findOneBy(['lot' => $lot]);
        $produit = $lot->getCodeProduit();
        $proprietaire = $lot->getCodeProprio();
        $magasin = $lot->getCodeMagasin();

        return [
            'numero' => $lot->getNumeroLot(),
            'produit' => $produit?->getLibelle(),
            'qualite' => $lot->getQualite(),
            'proprietaire' => $proprietaire?->getLibelle(),
            'magasin' => $magasin?->getLibelle(),
            'casier' => $casier?->getNom(),
            'poids' => (float) ($lot->getPoidsNetDispo() ?? 0.0),
            'poidsTheorique' => (float) ($lot->getPnTh() ?? 0.0),
            'sacs' => $lot->getNbSacs(),
            'sacsRestants' => $lot->getSacsRestants(),
            'dateProduction' => $lot->getDateProd()?->format('d/m/Y'),
            'placeLe' => $casier?->getPlaceLe()?->format('d/m/Y H:i'),
            'historique' => $this->historiqueLot($lot),
        ];
    }

    private function entier(mixed $valeur, string $nom, int $min, int $max): int
    {
        if (!is_numeric($valeur)) {
            throw new \DomainException('Valeur numérique attendue pour la ' . $nom . '.');
        }
        $entier = (int) round((float) $valeur);
        if ($entier < $min || $entier > $max) {
            throw new \DomainException('La ' . $nom . ' doit être comprise entre ' . $min . ' et ' . $max . '.');
        }

        return $entier;
    }

    /** Pourcentage saisi (ex. 10,5) converti en centièmes de pour cent. */
    private function pourcent(mixed $valeur, int $defaut, string $nom, int $min, int $max): int
    {
        if ($valeur === null || $valeur === '') {
            return $defaut;
        }
        if (!is_numeric($valeur)) {
            throw new \DomainException('Valeur numérique attendue pour la ' . $nom . '.');
        }
        $centiemes = (int) round((float) $valeur * 100);
        if ($centiemes < $min * 100 || $centiemes > $max * 100) {
            throw new \DomainException('La ' . $nom . ' doit être comprise entre ' . $min . ' et ' . $max . ' %.');
        }

        return $centiemes;
    }

    private function centiemes(mixed $valeur, int $defaut, string $nom): int
    {
        if ($valeur === null || $valeur === '') {
            return $defaut;
        }
        if (!is_numeric($valeur)) {
            throw new \DomainException('Valeur numérique attendue pour la ' . $nom . '.');
        }
        $centiemes = (int) round((float) $valeur);
        if ($centiemes < 0) {
            throw new \DomainException('La ' . $nom . ' ne peut pas être négative.');
        }

        return $centiemes;
    }
}
