<?php

namespace App\Controller\Api\Mobile;

use App\Entity\Atelier;
use App\Entity\Equipement;
use App\Entity\Maintenance\CategorieMachine;
use App\Entity\Maintenance\ConstructeurMachine;
use App\Entity\Maintenance\FicheIntervention;
use App\Entity\Maintenance\NatureIntervention;
use App\Entity\Maintenance\NatureMachine;
use App\Entity\Maintenance\Organe;
use App\Entity\Maintenance\OrigineIntervention;
use App\Entity\Maintenance\Priorite;
use App\Entity\Maintenance\StatutIntervention;
use App\Entity\Maintenance\TypeIntervention;
use App\Entity\Site;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/api/mobile/maintenance', name: 'api_mobile_maintenance_')]
final class ApiMobileMaintenanceController extends AbstractController
{
    private const ROLES_LECTURE = [
        'ROLE_ADMIN', 'ROLE_DG', 'ROLE_RESPONSABLE_MAINTENANCE', 'ROLE_TECHNICIAN',
        'ROLE_TECHNICIEN', 'ROLE_PDR', 'ROLE_RESPONSABLE_INFORMATIQUE', 'ROLE_TECHNICIEN_INFORMATIQUE',
    ];

    private const ROLES_MACHINE = ['ROLE_ADMIN', 'ROLE_DG', 'ROLE_RESPONSABLE_MAINTENANCE'];

