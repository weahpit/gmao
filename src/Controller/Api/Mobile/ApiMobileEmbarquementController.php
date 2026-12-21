<?php

namespace App\Controller\Api\Mobile;

use App\Entity\Logistique\Client;
use App\Entity\Logistique\CvDeblocage;
use App\Entity\Logistique\CvExecution;
use App\Entity\Logistique\Destination;
use App\Entity\Logistique\Dossier;
use App\Entity\Logistique\Navire;
use App\Entity\Logistique\Proprietaire;
use App\Entity\Logistique\SuiviEmbarquement;
use App\Entity\Organisation\Campagne;
use App\Entity\Production\Produit;
use App\Service\Logistique\EnregistrerEmbarquement;
use App\Service\Logistique\ReglesCvs;
use App\Service\Organisation\ChoixCampagne;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/api/mobile/embarquement', name: 'api_mobile_embarquement_')]
final class ApiMobileEmbarquementController extends AbstractController
{
    private const ROLES = [
        'ROLE_ADMIN', 'ROLE_DG', 'ROLE_DL', 'ROLE_SHIPPING', 'ROLE_AGENT_SHIPPING',
        'AGENT_SHIPPING', 'ROLE_LOGISTIQUE', 'ROLE_LOGISTIQU',
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly EnregistrerEmbarquement $enregistrement,
        private readonly ReglesCvs $cvs,
        private readonly ChoixCampagne $campagnes,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/referentiels', name: 'referentiels', methods: ['GET'])]
    public function referentiels(): JsonResponse
    {
        if (!$this->autorise()) {
            return $this->refus();
        }

        $clients = [];
        foreach ($this->em->getRepository(Client::class)->findBy([], ['nom_client' => 'ASC'], 500) as $client) {
            $clients[] = ['id' => (string) $client->getId(), 'libelle' => (string) $client->getNomClient()];
        }

        $proprietaires = [];
        foreach ($this->em->getRepository(Proprietaire::class)->findBy([], ['denomination' => 'ASC'], 500) as $proprietaire) {
            $proprietaires[] = ['id' => (string) $proprietaire->getId(), 'libelle' => (string) $proprietaire->getDenomination()];
        }

        $produits = [];
        foreach ($this->em->getRepository(Produit::class)->findBy([], ['libelle' => 'ASC'], 500) as $produit) {
            $produits[] = [
                'id' => (string) $produit->getId(),
                'libelle' => (string) $produit->getLibelle(),
                'parent_id' => $produit->getCodeProprio() ? (string) $produit->getCodeProprio()->getId() : null,
            ];
        }

        $navires = [];
        foreach ($this->em->getRepository(Navire::class)->findBy([], ['nom' => 'ASC'], 500) as $navire) {
            $navires[] = ['id' => (string) $navire->getId(), 'libelle' => (string) $navire->getNom()];
        }

        $destinations = [];
        foreach ($this->em->getRepository(Destination::class)->findBy([], ['denomination' => 'ASC'], 500) as $destination) {
            $destinations[] = ['id' => (string) $destination->getId(), 'libelle' => (string) $destination->getDenomination()];
        }

        $campagnes = [];
        foreach ($this->campagnes->catalogue() as $campagne) {
            if ($campagne instanceof Campagne) {
                $campagnes[] = [
                    'id' => (string) $campagne->getId(),
                    'libelle' => $campagne->getNom(),
                    'en_cours' => $this->campagnes->enCours() && (string) $this->campagnes->enCours()->getId() === (string) $campagne->getId(),
                ];
            }
        }

        return $this->json([
            'ok' => true,
            'data' => [
                'clients' => $clients,
                'proprietaires' => $proprietaires,
                'produits' => $produits,
                'navires' => $navires,
                'destinations' => $destinations,
                'campagnes' => $campagnes,
                'campagne_courante' => $this->campagnes->enCours() ? (string) $this->campagnes->enCours()->getId() : null,
            ],
        ]);
    }

    #[Route('/dossiers', name: 'dossiers', methods: ['GET'])]
    public function dossiers(Request $request): JsonResponse
    {
        if (!$this->autorise()) {
            return $this->refus();
        }

        $q = mb_substr(trim((string) $request->query->get('q', '')), 0, 80);
        $statut = (string) $request->query->get('statut', 'tous');
        $page = max(1, (int) $request->query->get('page', 1));
        $parPage = 30;

        $qb = $this->em->getRepository(Dossier::class)->createQueryBuilder('d')
            ->leftJoin('d.client', 'cl')->addSelect('cl')
            ->leftJoin('d.proprietaire', 'p')->addSelect('p')
            ->leftJoin('d.produit', 'pr')->addSelect('pr')
            ->leftJoin('d.code_navire', 'n')->addSelect('n')
            ->leftJoin('d.destination', 'de')->addSelect('de');

        if ($statut === 'ouverts') {
            $qb->andWhere('d.cloture = false OR d.cloture IS NULL');
        } elseif ($statut === 'clotures') {
            $qb->andWhere('d.cloture = true');
        }

        if ($q !== '') {
            $qb->andWhere('LOWER(d.numero_ot) LIKE :q OR LOWER(COALESCE(d.booking, \'\')) LIKE :q OR LOWER(COALESCE(d.numero_bl, \'\')) LIKE :q OR LOWER(COALESCE(cl.nom_client, \'\')) LIKE :q OR LOWER(COALESCE(p.denomination, \'\')) LIKE :q OR LOWER(COALESCE(pr.libelle, \'\')) LIKE :q')
                ->setParameter('q', '%' . mb_strtolower($q) . '%');
        }

        $total = (int) (clone $qb)->select('COUNT(d.id)')->getQuery()->getSingleScalarResult();
        $dossiers = $qb->orderBy('d.created_at', 'DESC')
            ->setFirstResult(($page - 1) * $parPage)
            ->setMaxResults($parPage)
            ->getQuery()
            ->getResult();

        $items = [];
        foreach ($dossiers as $dossier) {
            if ($dossier instanceof Dossier) {
                $items[] = $this->dossierResume($dossier);
            }
        }

        return $this->json([
            'ok' => true,
            'data' => [
                'items' => $items,
                'total' => $total,
                'page' => $page,
                'par_page' => $parPage,
                'nb_pages' => max(1, (int) ceil($total / $parPage)),
            ],
        ]);
    }

    #[Route('/dossiers/{id}', name: 'dossier_detail', methods: ['GET'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function dossier(string $id): JsonResponse
    {
        if (!$this->autorise()) {
            return $this->refus();
        }

        $dossier = $this->trouver(Dossier::class, $id);
        if (!$dossier instanceof Dossier) {
            return $this->json(['ok' => false, 'message' => 'Dossier d’embarquement introuvable.'], 404);
        }

        $resume = $this->dossierResume($dossier);
        $suivi = $this->em->getRepository(SuiviEmbarquement::class)->findOneBy(['dossier' => $dossier]);
        $conteneurs = [];
        $totalCharge = 0.0;

        foreach ($suivi?->getConteneurs() ?? [] as $conteneur) {
            $poids = 0.0;
            foreach (($conteneur['lots'] ?? []) as $lot) {
                $poids += (float) str_replace(',', '.', (string) ($lot['qteExporter'] ?? 0));
            }
            $totalCharge += $poids;
            $conteneurs[] = [
                'numero' => (string) ($conteneur['tc'] ?? ''),
                'type' => (string) ($conteneur['typeTc'] ?? ''),
                'plomb' => (string) ($conteneur['plomb'] ?? ''),
                'vrac' => (bool) ($conteneur['vrac'] ?? false),
                'nb_lots' => count($conteneur['lots'] ?? []),
                'poids_kg' => round($poids, 3),
            ];
        }

        $resume['detail'] = [
            'booking' => $dossier->getBooking(),
            'port_embarquement' => $dossier->getPortEmbarquement(),
            'numero_bl' => $dossier->getNumeroBl(),
            'date_ot' => $this->date($dossier->getDateOt()),
            'date_bl' => $this->date($dossier->getDateBl()),
            'date_empotage' => $this->date($dossier->getDateEmpotage()),
            'date_relevage' => $this->date($dossier->getDateRelevage()),
            'eta' => $this->date($dossier->getEta()),
            'remise_doc' => $this->date($dossier->getRemiseDoc()),
            'campagne' => $dossier->getCampagne()?->getNom(),
            'sous_campagne' => $dossier->getSousCampagne(),
            'cv_deblocage' => $dossier->getCvDeblocage(),
            'cv_execution' => $dossier->getCvExecution(),
            'adresse' => $dossier->getAdresse(),
            'conteneurs' => $conteneurs,
            'poids_charge_kg' => round($totalCharge, 3),
            'suivi_initialise' => $suivi !== null,
            'photos_empotage' => count($suivi?->getPhotosEmpotage() ?? []),
            'rapports' => count($suivi?->getRapportsFichiers() ?? []),
            'documents' => method_exists($dossier, 'getDocsDossiers') ? $dossier->getDocsDossiers()->count() : 0,
        ];

        return $this->json(['ok' => true, 'data' => $resume]);
    }

    #[Route('/dossiers', name: 'dossier_creer', methods: ['POST'])]
    public function creerDossier(Request $request): JsonResponse
    {
        if (!$this->autorise()) {
            return $this->refus();
        }

        $data = $this->donnees($request);
        $auteur = (string) ($this->getUser()?->getUserIdentifier() ?? 'mobile');

        foreach (['numero_ot', 'client', 'proprietaire', 'produit'] as $champ) {
            if (trim((string) ($data[$champ] ?? '')) === '') {
                return $this->json([
                    'ok' => false,
                    'code' => 'champ_obligatoire',
                    'message' => 'Le champ « ' . $champ . ' » est obligatoire.',
                ], 422);
            }
        }

        $champsTexte = ['numero_ot' => 20, 'booking' => 100, 'port_embarquement' => 150, 'numero_bl' => 100, 'port_destination' => 150, 'contrat_africao' => 100];
        foreach ($champsTexte as $champ => $max) {
            $valeur = trim((string) ($data[$champ] ?? ''));
            if (mb_strlen($valeur) > $max) {
                return $this->json(['ok' => false, 'message' => 'Le champ « ' . $champ . ' » dépasse ' . $max . ' caractères.'], 422);
            }
        }

        foreach (['date_ot', 'date_bl', 'date_empotage', 'date_relevage', 'date_embarquement', 'eta', 'date_remise'] as $champ) {
            $valeur = trim((string) ($data[$champ] ?? ''));
            if ($valeur !== '' && !$this->dateValide($valeur)) {
                return $this->json(['ok' => false, 'message' => 'Date invalide pour « ' . $champ . ' ».'], 422);
            }
        }

        try {
            $dossier = $this->enregistrement->enregistrer($data, [], [], $auteur);

            return $this->json([
                'ok' => true,
                'message' => 'Dossier d’embarquement créé.',
                'data' => $this->dossierResume($dossier),
            ], 201);
        } catch (\InvalidArgumentException|\DomainException $e) {
            return $this->json(['ok' => false, 'code' => 'validation', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $reference = bin2hex(random_bytes(5));
            $this->logger->error('Mobile embarquement : création impossible ' . $reference, ['exception' => $e]);

            return $this->json([
                'ok' => false,
                'code' => 'erreur_technique',
                'reference' => $reference,
                'message' => 'Enregistrement impossible. Aucune opération partielle conservée. Référence : ' . $reference . '.',
            ], 500);
        }
    }

    #[Route('/cvs', name: 'cvs', methods: ['GET'])]
    public function cvs(Request $request): JsonResponse
    {
        if (!$this->autorise()) {
            return $this->refus();
        }

        $type = (string) $request->query->get('type', 'deblocage');
        $q = mb_strtolower(mb_substr(trim((string) $request->query->get('q', '')), 0, 80));
        $items = [];

        if ($type === 'execution') {
            foreach ($this->em->getRepository(CvExecution::class)->findBy([], ['numero_cv_execution' => 'ASC'], 400) as $execution) {
                if (!$execution instanceof CvExecution) {
                    continue;
                }
                $numero = (string) $execution->getNumeroCvExecution();
                $proprietaire = $execution->getCodeCvDeblocage()?->getCodeProprietaire()?->getDenomination() ?? '';
                if ($q !== '' && !str_contains(mb_strtolower($numero . ' ' . $proprietaire), $q)) {
                    continue;
                }
                $bilan = $this->cvs->bilanExecution($execution);
                $items[] = [
                    'id' => (string) $execution->getId(),
                    'type' => 'execution',
                    'numero' => $numero,
                    'parent' => $execution->getCodeCvDeblocage()?->getNumeroCv(),
                    'proprietaire' => $proprietaire,
                    'periode' => $execution->getPeriode(),
                    'volume_kg' => round((float) ($bilan['volume'] ?? 0), 3),
                    'engage_kg' => round((float) ($bilan['consomme'] ?? 0), 3),
                    'restant_kg' => round((float) ($bilan['restant'] ?? 0), 3),
                    'cloture' => $execution->isCloture() || (bool) $execution->getCodeCvDeblocage()?->isCloture(),
                ];
            }
        } else {
            foreach ($this->em->getRepository(CvDeblocage::class)->findBy([], ['numero_cv' => 'ASC'], 400) as $deblocage) {
                if (!$deblocage instanceof CvDeblocage) {
                    continue;
                }
                $numero = (string) $deblocage->getNumeroCv();
                $proprietaire = $deblocage->getCodeProprietaire()?->getDenomination() ?? '';
                if ($q !== '' && !str_contains(mb_strtolower($numero . ' ' . $proprietaire), $q)) {
                    continue;
                }
                $bilan = $this->cvs->bilanDeblocage($deblocage);
                $items[] = [
                    'id' => (string) $deblocage->getId(),
                    'type' => 'deblocage',
                    'numero' => $numero,
                    'parent' => null,
                    'proprietaire' => $proprietaire,
                    'periode' => $deblocage->getPeriode(),
                    'volume_kg' => round((float) ($bilan['volume'] ?? 0), 3),
                    'engage_kg' => round((float) ($bilan['octroye'] ?? 0), 3),
                    'restant_kg' => round((float) ($bilan['restant'] ?? 0), 3),
                    'cloture' => $deblocage->isCloture(),
                ];
            }
        }

        return $this->json(['ok' => true, 'data' => ['items' => $items, 'type' => $type]]);
    }

    private function autorise(): bool
    {
        foreach (self::ROLES as $role) {
            if ($this->isGranted($role)) {
                return true;
            }
        }

        return false;
    }

    private function refus(): JsonResponse
    {
        return $this->json([
            'ok' => false,
            'code' => 'acces_refuse',
            'message' => 'Votre profil n’est pas autorisé à accéder aux opérations d’embarquement.',
        ], 403);
    }

    /** @return array<string,mixed> */
    private function dossierResume(Dossier $dossier): array
    {
        return [
            'id' => (string) $dossier->getId(),
            'numero_ot' => $dossier->getNumeroOt(),
            'client' => $dossier->getClient()?->getNomClient(),
            'proprietaire' => $dossier->getProprietaire()?->getDenomination(),
            'produit' => $dossier->getProduit()?->getLibelle(),
            'navire' => $dossier->getCodeNavire()?->getNom(),
            'destination' => $dossier->getDestination()?->getDenomination(),
            'tonnage_kg' => round((float) ($dossier->getTonnage() ?? 0) * 1000, 3),
            'tonnage_t' => round((float) ($dossier->getTonnage() ?? 0), 3),
            'nb_tc' => (int) ($dossier->getNbTc() ?? 0),
            'date_embarquement' => $this->date($dossier->getDateEmbarquement()),
            'created_at' => $this->date($dossier->getCreatedAt()),
            'cloture' => (bool) $dossier->isCloture(),
            'statut' => $dossier->isCloture() ? 'Clôturé' : 'Ouvert',
        ];
    }

    private function trouver(string $classe, string $id): ?object
    {
        if (!Uuid::isValid($id)) {
            return null;
        }

        return $this->em->find($classe, Uuid::fromString($id));
    }

    private function date(?\DateTimeInterface $date): ?string
    {
        return $date?->format('Y-m-d');
    }

    private function dateValide(string $valeur): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

        return $date instanceof \DateTimeImmutable && $date->format('Y-m-d') === $valeur;
    }

    /** @return array<string,mixed> */
    private function donnees(Request $request): array
    {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            $data = $request->request->all();
        }

        return is_array($data) ? $data : [];
    }
}
