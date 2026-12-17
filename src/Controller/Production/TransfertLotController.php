<?php

namespace App\Controller\Production;

use App\Entity\Logistique\Dossier;
use App\Entity\Logistique\Magasin;
use App\Entity\Production\CasierMagasin;
use App\Entity\Production\TransfertLot;
use App\Service\Production\TransfertLotOption;
use App\Service\Production\TransfertLotService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Uid\Uuid;

/**
 * Fiches de transfert de lots : préparation par le magasinier, validation
 * Direction Logistique / DG, puis stockage en casier ou empotage sur un OT.
 */
#[Route('/production/magasinage/transferts')]
final class TransfertLotController extends AbstractController
{
    private const ROLES_LECTURE = ['ROLE_ADMIN', 'ROLE_DG', 'ROLE_DL', 'ROLE_PDR', 'ROLE_PRODUCTION'];
    private const ROLES_PREPARATION = ['ROLE_ADMIN', 'ROLE_DG', 'ROLE_PDR'];
    private const ROLES_VALIDATION = ['ROLE_ADMIN', 'ROLE_DG', 'ROLE_DL'];
    private const ROLES_EXECUTION = ['ROLE_ADMIN', 'ROLE_DG', 'ROLE_PDR'];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TransfertLotService $transferts,
        private readonly TransfertLotOption $option,
        private readonly LoggerInterface $logger,
    ) {
    }

    private function aUnRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->isGranted($role)) {
                return true;
            }
        }

        return false;
    }

    private function acces(array $roles): void
    {
        if (!$this->aUnRole($roles)) {
            throw new AccessDeniedException('Accès réservé aux profils habilités pour les fiches de transfert.');
        }
    }

    private function auteur(): string
    {
        return (string) ($this->getUser()?->getUserIdentifier() ?? 'inconnu');
    }

    private function disponible(): bool
    {
        return $this->em->getConnection()->fetchOne('SELECT to_regclass(?)::text', ['production.transfert_lot']) !== null;
    }

    private function absent(): Response
    {
        return $this->render('production/magasinage/installation.html.twig', [], new Response('', 503));
    }

    private function csrf(Request $r): void
    {
        if (!$this->isCsrfTokenValid('transfert_lot', (string) $r->request->get('_token'))) {
            throw new \DomainException('Formulaire expiré : rechargez la page avant de valider.');
        }
    }

    private function magasin(string $id): Magasin
    {
        if (!Uuid::isValid($id)) {
            throw $this->createNotFoundException('Magasin introuvable.');
        }
        $magasin = $this->em->find(Magasin::class, Uuid::fromString($id));
        if (!$magasin instanceof Magasin) {
            throw $this->createNotFoundException('Magasin introuvable.');
        }

        return $magasin;
    }

    private function fiche(string $id): TransfertLot
    {
        if (!Uuid::isValid($id)) {
            throw $this->createNotFoundException('Fiche de transfert introuvable.');
        }
        $fiche = $this->em->find(TransfertLot::class, Uuid::fromString($id));
        if (!$fiche instanceof TransfertLot) {
            throw $this->createNotFoundException('Fiche de transfert introuvable.');
        }

        return $fiche;
    }

    /** @param array<string,mixed> $parametres */
    private function echec(\Throwable $e, string $route, array $parametres = []): Response
    {
        if ($e instanceof AccessDeniedException) {
            throw $e;
        }
        $reference = bin2hex(random_bytes(4));
        if (!$e instanceof \DomainException) {
            $this->logger->error('Fiche de transfert ' . $reference, ['exception' => $e]);
        }
        $this->addFlash('danger', $e instanceof \DomainException
            ? $e->getMessage()
            : 'Action non enregistrée. Réessayez ; si le problème persiste, référence technique ' . $reference . '.');

        return $this->redirectToRoute($route, $parametres, 303);
    }

    #[Route('', name: 'production_magasinage_transferts', methods: ['GET'])]
    public function index(Request $r): Response
    {
        $this->acces(self::ROLES_LECTURE);
        if (!$this->disponible()) {
            return $this->absent();
        }

        $statut = strtoupper(trim((string) $r->query->get('statut', '')));
        $qb = $this->em->getRepository(TransfertLot::class)->createQueryBuilder('t')
            ->leftJoin('t.magasinSource', 'm')->addSelect('m')
            ->orderBy('t.creeLe', 'DESC')
            ->setMaxResults(300);
        if ($statut !== '' && array_key_exists($statut, TransfertLot::STATUTS)) {
            $qb->where('t.statut = :statut')->setParameter('statut', $statut);
        }

        return $this->render('production/magasinage/transferts/index.html.twig', [
            'fiches' => $qb->getQuery()->getResult(),
            'statut' => $statut,
            'statuts' => TransfertLot::STATUTS,
            'comptes' => $this->transferts->compteParStatut(),
            'peutPreparer' => $this->aUnRole(self::ROLES_PREPARATION),
            'peutValider' => $this->aUnRole(self::ROLES_VALIDATION),
            'peutExecuter' => $this->aUnRole(self::ROLES_EXECUTION),
            'estAdmin' => $this->isGranted('ROLE_ADMIN'),
            'optionRestrictionOt' => $this->option->restrictionOtActive(),
            'optionInstallable' => $this->option->tableDisponible(),
        ]);
    }

    #[Route('/option', name: 'production_magasinage_transfert_option', methods: ['POST'])]
    public function option(Request $r): Response
    {
        $this->acces(['ROLE_ADMIN']);
        try {
            $this->csrf($r);
            $this->option->enregistrer($r->request->getBoolean('restriction_ot'), $this->auteur());
            $this->addFlash('success', $r->request->getBoolean('restriction_ot')
                ? 'Option activée : un OT ne proposera que les lots de ses fiches d’empotage validées.'
                : 'Option désactivée : tous les lots disponibles restent proposés pour un OT.');
        } catch (\Throwable $e) {
            return $this->echec($e, 'production_magasinage_transferts');
        }

        return $this->redirectToRoute('production_magasinage_transferts', [], 303);
    }

    #[Route('/nouvelle', name: 'production_magasinage_transfert_nouvelle', methods: ['GET'])]
    public function nouvelle(Request $r): Response
    {
        $this->acces(self::ROLES_PREPARATION);
        if (!$this->disponible()) {
            return $this->absent();
        }

        $magasins = $this->em->getRepository(Magasin::class)->findBy([], ['libelle' => 'ASC']);
        $magasin = null;
        $idMagasin = (string) $r->query->get('magasin', '');
        if ($idMagasin !== '') {
            $magasin = $this->magasin($idMagasin);
        } elseif ($magasins !== []) {
            $magasin = $magasins[0];
        }

        $type = strtoupper(trim((string) $r->query->get('type', TransfertLot::STOCKAGE)));
        if (!array_key_exists($type, TransfertLot::TYPES)) {
            $type = TransfertLot::STOCKAGE;
        }

        $destinations = [];
        foreach ($magasins as $m) {
            $casiers = [];
            foreach ($this->transferts->casiersLibres($m) as $casier) {
                $casiers[] = ['id' => (string) $casier->getId(), 'nom' => $casier->getNom()];
            }
            $destinations[(string) $m->getId()] = ['magasin' => $m->getLibelle(), 'casiers' => $casiers];
        }

        return $this->render('production/magasinage/transferts/nouvelle.html.twig', [
            'magasins' => $magasins,
            'magasin' => $magasin,
            'lots' => $magasin !== null ? $this->transferts->lotsDisponibles($magasin) : [],
            'types' => TransfertLot::TYPES,
            'type' => $type,
            'destinations' => $destinations,
            'destinationsJson' => json_encode($destinations, JSON_HEX_APOS | JSON_HEX_QUOT),
            'dossiers' => $this->transferts->dossiersOuverts(),
        ]);
    }

    #[Route('/nouvelle', name: 'production_magasinage_transfert_creer', methods: ['POST'])]
    public function creer(Request $r): Response
    {
        $this->acces(self::ROLES_PREPARATION);
        if (!$this->disponible()) {
            return $this->absent();
        }

        try {
            $this->csrf($r);
            $magasin = $this->magasin((string) $r->request->get('magasin', ''));
            $lots = (array) $r->request->all('lots');
            $poids = (array) $r->request->all('poids');
            $destinations = (array) $r->request->all('destinations');
            $lignes = [];
            foreach ($lots as $lotId) {
                if (!is_string($lotId)) {
                    continue;
                }
                $destination = is_array($destinations[$lotId] ?? null) ? $destinations[$lotId] : [];
                $lignes[] = [
                    'lot_id' => $lotId,
                    'poids' => $poids[$lotId] ?? '',
                    'destination_magasin' => $destination['magasin'] ?? '',
                    'destination_casier' => $destination['casier'] ?? '',
                ];
            }
            $destinationDossier = null;
            $idDossier = (string) $r->request->get('destination_dossier', '');
            if ($idDossier !== '' && Uuid::isValid($idDossier)) {
                $destinationDossier = $this->em->find(Dossier::class, Uuid::fromString($idDossier));
            }
            $fiche = $this->transferts->creer(
                $magasin,
                (string) $r->request->get('type', ''),
                $lignes,
                $r->request->get('commentaire'),
                $this->auteur(),
                $destinationDossier
            );
            $this->addFlash('success', 'Fiche ' . $fiche->getNumero() . ' créée en brouillon. Soumettez-la pour validation.');

            return $this->redirectToRoute('production_magasinage_transfert_detail', ['id' => $fiche->getId()], 303);
        } catch (\Throwable $e) {
            $this->addFlash('danger', $e instanceof \DomainException ? $e->getMessage() : 'La fiche n’a pas été créée. Réessayez.');

            return $this->redirectToRoute('production_magasinage_transfert_nouvelle', ['magasin' => (string) $r->request->get('magasin', '')], 303);
        }
    }

    #[Route('/{id}', name: 'production_magasinage_transfert_detail', methods: ['GET'])]
    public function detail(string $id): Response
    {
        $this->acces(self::ROLES_LECTURE);
        if (!$this->disponible()) {
            return $this->absent();
        }
        $fiche = $this->fiche($id);

        return $this->render('production/magasinage/transferts/detail.html.twig', [
            'fiche' => $fiche,
            'peutPreparer' => $this->aUnRole(self::ROLES_PREPARATION),
            'peutValider' => $this->aUnRole(self::ROLES_VALIDATION),
            'peutExecuter' => $this->aUnRole(self::ROLES_EXECUTION),
        ]);
    }

    #[Route('/{id}/soumettre', name: 'production_magasinage_transfert_soumettre', methods: ['POST'])]
    public function soumettre(string $id, Request $r): Response
    {
        $this->acces(self::ROLES_PREPARATION);
        $fiche = $this->fiche($id);
        try {
            $this->csrf($r);
            $this->transferts->soumettre($fiche, $this->auteur());
            $envoyes = $this->transferts->notifierDirectionLogistique($fiche);
            $this->addFlash('success', 'Fiche ' . $fiche->getNumero() . ' soumise : elle attend la validation de la Direction Logistique ou du DG.'
                . ($envoyes > 0 ? ' Un e-mail a été envoyé à la Direction Logistique.' : ' Aucun e-mail n’a pu être envoyé : vérifiez les comptes ROLE_DL actifs.'));
        } catch (\Throwable $e) {
            return $this->echec($e, 'production_magasinage_transfert_detail', ['id' => $id]);
        }

        return $this->redirectToRoute('production_magasinage_transfert_detail', ['id' => $id], 303);
    }

    #[Route('/{id}/valider', name: 'production_magasinage_transfert_valider', methods: ['POST'])]
    public function valider(string $id, Request $r): Response
    {
        $this->acces(self::ROLES_VALIDATION);
        $fiche = $this->fiche($id);
        try {
            $this->csrf($r);
            $valide = (string) $r->request->get('decision', 'valider') !== 'refuser';
            $this->transferts->valider($fiche, $valide, $r->request->get('commentaire'), $this->auteur());
            $this->addFlash('success', $valide
                ? 'Fiche ' . $fiche->getNumero() . ' validée : le magasinier peut maintenant l’exécuter.'
                : 'Fiche ' . $fiche->getNumero() . ' refusée : le magasinier peut la reprendre.');
        } catch (\Throwable $e) {
            return $this->echec($e, 'production_magasinage_transfert_detail', ['id' => $id]);
        }

        return $this->redirectToRoute('production_magasinage_transfert_detail', ['id' => $id], 303);
    }

    #[Route('/{id}/reprendre', name: 'production_magasinage_transfert_reprendre', methods: ['POST'])]
    public function reprendre(string $id, Request $r): Response
    {
        $this->acces(self::ROLES_PREPARATION);
        $fiche = $this->fiche($id);
        try {
            $this->csrf($r);
            $this->transferts->reprendre($fiche, $this->auteur());
            $this->addFlash('success', 'Fiche reprise en brouillon.');
        } catch (\Throwable $e) {
            return $this->echec($e, 'production_magasinage_transfert_detail', ['id' => $id]);
        }

        return $this->redirectToRoute('production_magasinage_transfert_detail', ['id' => $id], 303);
    }

    #[Route('/{id}/executer', name: 'production_magasinage_transfert_executer', methods: ['GET', 'POST'])]
    public function executer(string $id, Request $r): Response
    {
        $this->acces(self::ROLES_EXECUTION);
        if (!$this->disponible()) {
            return $this->absent();
        }
        $fiche = $this->fiche($id);
        if (!$fiche->estValide()) {
            $this->addFlash('warning', 'Cette fiche doit être validée avant exécution.');

            return $this->redirectToRoute('production_magasinage_transfert_detail', ['id' => $id], 303);
        }

        $besoinCasier = $this->besoinCasier($fiche);
        if ($r->isMethod('POST')) {
            try {
                $this->csrf($r);
                $casier = null;
                $dossier = null;
                if ($fiche->getType() === TransfertLot::STOCKAGE && $besoinCasier) {
                    $idCasier = (string) $r->request->get('casier', '');
                    if ($idCasier !== '') {
                        $casier = Uuid::isValid($idCasier) ? $this->em->find(CasierMagasin::class, Uuid::fromString($idCasier)) : null;
                    }
                }
                if ($fiche->getType() === TransfertLot::EMPOTAGE) {
                    $idDossier = (string) $r->request->get('dossier', '');
                    if ($idDossier !== '') {
                        $dossier = Uuid::isValid($idDossier) ? $this->em->find(Dossier::class, Uuid::fromString($idDossier)) : null;
                    }
                }
                $this->transferts->executer($fiche, $casier, $dossier, $this->auteur());
                $this->addFlash('success', 'Fiche ' . $fiche->getNumero() . ' exécutée : les lots ont été transférés.');

                return $this->redirectToRoute('production_magasinage_transfert_detail', ['id' => $id], 303);
            } catch (\Throwable $e) {
                return $this->echec($e, 'production_magasinage_transfert_executer', ['id' => $id]);
            }
        }

        return $this->render('production/magasinage/transferts/executer.html.twig', [
            'fiche' => $fiche,
            'dossiers' => $fiche->getType() === TransfertLot::EMPOTAGE ? $this->transferts->dossiersOuverts() : [],
            'besoinCasier' => $besoinCasier,
            'groupesCasiers' => $besoinCasier ? $this->transferts->casiersLibresGroupes() : [],
        ]);
    }

    /** Une ancienne fiche sans destination par lot peut encore être exécutée avec un casier global. */
    private function besoinCasier(TransfertLot $fiche): bool
    {
        if ($fiche->getType() !== TransfertLot::STOCKAGE || $fiche->getDestinationCasier() !== null) {
            return false;
        }
        foreach ($fiche->getLignes() as $ligne) {
            if ($ligne->getDestinationCasier() === null) {
                return true;
            }
        }

        return false;
    }
}