    private const ROLES_INTERVENTION = [
        'ROLE_ADMIN', 'ROLE_DG', 'ROLE_RESPONSABLE_MAINTENANCE', 'ROLE_TECHNICIAN', 'ROLE_TECHNICIEN',
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    #[Route('/referentiels', name: 'referentiels', methods: ['GET'])]
    public function referentiels(): JsonResponse
    {
        if (!$this->autorise(self::ROLES_LECTURE)) {
            return $this->refus();
        }

        return $this->json([
            'ok' => true,
            'data' => [
                'categories' => $this->options(CategorieMachine::class, 'libelle', ['actif' => true]),
                'natures_machine' => $this->options(NatureMachine::class, 'libelle', ['actif' => true]),
                'constructeurs' => $this->options(ConstructeurMachine::class, 'nom', ['actif' => true]),
                'sites' => $this->options(Site::class, 'nom', ['actif' => true]),
                'ateliers' => $this->optionsAteliers(),
                'types_intervention' => $this->options(TypeIntervention::class, 'libelle'),
                'natures_intervention' => $this->options(NatureIntervention::class, 'libelle'),
                'origines' => $this->options(OrigineIntervention::class, 'libelle'),
                'priorites' => $this->options(Priorite::class, 'libelle'),
                'statuts' => $this->options(StatutIntervention::class, 'libelle'),
            ],
        ]);
    }

    #[Route('/machines', name: 'machines', methods: ['GET'])]
    public function machines(Request $request): JsonResponse
    {
        if (!$this->autorise(self::ROLES_LECTURE)) {
            return $this->refus();
        }

        $q = mb_substr(trim((string) $request->query->get('q', '')), 0, 80);
        $siteId = (string) $request->query->get('site', '');
        $atelierId = (string) $request->query->get('atelier', '');
        $page = max(1, (int) $request->query->get('page', 1));
        $parPage = 30;

        $qb = $this->machinesQuery();
        if (Uuid::isValid($siteId)) {
            $qb->andWhere('si.id = :site')
                ->setParameter('site', Uuid::fromString($siteId));
        }
        if (Uuid::isValid($atelierId)) {
            $qb->andWhere('at.id = :atelier')
                ->setParameter('atelier', Uuid::fromString($atelierId));
        }
        if ($q !== '') {
            $qb->andWhere('LOWER(e.code) LIKE :q OR LOWER(e.nom) LIKE :q OR LOWER(COALESCE(e.numero_serie, \'\')) LIKE :q OR LOWER(COALESCE(e.modele, \'\')) LIKE :q')
                ->setParameter('q', '%' . mb_strtolower($q) . '%');
        }

        $total = (int) (clone $qb)->select('COUNT(e.id)')->getQuery()->getSingleScalarResult();
        $machines = $qb->orderBy('e.nom', 'ASC')
            ->setFirstResult(($page - 1) * $parPage)
            ->setMaxResults($parPage)
            ->getQuery()
            ->getResult();

        $items = [];
        foreach ($machines as $machine) {
            if ($machine instanceof Equipement) {
                $items[] = $this->machineResume($machine);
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

    #[Route('/machines/{id}', name: 'machine_detail', methods: ['GET'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function machine(string $id): JsonResponse
    {
        if (!$this->autorise(self::ROLES_LECTURE)) {
            return $this->refus();
        }

        $machine = $this->trouver(Equipement::class, $id);
        if (!$machine instanceof Equipement) {
            return $this->json(['ok' => false, 'message' => 'Machine introuvable.'], 404);
        }

        $organes = $this->em->createQueryBuilder()
            ->select('o', 'p')
            ->from(Organe::class, 'o')
            ->leftJoin('o.parent', 'p')
            ->where('o.machine = :machine')
            ->setParameter('machine', $machine)
            ->orderBy('o.code', 'ASC')
            ->getQuery()
            ->getResult();

        $itemsOrganes = [];
        foreach ($organes as $organe) {
            if ($organe instanceof Organe) {
                $itemsOrganes[] = $this->organeResume($organe);
            }
        }

        $fiches = $this->em->getRepository(FicheIntervention::class)->findBy(['equipement' => $machine], ['created_at' => 'DESC'], 30);
        $interventions = [];
        foreach ($fiches as $fiche) {
            if ($fiche instanceof FicheIntervention) {
                $interventions[] = $this->interventionResume($fiche);
            }
        }

        return $this->json([
            'ok' => true,
            'data' => [
                'machine' => $this->machineResume($machine, true),
                'organes' => $itemsOrganes,
                'interventions' => $interventions,
            ],
        ]);
    }

    #[Route('/machines', name: 'machine_creer', methods: ['POST'])]
    public function creerMachine(Request $request): JsonResponse
    {
        if (!$this->autorise(self::ROLES_MACHINE)) {
            return $this->json([
                'ok' => false,
                'code' => 'acces_refuse',
                'message' => 'L’enregistrement d’une machine est réservé aux profils administrateur, direction et responsable maintenance.',
            ], 403);
        }

        $data = $this->donnees($request);
        $code = mb_strtoupper(trim((string) ($data['code'] ?? '')));
        $nom = trim((string) ($data['nom'] ?? ''));

        if ($code === '' || $nom === '') {
            return $this->json(['ok' => false, 'message' => 'Le code et le nom de la machine sont obligatoires.'], 422);
        }
        if (mb_strlen($code) > 20 || mb_strlen($nom) > 255) {
            return $this->json(['ok' => false, 'message' => 'Code (20 caractères) ou nom (255 caractères) trop long.'], 422);
        }
        if ($this->em->getRepository(Equipement::class)->findOneBy(['code' => $code])) {
            return $this->json(['ok' => false, 'message' => 'Une machine utilise déjà ce code.'], 422);
        }

        $site = $this->choix(Site::class, (string) ($data['site'] ?? ''));
        $atelier = $this->choix(Atelier::class, (string) ($data['atelier'] ?? ''));
        if (!$site && !$atelier) {
            return $this->json(['ok' => false, 'message' => 'Sélectionnez un site ou un atelier pour rattacher la machine.'], 422);
        }
        if ($atelier && !$site && $atelier->getSite()) {
            $site = $atelier->getSite();
        }
        if ($atelier && $site && $atelier->getSite() && (string) $atelier->getSite()->getId() !== (string) $site->getId()) {
            return $this->json(['ok' => false, 'message' => 'L’atelier sélectionné n’appartient pas au site choisi.'], 422);
        }

        $annee = (int) ($data['annee_mise_service'] ?? 0);
        if ($annee !== 0 && ($annee < 1800 || $annee > ((int) date('Y') + 1))) {
            return $this->json(['ok' => false, 'message' => 'Année de mise en service invalide.'], 422);
        }

        $constructeur = $this->choix(ConstructeurMachine::class, (string) ($data['constructeur_machine'] ?? ''));
        $equipement = (new Equipement())
            ->setCode($code)
            ->setNom($nom)
            ->setSite($site)
            ->setAtelier($atelier)
            ->setCategorieMachine($this->choix(CategorieMachine::class, (string) ($data['categorie'] ?? '')))
            ->setNatureMachine($this->choix(NatureMachine::class, (string) ($data['nature'] ?? '')))
            ->setConstructeurMachine($constructeur)
            ->setConstructeur($constructeur?->getNom() ?: $this->texte($data, 'constructeur', 120))
            ->setModele($this->texte($data, 'modele', 100))
            ->setNumeroSerie($this->texte($data, 'numero_serie', 100))
            ->setLocalisationPrecise($this->texte($data, 'localisation_precise', 255))
            ->setAnneeMiseService($annee > 0 ? $annee : null)
            ->setActif(true);

        $photoChemin = null;
        try {
            $photoChemin = $this->enregistrerPhotoMachine($request);
            if ($photoChemin !== null) {
                $equipement->setPhoto($photoChemin);
            }
            $this->em->persist($equipement);
            $this->em->flush();

            return $this->json([
                'ok' => true,
                'message' => 'Machine enregistrée.',
                'data' => ['machine' => $this->machineResume($equipement, true)],
            ], 201);
        } catch (\DomainException $e) {
            if ($photoChemin !== null) {
                $fichier = $this->projectDir . '/public/' . $photoChemin;
                if (is_file($fichier)) {
                    @unlink($fichier);
                }
            }

            return $this->json(['ok' => false, 'code' => 'validation', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            if ($photoChemin !== null) {
                $fichier = $this->projectDir . '/public/' . $photoChemin;
                if (is_file($fichier)) {
                    @unlink($fichier);
                }
            }
            $reference = bin2hex(random_bytes(5));
            $this->logger->error('Mobile maintenance : création machine impossible ' . $reference, ['exception' => $e]);

            return $this->json([
                'ok' => false,
                'code' => 'erreur_technique',
                'reference' => $reference,
                'message' => 'Enregistrement impossible. Référence : ' . $reference . '.',
            ], 500);
        }
    }

    #[Route('/scan', name: 'scan', methods: ['GET'])]
    public function scan(Request $request): JsonResponse
    {
        if (!$this->autorise(self::ROLES_LECTURE)) {
            return $this->refus();
        }

        $brut = trim((string) $request->query->get('code', ''));
        if ($brut === '') {
            return $this->json(['ok' => false, 'message' => 'QR code vide ou illisible.'], 422);
        }

        $uuid = $this->extraireUuid($brut);
        if ($uuid !== null) {
            $machine = $this->trouver(Equipement::class, $uuid);
            if ($machine instanceof Equipement) {
                return $this->json([
                    'ok' => true,
                    'type' => 'machine',
                    'machine' => $this->machineResume($machine, true),
                    'organe' => null,
                ]);
            }

            $organe = $this->trouver(Organe::class, $uuid);
            if ($organe instanceof Organe && $organe->getMachine() instanceof Equipement) {
                return $this->json([
                    'ok' => true,
                    'type' => 'organe',
                    'machine' => $this->machineResume($organe->getMachine(), true),
                    'organe' => $this->organeResume($organe),
                ]);
            }
        }

        $code = mb_substr($brut, 0, 80);
        $machines = $this->em->getRepository(Equipement::class)->createQueryBuilder('e')
            ->where('UPPER(e.code) = :code OR UPPER(e.nom) = :code')
            ->setParameter('code', mb_strtoupper($code))
            ->setMaxResults(10)
            ->getQuery()
            ->getResult();

        $organes = $this->em->getRepository(Organe::class)->createQueryBuilder('o')
            ->leftJoin('o.machine', 'm')->addSelect('m')
            ->where('UPPER(o.code) = :code')
            ->setParameter('code', mb_strtoupper($code))
            ->setMaxResults(10)
            ->getQuery()
            ->getResult();

        if (count($machines) === 1 && count($organes) === 0) {
            return $this->json([
                'ok' => true,
                'type' => 'machine',
                'machine' => $this->machineResume($machines[0], true),
                'organe' => null,
            ]);
        }

        if (count($machines) === 0 && count($organes) === 1 && $organes[0]->getMachine() instanceof Equipement) {
            return $this->json([
                'ok' => true,
                'type' => 'organe',
                'machine' => $this->machineResume($organes[0]->getMachine(), true),
                'organe' => $this->organeResume($organes[0]),
            ]);
        }

        $listeMachines = [];
        foreach ($machines as $machine) {
            if ($machine instanceof Equipement) {
                $listeMachines[] = $this->machineResume($machine);
            }
        }

        $listeOrganes = [];
        foreach ($organes as $organe) {
            if ($organe instanceof Organe && $organe->getMachine() instanceof Equipement) {
                $item = $this->organeResume($organe);
                $item['machine_id'] = (string) $organe->getMachine()->getId();
                $item['machine_nom'] = $organe->getMachine()->getNom();
                $listeOrganes[] = $item;
            }
        }

        if (!$listeMachines && !$listeOrganes) {
            return $this->json([
                'ok' => false,
                'code' => 'introuvable',
                'message' => 'Aucune machine ni organe ne correspond à ce QR code.',
            ], 404);
        }

        return $this->json([
            'ok' => true,
            'type' => 'liste',
            'machines' => $listeMachines,
            'organes' => $listeOrganes,
        ]);
    }

    #[Route('/interventions', name: 'interventions', methods: ['GET'])]
    public function interventions(Request $request): JsonResponse
    {
        if (!$this->autorise(self::ROLES_LECTURE)) {
            return $this->refus();
        }

        $q = mb_substr(trim((string) $request->query->get('q', '')), 0, 80);
        $machineId = (string) $request->query->get('machine', '');
        $page = max(1, (int) $request->query->get('page', 1));
        $parPage = 30;

        $qb = $this->em->getRepository(FicheIntervention::class)->createQueryBuilder('f')
            ->leftJoin('f.equipement', 'e')->addSelect('e')
            ->leftJoin('f.type_intervention', 't')->addSelect('t')
            ->leftJoin('f.nature', 'na')->addSelect('na')
            ->leftJoin('f.origine', 'o')->addSelect('o')
            ->leftJoin('f.priorite', 'p')->addSelect('p')
            ->leftJoin('f.statut', 's')->addSelect('s');

        if ($machineId !== '' && Uuid::isValid($machineId)) {
            $qb->andWhere('f.equipement = :machine')->setParameter('machine', Uuid::fromString($machineId));
        }

        if ($q !== '') {
            $qb->andWhere('LOWER(f.reference) LIKE :q OR LOWER(f.sujet) LIKE :q OR LOWER(COALESCE(e.nom, \'\')) LIKE :q OR LOWER(COALESCE(e.code, \'\')) LIKE :q')
                ->setParameter('q', '%' . mb_strtolower($q) . '%');
        }

        $total = (int) (clone $qb)->select('COUNT(f.id)')->getQuery()->getSingleScalarResult();
        $fiches = $qb->orderBy('f.created_at', 'DESC')
            ->setFirstResult(($page - 1) * $parPage)
            ->setMaxResults($parPage)
            ->getQuery()
            ->getResult();

        $items = [];
        foreach ($fiches as $fiche) {
            if ($fiche instanceof FicheIntervention) {
                $items[] = $this->interventionResume($fiche);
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

    #[Route('/interventions/{id}', name: 'intervention_detail', methods: ['GET'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function intervention(string $id): JsonResponse
    {
        if (!$this->autorise(self::ROLES_LECTURE)) {
            return $this->refus();
        }

        $fiche = $this->trouver(FicheIntervention::class, $id);
        if (!$fiche instanceof FicheIntervention) {
            return $this->json(['ok' => false, 'message' => 'Fiche d’intervention introuvable.'], 404);
        }

        return $this->json(['ok' => true, 'data' => $this->interventionResume($fiche, true)]);
    }

    #[Route('/interventions', name: 'intervention_creer', methods: ['POST'])]
    public function creerIntervention(Request $request): JsonResponse
    {
        if (!$this->autorise(self::ROLES_INTERVENTION)) {
            return $this->json([
                'ok' => false,
                'code' => 'acces_refuse',
                'message' => 'L’enregistrement d’une intervention est réservé aux techniciens et responsables maintenance.',
            ], 403);
        }

        $data = $this->donnees($request);
        $machineId = (string) ($data['machine'] ?? '');
        $machine = $this->trouver(Equipement::class, $machineId);
        if (!$machine instanceof Equipement) {
            return $this->json(['ok' => false, 'message' => 'Sélectionnez une machine valide.'], 422);
        }

        $sujet = trim((string) ($data['sujet'] ?? ''));
        if ($sujet === '') {
            return $this->json(['ok' => false, 'message' => 'Le sujet de l’intervention est obligatoire.'], 422);
        }
        if (mb_strlen($sujet) > 255) {
            return $this->json(['ok' => false, 'message' => 'Le sujet dépasse 255 caractères.'], 422);
        }

        $type = $this->choix(TypeIntervention::class, (string) ($data['type_intervention'] ?? ''));
        $origine = $this->choix(OrigineIntervention::class, (string) ($data['origine'] ?? ''));
        if (!$type || !$origine) {
            return $this->json(['ok' => false, 'message' => 'Le type et l’origine de l’intervention sont obligatoires.'], 422);
        }

        $date = trim((string) ($data['date_planifiee'] ?? ''));
        $debut = null;
        if ($date !== '') {
            $debut = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$debut || $debut->format('Y-m-d') !== $date) {
                return $this->json(['ok' => false, 'message' => 'Date planifiée invalide.'], 422);
            }
        }
        if (!$debut) {
            $debut = new \DateTimeImmutable('today');
        }

        $utilisateur = $this->getUser();
        $auteur = trim((string) ($utilisateur?->getUserIdentifier() ?? 'mobile'));
        if (is_object($utilisateur) && method_exists($utilisateur, 'getNom')) {
            $nom = trim((string) $utilisateur->getNom() . ' ' . (string) (method_exists($utilisateur, 'getPrenoms') ? $utilisateur->getPrenoms() : ''));
            if ($nom !== '') {
                $auteur = $nom;
            }
        }

        $fiche = (new FicheIntervention())
            ->setReference($this->referenceIntervention())
            ->setSujet($sujet)
            ->setDescription($this->texte($data, 'description', 5000))
            ->setEquipement($machine)
            ->setTypeIntervention($type)
            ->setOrigine($origine)
            ->setPriorite($this->choix(Priorite::class, (string) ($data['priorite'] ?? '')))
            ->setNature($this->choix(NatureIntervention::class, (string) ($data['nature_intervention'] ?? '')))
            ->setStatut($this->choix(StatutIntervention::class, (string) ($data['statut'] ?? '')))
            ->setPreciserEmplacement($this->texte($data, 'emplacement', 255))
            ->setDemandeur($auteur)
            ->setArretMachine((bool) ($data['arret_machine'] ?? false))
            ->setDateDebutPlanifie(\DateTime::createFromImmutable($debut))
            ->setCreatedAt(new \DateTimeImmutable())
            ->setCreatedBy(mb_substr($auteur, 0, 255));

        try {
            $this->em->persist($fiche);
            $this->em->flush();

            return $this->json([
                'ok' => true,
                'message' => 'Intervention enregistrée.',
                'data' => $this->interventionResume($fiche, true),
            ], 201);
        } catch (\Throwable $e) {
            $reference = bin2hex(random_bytes(5));
            $this->logger->error('Mobile maintenance : création intervention impossible ' . $reference, ['exception' => $e]);

            return $this->json([
                'ok' => false,
                'code' => 'erreur_technique',
                'reference' => $reference,
                'message' => 'Enregistrement impossible. Référence : ' . $reference . '.',
            ], 500);
        }
    }

    /**
     * Enregistre la photo optionnelle envoyée en multipart/form-data (champ « photo »).
     * Les limites et formats sont identiques à l'écran web de la fiche machine.
     */
    private function enregistrerPhotoMachine(Request $request): ?string
    {
        $photo = $request->files->get('photo');
        if (!$photo instanceof UploadedFile || $photo->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (!$photo->isValid()) {
            throw new \DomainException('Photo non reçue ou transfert interrompu. Choisissez à nouveau le fichier.');
        }
        if ($photo->getSize() <= 0 || $photo->getSize() > 6 * 1024 * 1024) {
            throw new \DomainException('La photo est limitée à 6 Mo.');
        }

        $mime = (string) $photo->getMimeType();
        try {
            $mimeFiable = (new \finfo(FILEINFO_MIME_TYPE))->file($photo->getPathname());
            if (is_string($mimeFiable) && $mimeFiable !== '') {
                $mime = $mimeFiable;
            }
        } catch (\Throwable) {
            // On garde le type MIME déclaré par Symfony si finfo n'est pas disponible.
        }
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime])) {
            throw new \DomainException('La photo doit être au format JPEG, PNG ou WebP.');
        }
        $dimensions = @getimagesize($photo->getPathname());
        if (!is_array($dimensions) || ($dimensions[0] ?? 0) < 1 || ($dimensions[1] ?? 0) < 1
            || ((int) $dimensions[0] * (int) $dimensions[1]) > 30_000_000) {
            throw new \DomainException('Image illisible ou supérieure à 30 millions de pixels.');
        }

        $dossier = $this->projectDir . '/public/uploads/machines/photos';
        if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
            throw new \RuntimeException('Le dossier de stockage des photos est inaccessible.');
        }
        $nomFichier = 'machine_' . Uuid::v7()->toRfc4122() . '.' . $extensions[$mime];
        $photo->move($dossier, $nomFichier);

        return 'uploads/machines/photos/' . $nomFichier;
    }

    private function machinesQuery(): \Doctrine\ORM\QueryBuilder
    {
        return $this->em->getRepository(Equipement::class)->createQueryBuilder('e')
            ->leftJoin('e.site', 'si')->addSelect('si')
            ->leftJoin('e.atelier', 'at')->addSelect('at')
            ->leftJoin('e.categorieMachine', 'cat')->addSelect('cat')
            ->leftJoin('e.natureMachine', 'nat')->addSelect('nat')
            ->leftJoin('e.constructeurMachine', 'con')->addSelect('con')
            ->leftJoin('e.etat', 'et')->addSelect('et')
            ->leftJoin('e.criticite', 'cr')->addSelect('cr')
            ->where('e.site IS NOT NULL OR e.atelier IS NOT NULL OR e.fiche_technique IS NOT NULL OR e.photo IS NOT NULL');
    }

    /** @return array<string,mixed> */
    private function machineResume(Equipement $machine, bool $detaille = false): array
    {
        $resume = [
            'id' => (string) $machine->getId(),
            'code' => $machine->getCode(),
            'nom' => $machine->getNom(),
            'categorie' => $machine->getCategorieMachine()?->getLibelle(),
            'nature' => $machine->getNatureMachine()?->getLibelle(),
            'constructeur' => $machine->getConstructeurMachine()?->getNom() ?: $machine->getConstructeur(),
            'modele' => $machine->getModele(),
            'numero_serie' => $machine->getNumeroSerie(),
            'site' => $machine->getSite()?->getNom(),
            'atelier' => $machine->getAtelier()?->getNom(),
            'localisation' => $machine->getLocalisationPrecise(),
            'etat' => $machine->getEtat()?->getLibelle(),
            'criticite' => $machine->getCriticite()?->getLibelle(),
            'annee_mise_service' => $machine->getAnneeMiseService(),
            'photo' => $machine->getPhoto(),
            'actif' => $machine->isActif(),
            'nb_organes' => $machine->getOrganes()->count(),
        ];

        if ($detaille) {
            $resume['fiche_technique'] = $machine->getFicheTechnique();
            $resume['nb_interventions'] = $this->em->getRepository(FicheIntervention::class)->count(['equipement' => $machine]);
        }

        return $resume;
    }

    /** @return array<string,mixed> */
    private function organeResume(Organe $organe): array
    {
        return [
            'id' => (string) $organe->getId(),
            'code' => $organe->getCode(),
            'nom' => $organe->getNom(),
            'description' => $organe->getDescription(),
            'reference_constructeur' => $organe->getReferenceConstructeur(),
            'criticite' => $organe->getCriticite(),
            'quantite' => $organe->getQuantite(),
            'actif' => $organe->isActif(),
            'parent_id' => $organe->getParent() ? (string) $organe->getParent()->getId() : null,
            'niveau' => $organe->getProfondeur() - 1,
            'nb_pieces' => $organe->getPieces()->count(),
        ];
    }

    /** @return array<string,mixed> */
    private function interventionResume(FicheIntervention $fiche, bool $detaille = false): array
    {
        $techniciens = [];
        foreach ($fiche->getCodeTechnicien() as $technicien) {
            if (method_exists($technicien, 'getNom')) {
                $nom = trim((string) $technicien->getNom() . ' ' . (string) ($technicien->getPrenoms() ?? ''));
                $techniciens[] = $nom !== '' ? $nom : (string) $technicien->getUserIdentifier();
            }
        }

        $resume = [
            'id' => (string) $fiche->getId(),
            'reference' => $fiche->getReference(),
            'sujet' => $fiche->getSujet(),
            'machine_id' => $fiche->getEquipement() ? (string) $fiche->getEquipement()->getId() : null,
            'machine' => $fiche->getEquipement()?->getNom(),
            'machine_code' => $fiche->getEquipement()?->getCode(),
            'type' => $fiche->getTypeIntervention()?->getLibelle(),
            'nature' => $fiche->getNature()?->getLibelle(),
            'origine' => $fiche->getOrigine()?->getLibelle(),
            'priorite' => $fiche->getPriorite()?->getLibelle(),
            'statut' => $fiche->getStatut()?->getLibelle(),
            'demandeur' => $fiche->getDemandeur(),
            'date_creation' => $this->date($fiche->getCreatedAt()),
            'date_planifiee' => $this->date($fiche->getDateDebutPlanifie()),
            'date_debut_reelle' => $this->date($fiche->getDateDebutReel()),
            'date_fin_reelle' => $this->date($fiche->getDateFinReel()),
            'arret_machine' => (bool) $fiche->isArretMachine(),
            'techniciens' => $techniciens,
        ];

        if ($detaille) {
            $resume['description'] = $fiche->getDescription();
            $resume['cause'] = $fiche->getCause();
            $resume['emplacement'] = $fiche->getPreciserEmplacement();
            $resume['site'] = $fiche->getEquipement()?->getSite()?->getNom();
            $resume['atelier'] = $fiche->getEquipement()?->getAtelier()?->getNom();
        }

        return $resume;
    }

    /** @return list<array{id:string,libelle:string,parent_id:?string}> */
    private function options(string $classe, string $champLibelle, array $criteres = []): array
    {
        $options = [];
        foreach ($this->em->getRepository($classe)->findBy($criteres, [$champLibelle => 'ASC'], 500) as $objet) {
            $libelle = method_exists($objet, 'get' . ucfirst($champLibelle)) ? $objet->{'get' . ucfirst($champLibelle)}() : null;
            $options[] = [
                'id' => (string) $objet->getId(),
                'libelle' => (string) ($libelle ?? $objet->getId()),
                'parent_id' => null,
            ];
        }

        return $options;
    }

    /** @return list<array{id:string,libelle:string,parent_id:?string}> */
    private function optionsAteliers(): array
    {
        $options = [];
        foreach ($this->em->getRepository(Atelier::class)->findBy(['actif' => true], ['nom' => 'ASC'], 500) as $atelier) {
            $options[] = [
                'id' => (string) $atelier->getId(),
                'libelle' => $atelier->getNom(),
                'parent_id' => $atelier->getSite() ? (string) $atelier->getSite()->getId() : null,
            ];
        }

        return $options;
    }

    private function choix(string $classe, string $id): ?object
    {
        if ($id === '' || !Uuid::isValid($id)) {
            return null;
        }

        return $this->em->find($classe, Uuid::fromString($id));
    }

    private function trouver(string $classe, string $id): ?object
    {
        if (!Uuid::isValid($id)) {
            return null;
        }

        return $this->em->find($classe, Uuid::fromString($id));
    }

    private function extraireUuid(string $valeur): ?string
    {
        if (Uuid::isValid($valeur)) {
            return $valeur;
        }

        if (preg_match('/([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})/i', $valeur, $m)) {
            return $m[1];
        }

        return null;
    }

    private function referenceIntervention(): string
    {
        do {
            $reference = 'INT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while ($this->em->getRepository(FicheIntervention::class)->findOneBy(['reference' => $reference]));

        return $reference;
    }

    private function texte(array $data, string $champ, int $max): ?string
    {
        $valeur = trim((string) ($data[$champ] ?? ''));
        if ($valeur === '') {
            return null;
        }

        return mb_substr($valeur, 0, $max);
    }

    private function date(?\DateTimeInterface $date): ?string
    {
        return $date?->format('Y-m-d');
    }

    private function autorise(array $roles): bool
    {
        foreach ($roles as $role) {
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
            'message' => 'Votre profil n’est pas autorisé à accéder au module maintenance.',
        ], 403);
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
