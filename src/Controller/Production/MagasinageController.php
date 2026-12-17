<?php

namespace App\Controller\Production;

use App\Entity\Logistique\Magasin;
use App\Entity\Production\CasierMagasin;
use App\Entity\Production\Lot;
use App\Entity\Production\MagasinPlan;
use App\Service\Production\MagasinageService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse,Request,Response};
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

/**
 * Magasinage des lots : cartographie des magasins (fèves, masse, beurre,
 * tourteaux), casiers dessinés, placement / déplacement des lots, impression,
 * plein écran et disponibilité à une date.
 */
#[Route('/production/magasinage')]
final class MagasinageController extends AbstractController
{
    private const ROLES_LECTURE = ['ROLE_ADMIN', 'ROLE_DG', 'ROLE_PRODUCTION', 'ROLE_DL', 'ROLE_PDR'];
    private const ROLES_ECRITURE = ['ROLE_ADMIN', 'ROLE_DG', 'ROLE_PRODUCTION'];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MagasinageService $magasinage,
        private readonly LoggerInterface $logger,
    ) {
    }

    // ------------------------------------------------------------------ outils

    private function acces(bool $ecriture = false): void
    {
        if (!$this->aUnRole(self::ROLES_LECTURE)) {
            throw new AccessDeniedException('Accès réservé aux profils Production et Direction.');
        }
        if ($ecriture && !$this->aUnRole(self::ROLES_ECRITURE)) {
            throw new AccessDeniedException('Modification réservée aux profils Production et Direction.');
        }
    }

    /** @param list<string> $roles */
    private function aUnRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->isGranted($role)) {
                return true;
            }
        }

        return false;
    }

    private function peutEcrire(): bool
    {
        return $this->aUnRole(self::ROLES_ECRITURE);
    }

    private function disponible(): bool
    {
        $db = $this->em->getConnection();
        foreach (['production.magasin_plan', 'production.magasin_casier', 'production.magasin_casier_journal'] as $table) {
            if ($db->fetchOne('SELECT to_regclass(?)::text', [$table]) === null) {
                return false;
            }
        }

        return true;
    }

    private function absent(): Response
    {
        return $this->render('production/magasinage/installation.html.twig', [], new Response('', 503));
    }

    private function auteur(): string
    {
        return (string) ($this->getUser()?->getUserIdentifier() ?? 'inconnu');
    }

    private function magasin(string $id): Magasin
    {
        if (!Uuid::isValid($id)) {
            throw $this->createNotFoundException('Magasin introuvable.');
        }
        $magasin = $this->em->find(Magasin::class, Uuid::fromString($id));
        if ($magasin === null) {
            throw $this->createNotFoundException('Magasin introuvable.');
        }

        return $magasin;
    }

    private function casier(string $id): CasierMagasin
    {
        if (!Uuid::isValid($id)) {
            throw $this->createNotFoundException('Casier introuvable.');
        }
        $casier = $this->em->find(CasierMagasin::class, Uuid::fromString($id));
        if ($casier === null) {
            throw $this->createNotFoundException('Casier introuvable.');
        }

        return $casier;
    }

    private function csrf(Request $r): void
    {
        $jeton = (string) ($r->request->get('_token') ?? '');
        if ($jeton === '' && str_starts_with((string) $r->headers->get('Content-Type'), 'application/json')) {
            $donnees = json_decode((string) $r->getContent(), true);
            $jeton = is_array($donnees) ? (string) ($donnees['_token'] ?? '') : '';
        }
        if (!$this->isCsrfTokenValid('magasinage', $jeton)) {
            throw new \DomainException('Formulaire expiré : rechargez la page avant de valider.');
        }
    }

    private function veutJson(Request $r): bool
    {
        return $r->isXmlHttpRequest() || in_array('application/json', $r->getAcceptableContentTypes(), true);
    }

    /** @param array<string,mixed> $donnees */
    private function donnees(Request $r): array
    {
        if (str_starts_with((string) $r->headers->get('Content-Type'), 'application/json')) {
            $donnees = json_decode((string) $r->getContent(), true);
            if (is_array($donnees)) {
                return $donnees;
            }
        }

        return $r->request->all();
    }

    private function echec(\Throwable $e, Request $r, string $retour, array $parametres = []): Response
    {
        if ($e instanceof \Symfony\Component\Security\Core\Exception\AccessDeniedException) {
            throw $e;
        }
        $reference = bin2hex(random_bytes(4));
        if (!$e instanceof \DomainException) {
            $this->logger->error('Magasinage ' . $reference, ['exception' => $e]);
        }
        $message = $e instanceof \DomainException ? $e->getMessage() : 'Action non enregistrée. Réessayez ; si le problème persiste, référence technique ' . $reference . '.';

        if ($this->veutJson($r)) {
            return new JsonResponse(['ok' => false, 'message' => $message], $e instanceof \DomainException ? 422 : 500);
        }
        $this->addFlash('danger', $message);

        return $this->redirectToRoute($retour, $parametres, 303);
    }

    // ------------------------------------------------------------------ écrans

    #[Route('', name: 'production_magasinage', methods: ['GET'])]
    public function index(): Response
    {
        $this->acces();
        if (!$this->disponible()) {
            return $this->absent();
        }

        $magasins = $this->em->getRepository(Magasin::class)->findBy([], ['libelle' => 'ASC']);
        $cartes = [];
        foreach ($magasins as $magasin) {
            $plan = $this->magasinage->planExistant($magasin);
            $resume = $plan !== null ? $this->magasinage->resume($plan) : null;
            $cartes[] = ['magasin' => $magasin, 'plan' => $plan, 'resume' => $resume];
        }

        return $this->render('production/magasinage/index.html.twig', [
            'cartes' => $cartes,
            'peutModifier' => $this->peutEcrire(),
        ]);
    }

    #[Route('/magasin/{id}', name: 'production_magasinage_plan', methods: ['GET'])]
    public function plan(string $id, Request $r): Response
    {
        $this->acces();
        if (!$this->disponible()) {
            return $this->absent();
        }
        $magasin = $this->magasin($id);
        $peutModifier = $this->peutEcrire();
        $plan = $this->magasinage->planExistant($magasin);
        if ($plan === null && $peutModifier) {
            try {
                $plan = $this->magasinage->planPourMagasin($magasin, $this->auteur());
            } catch (\Throwable $e) {
                // Deux ouvertures simultanées : le plan vient d'être créé par l'autre requête.
                $plan = $this->magasinage->planExistant($magasin);
                if ($plan === null) {
                    throw $e;
                }
            }
        }
        if ($plan === null) {
            return $this->render('production/magasinage/sans_plan.html.twig', ['magasin' => $magasin], new Response('', 200));
        }

        $casiers = $this->magasinage->casiers($plan);
        $selection = null;
        $idCasier = (string) $r->query->get('casier', '');
        if ($idCasier !== '') {
            foreach ($casiers as $casier) {
                if ((string) $casier->getId() === $idCasier) {
                    $selection = $casier;
                    break;
                }
            }
        }

        $libres = [];
        foreach ($casiers as $casier) {
            if ($selection !== null && (string) $casier->getId() === (string) $selection->getId()) {
                continue;
            }
            if ($casier->getLot() === null) {
                $libres[] = $casier;
            }
        }

        $response = $this->render('production/magasinage/plan.html.twig', [
            'magasin' => $magasin,
            'plan' => $plan,
            'casiers' => $casiers,
            'casiersLibres' => $libres,
            'resume' => $this->magasinage->resume($plan),
            'lotsDisponibles' => $peutModifier ? $this->magasinage->lotsDisponibles($plan) : [],
            'selection' => $selection,
            'peutModifier' => $peutModifier,
            'types' => MagasinPlan::TYPES,
        ]);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    #[Route('/magasin/{id}/plan', name: 'production_magasinage_plan_enregistrer', methods: ['POST'])]
    public function planEnregistrer(string $id, Request $r): Response
    {
        $this->acces(true);
        if (!$this->disponible()) {
            return $this->absent();
        }
        $magasin = $this->magasin($id);
        try {
            $this->csrf($r);
            $plan = $this->magasinage->planPourMagasin($magasin, $this->auteur());
            if ($plan === null) {
                throw new \DomainException('Plan introuvable.');
            }
            $this->magasinage->enregistrerPlan($magasin, $plan, $r->request->all(), $this->auteur());
            $this->addFlash('success', 'Plan du magasin enregistré.');
        } catch (\Throwable $e) {
            return $this->echec($e, $r, 'production_magasinage_plan', ['id' => $id]);
        }

        return $this->redirectToRoute('production_magasinage_plan', ['id' => $id], 303);
    }

    #[Route('/magasin/{id}/casiers/harmoniser', name: 'production_magasinage_casiers_harmoniser', methods: ['POST'])]
    public function casiersHarmoniser(string $id, Request $r): Response
    {
        $this->acces(true);
        if (!$this->disponible()) {
            return $this->absent();
        }
        $magasin = $this->magasin($id);
        try {
            $this->csrf($r);
            $plan = $this->magasinage->planExistant($magasin);
            if ($plan === null) {
                throw new \DomainException('Créez d’abord le plan du magasin.');
            }
            $nb = $this->magasinage->harmoniserCasiers($plan, $r->request->all(), $this->auteur());
            if ($nb === 0) {
                $this->addFlash('warning', 'Aucun casier à harmoniser sur ce plan.');
            } else {
                $this->addFlash('success', $nb . ' casier(s) harmonisé(s) : mêmes dimensions et même arrondi, positions conservées.');
            }
        } catch (\Throwable $e) {
            return $this->echec($e, $r, 'production_magasinage_plan', ['id' => $id]);
        }

        return $this->redirectToRoute('production_magasinage_plan', ['id' => $id], 303);
    }

    #[Route('/magasin/{id}/casier', name: 'production_magasinage_casier_nouveau', methods: ['POST'])]
    public function casierNouveau(string $id, Request $r): Response
    {
        $this->acces(true);
        if (!$this->disponible()) {
            return $this->absent();
        }
        $magasin = $this->magasin($id);
        $plan = $this->magasinage->planExistant($magasin);
        if ($plan === null) {
            return $this->echec(new \DomainException('Créez d’abord le plan du magasin.'), $r, 'production_magasinage_plan', ['id' => $id]);
        }
        try {
            $this->csrf($r);
            $casier = $this->magasinage->ajouterCasier($plan, $r->request->all(), $this->auteur());
            $this->addFlash('success', 'Casier ' . $casier->getNom() . ' ajouté au plan.');
            return $this->redirectToRoute('production_magasinage_plan', ['id' => $id, 'casier' => (string) $casier->getId()], 303);
        } catch (\Throwable $e) {
            return $this->echec($e, $r, 'production_magasinage_plan', ['id' => $id]);
        }
    }

    #[Route('/casier/{id}', name: 'production_magasinage_casier_modifier', methods: ['POST'])]
    public function casierModifier(string $id, Request $r): Response
    {
        $this->acces(true);
        if (!$this->disponible()) {
            return $this->absent();
        }
        $casier = $this->casier($id);
        $planId = (string) $casier->getPlan()->getMagasin()->getId();
        try {
            $this->csrf($r);
            $this->magasinage->modifierCasier($casier, $r->request->all(), $this->auteur());
            $this->addFlash('success', 'Casier ' . $casier->getNom() . ' enregistré.');
            return $this->redirectToRoute('production_magasinage_plan', ['id' => $planId, 'casier' => (string) $casier->getId()], 303);
        } catch (\Throwable $e) {
            return $this->echec($e, $r, 'production_magasinage_plan', ['id' => $planId, 'casier' => $id]);
        }
    }

    #[Route('/casier/{id}/supprimer', name: 'production_magasinage_casier_supprimer', methods: ['POST'])]
    public function casierSupprimer(string $id, Request $r): Response
    {
        $this->acces(true);
        if (!$this->disponible()) {
            return $this->absent();
        }
        $casier = $this->casier($id);
        $planId = (string) $casier->getPlan()->getMagasin()->getId();
        try {
            $this->csrf($r);
            $nom = $casier->getNom();
            $this->magasinage->supprimerCasier($casier, $this->auteur());
            $this->addFlash('success', 'Casier ' . $nom . ' supprimé du plan.');
            return $this->redirectToRoute('production_magasinage_plan', ['id' => $planId], 303);
        } catch (\Throwable $e) {
            return $this->echec($e, $r, 'production_magasinage_plan', ['id' => $planId, 'casier' => $id]);
        }
    }

    #[Route('/casier/{id}/position', name: 'production_magasinage_casier_position', methods: ['POST'])]
    public function casierPosition(string $id, Request $r): Response
    {
        $this->acces(true);
        if (!$this->disponible()) {
            return $this->absent();
        }
        $casier = $this->casier($id);
        try {
            $donnees = $this->donnees($r);
            $jeton = (string) ($donnees['_token'] ?? '');
            if (!$this->isCsrfTokenValid('magasinage', $jeton)) {
                throw new \DomainException('Session expirée : rechargez la page.');
            }
            $this->magasinage->enregistrerPosition($casier, $donnees);
            return new JsonResponse([
                'ok' => true,
                'casier' => (string) $casier->getId(),
                'x' => $casier->getX(),
                'y' => $casier->getY(),
                'largeur' => $casier->getLargeur(),
                'hauteur' => $casier->getHauteur(),
                'message' => 'Position enregistrée.',
            ]);
        } catch (\Throwable $e) {
            return $this->echec($e, $r, 'production_magasinage_plan', ['id' => (string) $casier->getPlan()->getMagasin()->getId()]);
        }
    }

    #[Route('/casier/{id}/lot', name: 'production_magasinage_casier_lot', methods: ['POST'])]
    public function casierLot(string $id, Request $r): Response
    {
        $this->acces(true);
        if (!$this->disponible()) {
            return $this->absent();
        }
        $casier = $this->casier($id);
        $planId = (string) $casier->getPlan()->getMagasin()->getId();
        try {
            $this->csrf($r);
            $lotId = trim((string) $r->request->get('lot_id', ''));
            if ($lotId === '') {
                $this->magasinage->retirerLot($casier, $this->auteur());
                $message = 'Lot retiré du casier ' . $casier->getNom() . ' ; le casier est de nouveau libre.';
            } else {
                if (!Uuid::isValid($lotId)) {
                    throw new \DomainException('Lot invalide.');
                }
                $lot = $this->em->find(Lot::class, Uuid::fromString($lotId));
                if ($lot === null) {
                    throw new \DomainException('Lot introuvable.');
                }
                $this->magasinage->placerLot($casier, $lot, $this->auteur());
                $message = 'Lot ' . $lot->getNumeroLot() . ' placé dans le casier ' . $casier->getNom() . '.';
            }
            if ($this->veutJson($r)) {
                return new JsonResponse(['ok' => true, 'message' => $message]);
            }
            $this->addFlash('success', $message);
            return $this->redirectToRoute('production_magasinage_plan', ['id' => $planId, 'casier' => (string) $casier->getId()], 303);
        } catch (\Throwable $e) {
            return $this->echec($e, $r, 'production_magasinage_plan', ['id' => $planId, 'casier' => $id]);
        }
    }

    #[Route('/casier/{id}/deplacer', name: 'production_magasinage_casier_deplacer', methods: ['POST'])]
    public function casierDeplacer(string $id, Request $r): Response
    {
        $this->acces(true);
        if (!$this->disponible()) {
            return $this->absent();
        }
        $source = $this->casier($id);
        $planId = (string) $source->getPlan()->getMagasin()->getId();
        try {
            $this->csrf($r);
            $versId = trim((string) $r->request->get('vers', ''));
            if ($versId === '') {
                throw new \DomainException('Choisissez le casier de destination.');
            }
            $cible = $this->casier($versId);
            $lot = $source->getLot();
            $this->magasinage->deplacerLot($source, $cible, $this->auteur());
            $message = 'Lot ' . ($lot?->getNumeroLot() ?? '') . ' déplacé de ' . $source->getNom() . ' vers ' . $cible->getNom() . '.';
            if ($this->veutJson($r)) {
                return new JsonResponse(['ok' => true, 'message' => $message]);
            }
            $this->addFlash('success', $message);
            return $this->redirectToRoute('production_magasinage_plan', ['id' => $planId, 'casier' => (string) $cible->getId()], 303);
        } catch (\Throwable $e) {
            return $this->echec($e, $r, 'production_magasinage_plan', ['id' => $planId, 'casier' => $id]);
        }
    }

    #[Route('/lot/{id}/apercu', name: 'production_magasinage_lot_apercu', methods: ['GET'])]
    public function lotApercu(string $id): JsonResponse
    {
        $this->acces();
        if (!Uuid::isValid($id)) {
            return new JsonResponse(['ok' => false, 'message' => 'Lot introuvable.'], 404);
        }
        $lot = $this->em->find(Lot::class, Uuid::fromString($id));
        if ($lot === null) {
            return new JsonResponse(['ok' => false, 'message' => 'Lot introuvable.'], 404);
        }

        return new JsonResponse(['ok' => true, 'lot' => $this->magasinage->detailLot($lot)]);
    }

    #[Route('/magasin/{id}/disponibilite', name: 'production_magasinage_disponibilite', methods: ['GET'])]
    public function disponibilite(string $id, Request $r): Response
    {
        $this->acces();
        if (!$this->disponible()) {
            return $this->absent();
        }
        $magasin = $this->magasin($id);
        $plan = $this->magasinage->planExistant($magasin);
        if ($plan === null) {
            return $this->render('production/magasinage/sans_plan.html.twig', ['magasin' => $magasin], new Response('', 200));
        }

        $saisie = trim((string) $r->query->get('date', ''));
        $date = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
        if ($saisie !== '') {
            $essai = \DateTimeImmutable::createFromFormat('!Y-m-d', $saisie);
            if ($essai === false) {
                $this->addFlash('danger', 'Date invalide : utilisez le format jj/mm/aaaa dans le calendrier.');
            } else {
                $date = $essai;
            }
        }

        return $this->render('production/magasinage/disponibilite.html.twig', [
            'magasin' => $magasin,
            'plan' => $plan,
            'saisie' => $date->format('Y-m-d'),
            'occupation' => $this->magasinage->occupationAu($plan, $date),
        ]);
    }

    #[Route('/magasin/{id}/impression', name: 'production_magasinage_impression', methods: ['GET'])]
    public function impression(string $id): Response
    {
        $this->acces();
        if (!$this->disponible()) {
            return $this->absent();
        }
        $magasin = $this->magasin($id);
        $plan = $this->magasinage->planExistant($magasin);
        if ($plan === null) {
            return $this->render('production/magasinage/sans_plan.html.twig', ['magasin' => $magasin], new Response('', 200));
        }
        $response = $this->render('production/magasinage/impression.html.twig', [
            'magasin' => $magasin,
            'plan' => $plan,
            'casiers' => $this->magasinage->casiers($plan),
            'resume' => $this->magasinage->resume($plan),
            'imprimeLe' => new \DateTimeImmutable('now'),
        ]);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    // -------------------------------------------------- affectation aux casiers

    /**
     * Écran d'affectation directe : les lots cochés sur la page Production sont
     * présentés avec les casiers libres de leur propre magasin.
     */
    #[Route('/affectation', name: 'production_magasinage_affectation', methods: ['POST'])]
    public function affectation(Request $r): Response
    {
        $this->acces();
        if (!$this->aUnRole(['ROLE_ADMIN', 'ROLE_DG', 'ROLE_PRODUCTION'])) {
            throw new AccessDeniedException('Affectation réservée aux profils Administration, Direction Générale et Production.');
        }
        if (!$this->disponible()) {
            return $this->absent();
        }
        if (!$this->isCsrfTokenValid('lot_selection', (string) $r->request->get('_token'))) {
            $this->addFlash('danger', 'Session expirée : rechargez la page puis recommencez.');

            return $this->redirectToRoute('production_lot', $this->filtresLots($r));
        }

        $ids = $this->idsLots($r);
        if ($ids === []) {
            $this->addFlash('warning', 'Aucun lot sélectionné.');

            return $this->redirectToRoute('production_lot', $this->filtresLots($r));
        }

        $lots = $this->em->getRepository(Lot::class)->findBy(['id' => array_map(static fn (string $id) => Uuid::fromString($id), $ids)]);
        $casiersParMagasin = [];
        foreach ($lots as $lot) {
            $magasin = $lot->getCodeMagasin();
            if ($magasin === null) {
                continue;
            }
            $cle = (string) $magasin->getId();
            if (!array_key_exists($cle, $casiersParMagasin)) {
                $libres = [];
                $plan = $this->magasinage->planExistant($magasin);
                if ($plan !== null) {
                    foreach ($this->magasinage->casiers($plan) as $casier) {
                        if ($casier->getLot() === null) {
                            $libres[] = $casier;
                        }
                    }
                }
                $casiersParMagasin[$cle] = $libres;
            }
        }

        return $this->render('production/magasinage/affecter_casier.html.twig', [
            'lots' => $lots,
            'casiersParMagasin' => $casiersParMagasin,
            'filtres' => $this->filtresLots($r),
            'retour' => $r->request->get('retour', 'production_lot'),
        ]);
    }

    #[Route('/affectation/enregistrer', name: 'production_magasinage_affectation_enregistrer', methods: ['POST'])]
    public function affectationEnregistrer(Request $r): Response
    {
        $this->acces();
        if (!$this->aUnRole(['ROLE_ADMIN', 'ROLE_DG', 'ROLE_PRODUCTION'])) {
            throw new AccessDeniedException('Affectation réservée aux profils Administration, Direction Générale et Production.');
        }
        if (!$this->disponible()) {
            return $this->absent();
        }

        try {
            $this->csrf($r);
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('production_lot', $this->filtresLots($r));
        }

        $choix = (array) $r->request->all('casiers');
        $places = 0;
        $erreurs = [];
        foreach ($choix as $lotId => $casierId) {
            $lotId = (string) $lotId;
            $casierId = (string) $casierId;
            if ($casierId === '' || !Uuid::isValid($lotId) || !Uuid::isValid($casierId)) {
                continue;
            }
            $lot = $this->em->find(Lot::class, Uuid::fromString($lotId));
            $casier = $this->em->find(CasierMagasin::class, Uuid::fromString($casierId));
            if (!$lot instanceof Lot || !$casier instanceof CasierMagasin) {
                $erreurs[] = 'Un lot ou un casier n’existe plus : rechargez la page.';
                continue;
            }
            $magasinLot = $lot->getCodeMagasin();
            if ($magasinLot === null || !$magasinLot->getId()->equals($casier->getPlan()->getMagasin()->getId())) {
                $erreurs[] = 'Le lot ' . $lot->getNumeroLot() . ' et le casier ' . $casier->getNom() . ' ne dépendent pas du même magasin.';
                continue;
            }
            if ($casier->getLot() !== null) {
                $erreurs[] = 'Le casier ' . $casier->getNom() . ' est déjà occupé par le lot ' . $casier->getLot()->getNumeroLot() . '.';
                continue;
            }
            try {
                $actuel = $this->em->getRepository(CasierMagasin::class)->findOneBy(['lot' => $lot]);
                if ($actuel !== null) {
                    $this->magasinage->retirerLot($actuel, $this->auteur(), false);
                }
                $this->magasinage->placerLot($casier, $lot, $this->auteur());
                ++$places;
            } catch (\Throwable $e) {
                $erreurs[] = $e instanceof \DomainException ? $e->getMessage() : 'Le lot ' . $lot->getNumeroLot() . ' n’a pas pu être placé.';
            }
        }

        if ($places > 0) {
            $this->addFlash('success', $places . ' lot(s) placé(s) dans un casier.');
        }
        foreach (array_slice($erreurs, 0, 10) as $erreur) {
            $this->addFlash('warning', $erreur);
        }
        if ($erreurs === [] && $places === 0) {
            $this->addFlash('warning', 'Choisissez au moins un casier libre avant d’enregistrer.');
        }

        return $this->redirectToRoute('production_lot', $this->filtresLots($r));
    }

    /** @return list<string> */
    private function idsLots(Request $r): array
    {
        $ids = [];
        foreach ((array) $r->request->all('ids') as $id) {
            if (is_string($id) && Uuid::isValid($id) && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return array_slice($ids, 0, 200);
    }

    /** @return array<string,string> */
    private function filtresLots(Request $r): array
    {
        $filtres = [];
        foreach ([
            'q', 'situation', 'page', 'affichage', 'proprietaire', 'produit', 'magasin',
            'production_debut', 'production_fin', 'campagne', 'sous_campagne',
        ] as $cle) {
            $valeur = $r->request->get('filtre_' . $cle);
            if ($valeur !== null && $valeur !== '') {
                $filtres[$cle] = (string) $valeur;
            }
        }

        return $filtres;
    }
}
