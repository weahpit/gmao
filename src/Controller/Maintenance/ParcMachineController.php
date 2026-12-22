<?php

namespace App\Controller\Maintenance;

use App\Entity\Atelier;
use App\Entity\Equipement;
use App\Entity\Maintenance\CategorieMachine;
use App\Entity\Maintenance\ConstructeurMachine;
use App\Entity\Maintenance\MachineDocument;
use App\Entity\Maintenance\NatureMachine;
use App\Entity\Maintenance\TypeDocumentTechnique;
use App\Entity\Maintenance\MachineTypologie;
use App\Entity\Maintenance\Organe;
use App\Entity\Maintenance\OrganePiece;
use App\Entity\Maintenance\TypologieMaintenance;
use App\Entity\Site;
use App\Service\Administration\AccesMenu;
use App\Service\Image\ReducteurImage;
use App\Service\Reunion\QrCodeReunion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Uid\Uuid;

#[Route('/maintenance/parc-machines', name: 'parc_machines_')]
final class ParcMachineController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AccesMenu $acces,
        private readonly ReducteurImage $images,
        private readonly QrCodeReunion $qr,
    ) {
    }

    private function securiser(bool $ecriture = false): void
    {
        $this->denyAccessUnlessGranted($ecriture ? 'IS_AUTHENTICATED_FULLY' : 'IS_AUTHENTICATED_REMEMBERED');
    }

    /**
     * Droits utiles aux vues : « ecrire » correspond ici à la modification
     * d'une machine existante, « ajouter » à la création d'une nouvelle fiche.
     *
     * @return array<string, bool>
     */
    private function droitsParc(): array
    {
        $droits = $this->acces->droitsCourants();
        $droits['ajouter'] = $this->acces->peutAjouterParc();
        $droits['modifier'] = $this->acces->peutModifierParc();
        $droits['ecrire'] = $droits['modifier'];
        return $droits;
    }

    private function csrf(Request $request, string $id): void
    {
        if (!$this->isCsrfTokenValid($id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Session expirée ou formulaire invalide. Rechargez la page.');
        }
    }

    /** Requête envoyée par la fiche machine sans rechargement complet. */
    private function estAjax(Request $request): bool
    {
        return $request->isXmlHttpRequest()
            || str_contains((string) $request->headers->get('Accept'), 'application/json');
    }

    /**
     * Réponse unifiée : JSON pour les appels AJAX, redirection + flash sinon.
     *
     * @param array<string, mixed> $extra
     * @param array<string, mixed> $parametres
     */
    private function repondre(
        Request $request,
        bool $ok,
        string $message,
        array $extra = [],
        string $route = 'parc_machines_detail',
        array $parametres = [],
    ): Response {
        if ($this->estAjax($request)) {
            return $this->json(array_merge(['ok' => $ok, 'message' => $message], $extra), $ok ? 200 : 422);
        }

        $this->addFlash($ok ? 'success' : 'danger', $message);

        return $this->redirectToRoute($route, $parametres);
    }

    /**
     * Génère une URL sans faire échouer le rendu si le cache de routes
     * n'a pas encore été reconstruit après un déploiement.
     *
     * @param array<string, mixed> $parametres
     */
    private function urlSiDisponible(string $route, array $parametres = []): ?string
    {
        try {
            return $this->generateUrl($route, $parametres);
        } catch (RouteNotFoundException) {
            return null;
        }
    }

    private function machine(string $id): Equipement
    {
        if (!Uuid::isValid($id)) {
            throw $this->createNotFoundException('Machine introuvable.');
        }
        $machine = $this->em->getRepository(Equipement::class)->find(Uuid::fromString($id));
        if (!$machine) {
            throw $this->createNotFoundException('Machine introuvable.');
        }
        return $machine;
    }

    private function texte(Request $request, string $champ, int $max = 255, bool $obligatoire = false): string
    {
        $valeur = trim((string) $request->request->get($champ, ''));
        if (mb_strlen($valeur) > $max) {
            throw new \DomainException('Le champ « ' . $champ . ' » dépasse ' . $max . ' caractères.');
        }
        if ($obligatoire && $valeur === '') {
            throw new \DomainException('Le champ « ' . $champ . ' » est obligatoire.');
        }
        return $valeur;
    }

    private function entier(?string $valeur, int $min = 0, int $max = 999999): ?int
    {
        if ($valeur === null || trim($valeur) === '') {
            return null;
        }
        $nombre = (int) $valeur;
        if ($nombre < $min || $nombre > $max) {
            throw new \DomainException('Valeur numérique hors limites.');
        }
        return $nombre;
    }

    private function choix(string $classe, ?string $id): mixed
    {
        if (!$id || !Uuid::isValid($id)) {
            return null;
        }
        return $this->em->getRepository($classe)->find(Uuid::fromString($id));
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $this->securiser();
        $this->acces->exiger('consulter');

        $q = trim((string) $request->query->get('q', ''));
        $siteId = (string) $request->query->get('site', '');
        $atelierId = (string) $request->query->get('atelier', '');
        $criticiteId = (string) $request->query->get('criticite', '');

        $sites = $this->em->getRepository(Site::class)->findBy([], ['nom' => 'ASC']);
        $ateliers = $this->em->getRepository(Atelier::class)->findBy([], ['nom' => 'ASC']);
        $criticites = $this->em->getRepository(\App\Entity\Criticite::class)->findBy([], ['libelle' => 'ASC']);

        $qb = $this->em->getRepository(Equipement::class)->createQueryBuilder('e')
            ->leftJoin('e.site', 's')->addSelect('s')
            ->leftJoin('e.atelier', 'a')->addSelect('a')
            ->leftJoin('e.criticite', 'c')->addSelect('c')
            ->leftJoin('e.organes', 'o')->addSelect('o')
            ->leftJoin('e.typologies', 't')->addSelect('t')
            ->leftJoin('t.typologie', 'ty')->addSelect('ty')
            ->where('e.site IS NOT NULL OR e.atelier IS NOT NULL OR e.fiche_technique IS NOT NULL OR e.photo IS NOT NULL');

        if ($q !== '') {
            $qb->andWhere('LOWER(e.code) LIKE :q OR LOWER(e.nom) LIKE :q OR LOWER(COALESCE(e.numero_serie, \'\')) LIKE :q OR LOWER(COALESCE(e.modele, \'\')) LIKE :q')
                ->setParameter('q', '%' . mb_strtolower(mb_substr($q, 0, 80)) . '%');
        }
        if ($siteId !== '' && Uuid::isValid($siteId)) {
            $qb->andWhere('e.site = :site')->setParameter('site', Uuid::fromString($siteId));
        }
        if ($atelierId !== '' && Uuid::isValid($atelierId)) {
            $qb->andWhere('e.atelier = :atelier')->setParameter('atelier', Uuid::fromString($atelierId));
        }
        if ($criticiteId !== '' && Uuid::isValid($criticiteId)) {
            $qb->andWhere('e.criticite = :criticite')->setParameter('criticite', Uuid::fromString($criticiteId));
        }

        $machines = $qb->orderBy('s.nom', 'ASC')->addOrderBy('a.nom', 'ASC')->addOrderBy('e.nom', 'ASC')
            ->setMaxResults(800)->getQuery()->getResult();

        $toutes = $this->em->getRepository(Equipement::class)->createQueryBuilder('e')
            ->select('COUNT(e.id)')->where('e.site IS NOT NULL OR e.atelier IS NOT NULL')->getQuery()->getSingleScalarResult();
        $nbOrganes = (int) $this->em->createQuery('SELECT COUNT(o.id) FROM App\\Entity\\Maintenance\\Organe o')->getSingleScalarResult();
        $nbDocuments = (int) $this->em->createQuery('SELECT COUNT(d.id) FROM App\\Entity\\Maintenance\\MachineDocument d')->getSingleScalarResult();
        $critiques = (int) $this->em->getRepository(Equipement::class)->createQueryBuilder('e')
            ->select('COUNT(e.id)')->leftJoin('e.criticite', 'c')->where('UPPER(c.libelle) LIKE :critique')->setParameter('critique', '%CRITIQUE%')->andWhere('e.site IS NOT NULL OR e.atelier IS NOT NULL')
            ->getQuery()->getSingleScalarResult();

        // Arborescence Sites → Ateliers → Machines.
        $arbre = [];
        foreach ($sites as $site) {
            $noeud = ['site' => $site, 'ateliers' => [], 'directes' => []];
            foreach ($ateliers as $atelier) {
                if ($atelier->getSite() && (string) $atelier->getSite()->getId() === (string) $site->getId()) {
                    $liste = [];
                    foreach ($machines as $machine) {
                        if ($machine->getAtelier() && (string) $machine->getAtelier()->getId() === (string) $atelier->getId()) {
                            $liste[] = $machine;
                        }
                    }
                    $noeud['ateliers'][] = ['atelier' => $atelier, 'machines' => $liste];
                }
            }
            foreach ($machines as $machine) {
                if ($machine->getSite() && !$machine->getAtelier() && (string) $machine->getSite()->getId() === (string) $site->getId()) {
                    $noeud['directes'][] = $machine;
                }
            }
            $arbre[] = $noeud;
        }
        $sansSite = [];
        foreach ($machines as $machine) {
            if (!$machine->getSite()) {
                $sansSite[] = $machine;
            }
        }

        return $this->render('maintenance/parc/index.html.twig', [
            'machines' => $machines,
            'sites' => $sites,
            'ateliers' => $ateliers,
            'arbre' => $arbre,
            'sansSite' => $sansSite,
            'q' => $q,
            'siteId' => $siteId,
            'atelierId' => $atelierId,
            'criticiteId' => $criticiteId,
            'criticites' => $criticites,
            'stats' => ['machines' => (int) $toutes, 'organes' => $nbOrganes, 'documents' => $nbDocuments, 'critiques' => $critiques],
            'droits' => $this->droitsParc(),
            'estAdmin' => $this->isGranted('ROLE_ADMIN'),
            'supprimerUrls' => $this->urlsSuppression($machines),
        ]);
    }

    /**
     * @param Equipement[] $machines
     * @return array<string, string|null>
     */
    private function urlsSuppression(array $machines): array
    {
        $urls = [];
        foreach ($machines as $machine) {
            $urls[(string) $machine->getId()] = $this->urlSiDisponible('parc_machines_supprimer', ['id' => $machine->getId()]);
        }

        return $urls;
    }

    #[Route('/etiquettes', name: 'etiquettes', methods: ['GET'])]
    public function etiquettes(Request $request): Response
    {
        $this->securiser();
        $this->acces->exiger('imprimer');

        $formats = [
            'A3' => ['largeur' => 297, 'hauteur' => 420, 'libelle' => 'A3'],
            'A4' => ['largeur' => 210, 'hauteur' => 297, 'libelle' => 'A4'],
            'A5' => ['largeur' => 148, 'hauteur' => 210, 'libelle' => 'A5'],
            'A6' => ['largeur' => 105, 'hauteur' => 148, 'libelle' => 'A6'],
            'MINI' => ['largeur' => 70, 'hauteur' => 40, 'libelle' => 'Mini 70 × 40 mm'],
        ];
        $format = strtoupper((string) $request->query->get('format', 'A4'));
        if (!isset($formats[$format])) {
            $format = 'A4';
        }
        $orientation = strtolower((string) $request->query->get('orientation', 'portrait')) === 'paysage' ? 'paysage' : 'portrait';

        $ids = $request->query->all('ids');
        if (isset($ids['']) || !is_array($ids)) {
            $ids = [];
        }
        $ids = array_values(array_filter(array_map('strval', $ids), static fn (string $id): bool => Uuid::isValid($id)));
        if ($ids === []) {
            $brut = (string) $request->query->get('selection', '');
            foreach (explode(',', $brut) as $morceau) {
                $morceau = trim($morceau);
                if (Uuid::isValid($morceau)) {
                    $ids[] = $morceau;
                }
            }
        }

        $qb = $this->em->getRepository(Equipement::class)->createQueryBuilder('e')
            ->leftJoin('e.site', 's')->addSelect('s')
            ->leftJoin('e.atelier', 'a')->addSelect('a')
            ->where('e.site IS NOT NULL OR e.atelier IS NOT NULL');
        if ($ids !== []) {
            $qb->andWhere('e.id IN (:ids)')->setParameter('ids', array_map(static fn (string $id) => Uuid::fromString($id), array_slice(array_unique($ids), 0, 300)));
        }
        $machines = $qb->orderBy('s.nom', 'ASC')->addOrderBy('a.nom', 'ASC')->addOrderBy('e.nom', 'ASC')
            ->setMaxResults(300)->getQuery()->getResult();

        $qrs = [];
        foreach ($machines as $machine) {
            $qrs[(string) $machine->getId()] = $this->qr->dataUri(
                $this->generateUrl('parc_machines_detail', ['id' => $machine->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
                300
            );
        }

        $largeurDisponible = ($orientation === 'paysage' ? $formats[$format]['hauteur'] : $formats[$format]['largeur']) - 12;
        $largeurCarte = ['A3' => 66, 'A4' => 62, 'A5' => 62, 'A6' => 62, 'MINI' => 70][$format];
        $colonnes = max(1, (int) floor($largeurDisponible / $largeurCarte));

        return $this->render('maintenance/parc/etiquettes.html.twig', [
            'machines' => $machines,
            'qrs' => $qrs,
            'format' => $format,
            'orientation' => $orientation,
            'formats' => $formats,
            'largeur' => $formats[$format]['largeur'],
            'hauteur' => $formats[$format]['hauteur'],
            'colonnes' => $colonnes,
        ]);
    }

    #[Route('/nouvelle', name: 'new', methods: ['GET', 'POST'])]
    #[Route('/{id}/modifier', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function formulaire(Request $request, ?string $id = null): Response
    {
        $this->securiser($request->isMethod('POST'));
        if ($id !== null) {
            $this->acces->exigerModifierParc();
        } else {
            $this->acces->exigerAjouterParc();
        }

        $machine = $id ? $this->machine($id) : new Equipement();
        $sites = $this->em->getRepository(Site::class)->findBy(['actif' => true], ['nom' => 'ASC']);
        $ateliers = $this->em->getRepository(Atelier::class)->findBy(['actif' => true], ['nom' => 'ASC']);

        if ($request->isMethod('POST')) {
            $this->csrf($request, 'parc_machine_' . ($id ?? 'new'));
            try {
                $this->hydrater($machine, $request, $sites);
                $this->em->persist($machine);
                $this->em->flush();
                $this->addFlash('success', $id ? 'Machine mise à jour.' : 'Machine créée. Complétez ses organes et sa documentation.');
                return $this->redirectToRoute('parc_machines_detail', ['id' => $machine->getId()]);
            } catch (\Throwable $e) {
                $this->addFlash('danger', $e instanceof \DomainException ? $e->getMessage() : 'Enregistrement impossible : ' . $e->getMessage());
            }
        }

        return $this->render('maintenance/parc/form.html.twig', [
            'machine' => $machine,
            'sites' => $sites,
            'ateliers' => $ateliers,
            'categories' => $this->em->getRepository(CategorieMachine::class)->findBy(['actif' => true], ['libelle' => 'ASC']),
            'naturesMachines' => $this->em->getRepository(NatureMachine::class)->findBy(['actif' => true], ['libelle' => 'ASC']),
            'constructeurs' => $this->em->getRepository(ConstructeurMachine::class)->findBy(['actif' => true], ['nom' => 'ASC']),
            'marques' => $this->em->getRepository(\App\Entity\Marque::class)->findBy([], ['nom' => 'ASC']),
            'etats' => $this->em->getRepository(\App\Entity\EtatEquipement::class)->findBy([], ['libelle' => 'ASC']),
            'criticites' => $this->em->getRepository(\App\Entity\Criticite::class)->findBy([], ['libelle' => 'ASC']),
            'natures' => $this->em->getRepository(NatureMachine::class)->findBy(['actif' => true], ['libelle' => 'ASC']),
        ]);
    }

    /**
     * @param Site[] $sites
     */
    private function hydrater(Equipement $machine, Request $request, array $sites): void
    {
        $code = strtoupper($this->texte($request, 'code', 20));
        $nom = $this->texte($request, 'nom', 255, true);
        $site = $this->choix(Site::class, (string) $request->request->get('site'));
        $atelier = $this->choix(Atelier::class, (string) $request->request->get('atelier'));

        if ($atelier && $atelier->getSite()) {
            if ($site && (string) $site->getId() !== (string) $atelier->getSite()->getId()) {
                throw new \DomainException('L’atelier sélectionné n’appartient pas au site choisi.');
            }
            $site = $atelier->getSite();
        }

        if ($code === '') {
            $code = $this->codeAutomatique($site, $atelier, $machine->getId() ? (string) $machine->getId() : null);
        }
        $doublon = $this->em->getRepository(Equipement::class)->findOneBy(['code' => $code]);
        if ($doublon && (!$machine->getId() || (string) $doublon->getId() !== (string) $machine->getId())) {
            throw new \DomainException('Le code « ' . $code . ' » est déjà utilisé par une autre machine.');
        }

        $machine
            ->setCode($code)
            ->setNom($nom)
            ->setSite($site)
            ->setAtelier($atelier)
            ->setCategorieMachine($this->choix(CategorieMachine::class, (string) $request->request->get('categorie')))
            ->setNatureMachine($this->choix(NatureMachine::class, (string) $request->request->get('nature')))
            ->setConstructeurMachine($this->choix(ConstructeurMachine::class, (string) $request->request->get('constructeur_machine')))
            ->setMarque($this->choix(\App\Entity\Marque::class, (string) $request->request->get('marque')))
            ->setEtat($this->choix(\App\Entity\EtatEquipement::class, (string) $request->request->get('etat')))
            ->setCriticite($this->choix(\App\Entity\Criticite::class, (string) $request->request->get('criticite')))
            ->setModele($this->texte($request, 'modele', 100) ?: null)
            ->setNumeroSerie($this->texte($request, 'numero_serie', 100) ?: null)
            ->setConstructeur($this->choix(ConstructeurMachine::class, (string) $request->request->get('constructeur_machine'))?->getNom() ?: ($this->texte($request, 'constructeur', 120) ?: null))
            ->setPuissance($this->texte($request, 'puissance', 50) ?: null)
            ->setCapacite($this->texte($request, 'capacite', 80) ?: null)
            ->setLocalisationPrecise($this->texte($request, 'localisation_precise', 255) ?: null)
            ->setFicheTechnique($this->texte($request, 'fiche_technique', 20000) ?: null)
            ->setAnneeMiseService($this->entier($request->request->get('annee_mise_service'), 1900, (int) date('Y') + 1))
            ->setActif($request->request->get('actif') === '1');

        $date = trim((string) $request->request->get('date_entree', ''));
        $machine->setDateEntree($date !== '' ? new \DateTime($date) : null);

        $photo = $request->files->get('photo');
        if ($photo && $photo->isValid()) {
            if ($photo->getSize() > 6 * 1024 * 1024) {
                throw new \DomainException('La photo est limitée à 6 Mo.');
            }
            $mime = (string) $photo->getMimeType();
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                throw new \DomainException('La photo doit être au format JPEG, PNG ou WebP.');
            }
            $dossier = $this->getParameter('kernel.project_dir') . '/public/uploads/machines/photos';
            if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
                throw new \DomainException('Le dossier de stockage des photos est inaccessible.');
            }
            $extension = $mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'jpg');
            $nomFichier = 'machine_' . Uuid::v7()->toRfc4122() . '.' . $extension;
            $reduction = $this->images->reduire($photo->getPathname(), 350000);
            if ($reduction !== null) {
                if (!copy($reduction['chemin'], $dossier . '/' . $nomFichier)) {
                    throw new \DomainException('La photo n’a pas pu être enregistrée.');
                }
            } else {
                $photo->move($dossier, $nomFichier);
            }
            $ancienne = $machine->getPhoto();
            $machine->setPhoto('uploads/machines/photos/' . $nomFichier);
            if ($ancienne && str_starts_with($ancienne, 'uploads/machines/photos/')) {
                $cheminAncien = $this->getParameter('kernel.project_dir') . '/public/' . $ancienne;
                if (is_file($cheminAncien)) {
                    @unlink($cheminAncien);
                }
            }
        }
    }

    private function codeAutomatique(?Site $site, ?Atelier $atelier, ?string $exclure = null): string
    {
        $base = 'MCH';
        if ($site) { $base .= '-' . substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($site->getCode())), 0, 5); }
        if ($atelier) { $base .= '-' . substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($atelier->getCode())), 0, 4); }
        $base = substr($base, 0, 13);
        for ($i = 1; $i <= 999; ++$i) {
            $code = $base . '-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $existant = $this->em->getRepository(Equipement::class)->findOneBy(['code' => $code]);
            if (!$existant || ($exclure !== null && (string) $existant->getId() === $exclure)) {
                return $code;
            }
        }
        throw new \DomainException('Impossible de générer un code machine unique. Saisissez un code manuel.');
    }

    #[Route('/{id}', name: 'detail', methods: ['GET'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function detail(string $id): Response
    {
        $this->securiser();
        $this->acces->exiger('consulter');
        $machine = $this->machine($id);

        $organes = $this->em->getRepository(Organe::class)->createQueryBuilder('o')
            ->leftJoin('o.parent', 'p')->addSelect('p')
            ->leftJoin('o.pieces', 'pc')->addSelect('pc')
            ->leftJoin('pc.article', 'a')->addSelect('a')
            ->where('o.machine = :machine')->setParameter('machine', $machine)
            ->orderBy('o.code', 'ASC')->getQuery()->getResult();

        $parParent = [];
        foreach ($organes as $organe) {
            $cle = $organe->getParent() ? (string) $organe->getParent()->getId() : '0';
            $parParent[$cle][] = $organe;
        }
        $arbreOrganes = [];
        $vus = [];
        $parcourir = function (string $parentId, int $niveau) use (&$parcourir, &$arbreOrganes, &$vus, $parParent): void {
            if ($niveau > 8) { return; }
            foreach ($parParent[$parentId] ?? [] as $organe) {
                $oid = (string) $organe->getId();
                if (isset($vus[$oid])) { continue; }
                $vus[$oid] = true;
                $arbreOrganes[] = ['organe' => $organe, 'niveau' => $niveau];
                $parcourir($oid, $niveau + 1);
            }
        };
        $parcourir('0', 0);
        foreach ($organes as $organe) {
            if (!isset($vus[(string) $organe->getId()])) {
                $arbreOrganes[] = ['organe' => $organe, 'niveau' => 0];
            }
        }

        $nbPieces = 0;
        foreach ($organes as $organe) { $nbPieces += $organe->getPieces()->count(); }

        $documents = $this->em->getRepository(MachineDocument::class)->findBy(['machine' => $machine], ['createdAt' => 'DESC']);
        $liaisons = $this->em->getRepository(MachineTypologie::class)->createQueryBuilder('mt')
            ->leftJoin('mt.typologie', 't')->addSelect('t')
            ->where('mt.machine = :machine')->setParameter('machine', $machine)
            ->orderBy('t.libelle', 'ASC')->getQuery()->getResult();
        $typologies = $this->em->getRepository(TypologieMaintenance::class)->findBy(['actif' => true], ['libelle' => 'ASC']);
        $typesDocuments = $this->em->getRepository(TypeDocumentTechnique::class)->findBy(['actif' => true], ['ordre' => 'ASC', 'libelle' => 'ASC']);

        $articles = $this->em->getRepository(Equipement::class)->createQueryBuilder('e')
            ->where('e.id <> :machine')->setParameter('machine', $machine)
            ->orderBy('e.nom', 'ASC')->setMaxResults(500)->getQuery()->getResult();
        $articlesById = [];
        foreach ($articles as $article) { $articlesById[(string) $article->getId()] = $article; }
        foreach ($organes as $organe) {
            if ($organe->getArticle()) { $articlesById[(string) $organe->getArticle()->getId()] = $organe->getArticle(); }
        }
        $articles = array_values($articlesById);
        usort($articles, static fn (Equipement $a, Equipement $b): int => strcasecmp($a->getNom(), $b->getNom()));

        $qrUrl = $this->generateUrl('parc_machines_detail', ['id' => $machine->getId()], UrlGeneratorInterface::ABSOLUTE_URL);

        return $this->render('maintenance/parc/detail.html.twig', [
            'machine' => $machine,
            'arbreOrganes' => $arbreOrganes,
            'documents' => $documents,
            'nbPieces' => $nbPieces,
            'liaisons' => $liaisons,
            'typologies' => $typologies,
            'typesDocuments' => $typesDocuments,
            'articles' => $articles,
            'qrImage' => $this->qr->dataUri($qrUrl, 420),
            'qrUrl' => $qrUrl,
            'droits' => $this->droitsParc(),
            'sites' => $this->em->getRepository(Site::class)->findBy(['actif' => true], ['nom' => 'ASC']),
            'ateliers' => $this->em->getRepository(Atelier::class)->findBy(['actif' => true], ['nom' => 'ASC']),
            'estAdmin' => $this->isGranted('ROLE_ADMIN'),
            'deplacerUrl' => $this->urlSiDisponible('parc_machines_deplacer_site', ['id' => $machine->getId()]),
            'supprimerUrl' => $this->urlSiDisponible('parc_machines_supprimer', ['id' => $machine->getId()]),
        ]);
    }

    #[Route('/{id}/organes', name: 'organe_enregistrer', methods: ['POST'])]
    public function organeEnregistrer(string $id, Request $request): Response
    {
        $this->securiser(true);
        $this->acces->exigerModifierParc();
        $machine = $this->machine($id);
        $this->csrf($request, 'parc_machine_' . $id);
        $retour = ['id' => $id, '_fragment' => 'organes'];

        try {
            $organeId = (string) $request->request->get('organe_id', '');
            $organe = $organeId !== '' && Uuid::isValid($organeId) ? $this->em->getRepository(Organe::class)->find(Uuid::fromString($organeId)) : null;
            if ($organe && (string) $organe->getMachine()?->getId() !== (string) $machine->getId()) {
                throw new \DomainException('Cet organe appartient à une autre machine.');
            }
            if (!$organe) {
                $organe = (new Organe())->setMachine($machine);
                $this->em->persist($organe);
            }

            $parent = $this->choix(Organe::class, (string) $request->request->get('parent'));
            if ($parent && ((string) $parent->getMachine()?->getId() !== (string) $machine->getId() || (string) $parent->getId() === (string) $organe->getId())) {
                throw new \DomainException('L’organe parent est invalide.');
            }

            $article = $this->choix(Equipement::class, (string) $request->request->get('article'));
            if (!$article) {
                throw new \DomainException('Sélectionnez l’article PDR qui constitue cet organe.');
            }
            $base = strtoupper($article->getCode() ?: 'ORG');
            $code = $base;
            $suffixe = 2;
            while (($existant = $this->em->getRepository(Organe::class)->findOneBy(['machine' => $machine, 'code' => $code])) !== null
                && (!$organe->getId() || (string) $existant->getId() !== (string) $organe->getId())) {
                $code = $base . '-' . $suffixe++;
            }
            $organe
                ->setArticle($article)
                ->setCode($code)
                ->setNom($article->getNom())
                ->setParent($parent)
                ->setCriticite($this->texte($request, 'criticite', 20) ?: 'NORMALE')
                ->setQuantite($this->entier($request->request->get('quantite'), 1, 9999) ?? 1)
                ->setReferenceConstructeur($this->texte($request, 'reference_constructeur', 120) ?: ($article->getNumeroSerie() ?: null))
                ->setDescription($this->texte($request, 'description', 2000) ?: null)
                ->setActif($request->request->get('actif') !== '0');
            $this->em->flush();

            return $this->repondre($request, true, 'Organe enregistré.', [], 'parc_machines_detail', $retour);
        } catch (\Throwable $e) {
            return $this->repondre($request, false, $e instanceof \DomainException ? $e->getMessage() : 'Enregistrement impossible : ' . $e->getMessage(), [], 'parc_machines_detail', $retour);
        }
    }

    #[Route('/{id}/organes/{organe}/supprimer', name: 'organe_supprimer', methods: ['POST'])]
    public function organeSupprimer(string $id, string $organe, Request $request): Response
    {
        $this->securiser(true);
        $this->acces->exiger('supprimer');
        $machine = $this->machine($id);
        $this->csrf($request, 'parc_machine_' . $id);
        $retour = ['id' => $id, '_fragment' => 'organes'];
        $entite = Uuid::isValid($organe) ? $this->em->getRepository(Organe::class)->find(Uuid::fromString($organe)) : null;

        if (!$entite || (string) $entite->getMachine()?->getId() !== (string) $machine->getId()) {
            return $this->repondre($request, false, 'Organe introuvable pour cette machine.', [], 'parc_machines_detail', $retour);
        }
        if ($entite->getEnfants()->count() > 0) {
            return $this->repondre($request, false, 'Supprimez d’abord les sous-organes de « ' . $entite->getNom() . ' ».', [], 'parc_machines_detail', $retour);
        }

        foreach ($entite->getPieces()->toArray() as $piece) {
            $this->em->remove($piece);
        }
        $this->em->remove($entite);
        $this->em->flush();

        return $this->repondre($request, true, 'Organe supprimé.', [], 'parc_machines_detail', $retour);
    }

    #[Route('/{id}/pieces', name: 'piece_ajouter', methods: ['POST'])]
    public function pieceAjouter(string $id, Request $request): Response
    {
        $this->securiser(true);
        $this->acces->exigerModifierParc();
        $machine = $this->machine($id);
        $this->csrf($request, 'parc_machine_' . $id);
        $retour = ['id' => $id, '_fragment' => 'organes'];

        try {
            $organe = $this->choix(Organe::class, (string) $request->request->get('organe'));
            $article = $this->choix(Equipement::class, (string) $request->request->get('article'));
            if (!$organe || (string) $organe->getMachine()?->getId() !== (string) $machine->getId() || !$article) {
                throw new \DomainException('Organe ou article PDR invalide.');
            }
            $piece = $this->em->getRepository(OrganePiece::class)->findOneBy(['organe' => $organe, 'article' => $article]);
            if (!$piece) {
                $piece = (new OrganePiece())->setOrgane($organe)->setArticle($article);
                $this->em->persist($piece);
            }
            $piece->setQuantite($this->entier($request->request->get('quantite'), 1, 9999) ?? 1)
                ->setRepere($this->texte($request, 'repere', 120) ?: null);
            $this->em->flush();

            return $this->repondre($request, true, 'Pièce de rechange rattachée à l’organe.', [], 'parc_machines_detail', $retour);
        } catch (\Throwable $e) {
            return $this->repondre($request, false, $e instanceof \DomainException ? $e->getMessage() : 'Rattachement impossible : ' . $e->getMessage(), [], 'parc_machines_detail', $retour);
        }
    }

    #[Route('/{id}/pieces/{piece}/supprimer', name: 'piece_supprimer', methods: ['POST'])]
    public function pieceSupprimer(string $id, string $piece, Request $request): Response
    {
        $this->securiser(true);
        $this->acces->exiger('supprimer');
        $machine = $this->machine($id);
        $this->csrf($request, 'parc_machine_' . $id);
        $retour = ['id' => $id, '_fragment' => 'organes'];
        $entite = Uuid::isValid($piece) ? $this->em->getRepository(OrganePiece::class)->find(Uuid::fromString($piece)) : null;

        if (!$entite || (string) $entite->getOrgane()?->getMachine()?->getId() !== (string) $machine->getId()) {
            return $this->repondre($request, false, 'Liaison PDR introuvable.', [], 'parc_machines_detail', $retour);
        }

        $this->em->remove($entite);
        $this->em->flush();

        return $this->repondre($request, true, 'Liaison PDR supprimée.', [], 'parc_machines_detail', $retour);
    }

    #[Route('/{id}/documents', name: 'document_ajouter', methods: ['POST'])]
    public function documentAjouter(string $id, Request $request): Response
    {
        $this->securiser(true);
        $this->acces->exigerModifierParc();
        $machine = $this->machine($id);
        $this->csrf($request, 'parc_machine_' . $id);
        $retour = ['id' => $id, '_fragment' => 'documents'];
        $cheminNouveau = null;

        try {
            $file = $request->files->get('document');
            if (!$file || !$file->isValid()) {
                throw new \DomainException('Fichier absent ou envoi refusé par le serveur.');
            }
            if ($file->getSize() > 20 * 1024 * 1024) {
                throw new \DomainException('Le document est limité à 20 Mo.');
            }
            $taille = (int) $file->getSize();
            $mime = (string) $file->getClientMimeType();
            $nomOriginal = (string) $file->getClientOriginalName();
            $ext = strtolower((string) $file->getClientOriginalExtension());
            $autorisees = ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'doc', 'docx', 'xls', 'xlsx'];
            if (!in_array($ext, $autorisees, true)) {
                throw new \DomainException('Format non autorisé. Formats acceptés : PDF, images, Word, Excel.');
            }
            $typeDocument = $this->choix(TypeDocumentTechnique::class, (string) $request->request->get('type_document'));
            if (!$typeDocument) {
                throw new \DomainException('Sélectionnez le type de document.');
            }
            $dossier = $this->getParameter('kernel.project_dir') . '/public/uploads/machines/docs';
            if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
                throw new \DomainException('Le dossier de stockage des documents est inaccessible.');
            }
            $nomFichier = 'doc_' . Uuid::v7()->toRfc4122() . '.' . $ext;
            $cheminNouveau = $dossier . '/' . $nomFichier;
            $file->move($dossier, $nomFichier);

            $nom = $this->texte($request, 'nom', 180) ?: $nomOriginal;
            $document = (new MachineDocument())
                ->setMachine($machine)
                ->setNom($nom)
                ->setTypeDocument($typeDocument)
                ->setType($typeDocument->getCode() ?: 'AUTRE')
                ->setFichier('uploads/machines/docs/' . $nomFichier)
                ->setMime($mime)
                ->setTaille($taille)
                ->setCreatedBy($this->getUser()?->getUserIdentifier());
            $this->em->persist($document);
            $this->em->flush();

            return $this->repondre($request, true, 'Document ajouté à la fiche machine.', [], 'parc_machines_detail', $retour);
        } catch (\Throwable $e) {
            if ($cheminNouveau && is_file($cheminNouveau)) {
                @unlink($cheminNouveau);
            }

            return $this->repondre($request, false, $e instanceof \DomainException ? $e->getMessage() : 'Ajout du document impossible : ' . $e->getMessage(), [], 'parc_machines_detail', $retour);
        }
    }

    #[Route('/{id}/documents/{document}/telecharger', name: 'document_telecharger', methods: ['GET'])]
    public function documentTelecharger(string $id, string $document): BinaryFileResponse
    {
        $this->securiser();
        $this->acces->exiger('consulter');
        $machine = $this->machine($id);
        $entite = Uuid::isValid($document) ? $this->em->getRepository(MachineDocument::class)->find(Uuid::fromString($document)) : null;
        if (!$entite || (string) $entite->getMachine()?->getId() !== (string) $machine->getId()) {
            throw $this->createNotFoundException('Document introuvable.');
        }
        $racine = realpath($this->getParameter('kernel.project_dir') . '/public/uploads/machines/docs');
        $chemin = realpath($this->getParameter('kernel.project_dir') . '/public/' . $entite->getFichier());
        if (!$racine || !$chemin || !str_starts_with($chemin, $racine . DIRECTORY_SEPARATOR) || !is_file($chemin)) {
            throw $this->createNotFoundException('Fichier introuvable sur le serveur.');
        }
        $response = new BinaryFileResponse($chemin);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $entite->getNom() . '.' . pathinfo($chemin, PATHINFO_EXTENSION));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        return $response;
    }

    #[Route('/{id}/documents/{document}/supprimer', name: 'document_supprimer', methods: ['POST'])]
    public function documentSupprimer(string $id, string $document, Request $request): Response
    {
        $this->securiser(true);
        $this->acces->exiger('supprimer');
        $machine = $this->machine($id);
        $this->csrf($request, 'parc_machine_' . $id);
        $retour = ['id' => $id, '_fragment' => 'documents'];
        $entite = Uuid::isValid($document) ? $this->em->getRepository(MachineDocument::class)->find(Uuid::fromString($document)) : null;

        if (!$entite || (string) $entite->getMachine()?->getId() !== (string) $machine->getId()) {
            return $this->repondre($request, false, 'Document introuvable.', [], 'parc_machines_detail', $retour);
        }

        $chemin = $this->getParameter('kernel.project_dir') . '/public/' . $entite->getFichier();
        $this->em->remove($entite);
        $this->em->flush();
        if (is_file($chemin)) { @unlink($chemin); }

        return $this->repondre($request, true, 'Document supprimé.', [], 'parc_machines_detail', $retour);
    }

    #[Route('/{id}/typologies', name: 'typologie_enregistrer', methods: ['POST'])]
    public function typologieEnregistrer(string $id, Request $request): Response
    {
        $this->securiser(true);
        $this->acces->exigerModifierParc();
        $machine = $this->machine($id);
        $this->csrf($request, 'parc_machine_' . $id);
        $retour = ['id' => $id, '_fragment' => 'typologies'];

        try {
            $typologie = $this->choix(TypologieMaintenance::class, (string) $request->request->get('typologie'));
            if (!$typologie) {
                throw new \DomainException('Sélectionnez une typologie de maintenance.');
            }
            $liaison = $this->em->getRepository(MachineTypologie::class)->findOneBy(['machine' => $machine, 'typologie' => $typologie]);
            if (!$liaison) {
                $liaison = (new MachineTypologie())->setMachine($machine)->setTypologie($typologie);
                $this->em->persist($liaison);
            }
            $liaison
                ->setPeriodiciteJours($this->entier($request->request->get('periodicite_jours'), 1, 3650))
                ->setDureeHeures($request->request->get('duree_heures') !== '' ? (float) $request->request->get('duree_heures') : null)
                ->setCommentaire($this->texte($request, 'commentaire', 2000) ?: null)
                ->setActive($request->request->get('active') !== '0');
            $this->em->flush();

            return $this->repondre($request, true, 'Typologie de maintenance enregistrée.', [], 'parc_machines_detail', $retour);
        } catch (\Throwable $e) {
            return $this->repondre($request, false, $e instanceof \DomainException ? $e->getMessage() : 'Enregistrement impossible : ' . $e->getMessage(), [], 'parc_machines_detail', $retour);
        }
    }

    #[Route('/{id}/typologies/{liaison}/supprimer', name: 'typologie_supprimer', methods: ['POST'])]
    public function typologieSupprimer(string $id, string $liaison, Request $request): Response
    {
        $this->securiser(true);
        $this->acces->exiger('supprimer');
        $machine = $this->machine($id);
        $this->csrf($request, 'parc_machine_' . $id);
        $retour = ['id' => $id, '_fragment' => 'typologies'];
        $entite = Uuid::isValid($liaison) ? $this->em->getRepository(MachineTypologie::class)->find(Uuid::fromString($liaison)) : null;

        if (!$entite || (string) $entite->getMachine()?->getId() !== (string) $machine->getId()) {
            return $this->repondre($request, false, 'Typologie introuvable pour cette machine.', [], 'parc_machines_detail', $retour);
        }

        $this->em->remove($entite);
        $this->em->flush();

        return $this->repondre($request, true, 'Typologie retirée de la machine.', [], 'parc_machines_detail', $retour);
    }

    #[Route('/{id}/deplacer-site', name: 'deplacer_site', methods: ['POST'])]
    public function deplacerSite(string $id, Request $request): Response
    {
        $this->securiser(true);
        $this->acces->exigerModifierParc();
        $machine = $this->machine($id);
        $this->csrf($request, 'parc_machine_' . $id);
        $retour = ['id' => $id];

        try {
            $site = $this->choix(Site::class, (string) $request->request->get('site'));
            if (!$site) {
                throw new \DomainException('Sélectionnez le site de destination.');
            }
            $atelier = $this->choix(Atelier::class, (string) $request->request->get('atelier'));
            if ($atelier && (string) $atelier->getSite()?->getId() !== (string) $site->getId()) {
                throw new \DomainException('L’atelier sélectionné n’appartient pas au site de destination.');
            }

            $ancienSite = $machine->getSite()?->getNom() ?? 'Aucun site';
            $machine->setSite($site)->setAtelier($atelier);
            $this->em->flush();

            $message = $ancienSite === $site->getNom()
                ? 'Affectation du matériel mise à jour.'
                : 'Matériel déplacé de « ' . $ancienSite . ' » vers « ' . $site->getNom() . ' ».';

            return $this->repondre($request, true, $message, ['site' => $site->getNom()], 'parc_machines_detail', $retour);
        } catch (\Throwable $e) {
            return $this->repondre($request, false, $e instanceof \DomainException ? $e->getMessage() : 'Déplacement impossible : ' . $e->getMessage(), [], 'parc_machines_detail', $retour);
        }
    }

    #[Route('/{id}/supprimer', name: 'supprimer', methods: ['POST'])]
    public function supprimer(string $id, Request $request): Response
    {
        $this->securiser(true);
        if (!$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Seul un administrateur peut supprimer une machine.');
        }
        $this->acces->exiger('supprimer');
        $machine = $this->machine($id);
        $this->csrf($request, 'parc_machine_supprimer_' . $id);

        $nbInterventions = $machine->getFicheInterventions()->count();
        $nbMouvements = $machine->getMouvementEquipements()->count();
        if ($nbInterventions > 0 || $nbMouvements > 0) {
            return $this->repondre(
                $request,
                false,
                sprintf(
                    'Suppression impossible : cette machine possède %d intervention(s) et %d mouvement(s) de stock. Désactivez-la pour conserver l’historique.',
                    $nbInterventions,
                    $nbMouvements
                ),
                [],
                'parc_machines_detail',
                ['id' => $id]
            );
        }

        $machineId = $machine->getId()->toRfc4122();
        $fichiers = [];
        foreach ($machine->getDocuments() as $document) {
            $fichiers[] = $this->getParameter('kernel.project_dir') . '/public/' . $document->getFichier();
        }
        if ($machine->getPhoto()) {
            $fichiers[] = $this->getParameter('kernel.project_dir') . '/public/' . $machine->getPhoto();
        }

        $connexion = $this->em->getConnection();
        $connexion->beginTransaction();

        try {
            $connexion->executeStatement(
                'DELETE FROM maintenance.machine_organe_piece WHERE organe_id IN (SELECT id FROM maintenance.machine_organe WHERE machine_id = ?)',
                [$machineId]
            );
            $connexion->executeStatement('DELETE FROM maintenance.machine_document WHERE machine_id = ?', [$machineId]);
            $connexion->executeStatement('DELETE FROM maintenance.machine_typologie WHERE machine_id = ?', [$machineId]);
            $connexion->executeStatement('DELETE FROM maintenance.machine_organe WHERE machine_id = ?', [$machineId]);

            $this->em->remove($machine);
            $this->em->flush();
            $connexion->commit();
        } catch (\Throwable $e) {
            if ($connexion->isTransactionActive()) {
                $connexion->rollBack();
            }

            return $this->repondre(
                $request,
                false,
                'Suppression impossible : cette machine est encore référencée par d’autres données (GMAO, informatique, stock). Désactivez-la plutôt.',
                [],
                'parc_machines_detail',
                ['id' => $id]
            );
        }

        foreach (array_unique($fichiers) as $fichier) {
            if (is_file($fichier)) { @unlink($fichier); }
        }

        return $this->repondre(
            $request,
            true,
            'Machine supprimée définitivement.',
            ['redirect' => $this->generateUrl('parc_machines_index')],
            'parc_machines_index'
        );
    }

    #[Route('/{id}/etiquette', name: 'etiquette', methods: ['GET'])]
    public function etiquette(string $id): Response
    {
        $this->securiser();
        $this->acces->exiger('imprimer');
        $machine = $this->machine($id);
        $url = $this->generateUrl('parc_machines_detail', ['id' => $machine->getId()], UrlGeneratorInterface::ABSOLUTE_URL);
        return $this->render('maintenance/parc/etiquette.html.twig', [
            'machine' => $machine,
            'qrImage' => $this->qr->dataUri($url, 480),
            'url' => $url,
        ]);
    }

    #[Route('/export.csv', name: 'export', methods: ['GET'])]
    public function export(): StreamedResponse
    {
        $this->securiser();
        $this->acces->exiger('exporter');
        $machines = $this->em->getRepository(Equipement::class)->createQueryBuilder('e')
            ->leftJoin('e.site', 's')->addSelect('s')
            ->leftJoin('e.atelier', 'a')->addSelect('a')
            ->leftJoin('e.criticite', 'c')->addSelect('c')
            ->where('e.site IS NOT NULL OR e.atelier IS NOT NULL')
            ->orderBy('s.nom', 'ASC')->addOrderBy('a.nom', 'ASC')->addOrderBy('e.nom', 'ASC')
            ->getQuery()->getResult();

        $response = new StreamedResponse(function () use ($machines): void {
            $sortie = fopen('php://output', 'wb');
            fwrite($sortie, "\xEF\xBB\xBF");
            fputcsv($sortie, ['Code', 'Machine', 'Site', 'Atelier', 'Catégorie', 'Marque', 'Modèle', 'N° série', 'Constructeur', 'Année', 'Criticité', 'État', 'Organes', 'Documents', 'Typologies'], ';');
            foreach ($machines as $machine) {
                fputcsv($sortie, [
                    $machine->getCode(),
                    $machine->getNom(),
                    $machine->getSite()?->getNom(),
                    $machine->getAtelier()?->getNom(),
                    $machine->getCodeEquipementType()?->getNomEquipement(),
                    $machine->getMarque()?->getNom(),
                    $machine->getModele(),
                    $machine->getNumeroSerie(),
                    $machine->getConstructeur(),
                    $machine->getAnneeMiseService(),
                    $machine->getCriticite()?->getLibelle(),
                    $machine->getEtat()?->getLibelle(),
                    $machine->getOrganes()->count(),
                    $machine->getDocuments()->count(),
                    $machine->getTypologies()->count(),
                ], ';');
            }
            fclose($sortie);
        });
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, 'parc-machines-' . date('Ymd') . '.csv'));
        return $response;
    }

    #[Route('/sites', name: 'sites', methods: ['GET', 'POST'])]
    public function sites(Request $request): Response
    {
        $this->securiser($request->isMethod('POST'));
        if ($request->isMethod('POST')) {
            $this->acces->exigerModifierParc();
        } else {
            $this->acces->exiger('consulter');
        }

        if ($request->isMethod('POST')) {
            $this->csrf($request, 'parc_sites');
            try {
                $type = (string) $request->request->get('type');
                if ($type === 'site') {
                    $id = (string) $request->request->get('id', '');
                    $site = $id !== '' && Uuid::isValid($id) ? $this->em->getRepository(Site::class)->find(Uuid::fromString($id)) : null;
                    if (!$site) { $site = new Site(); $this->em->persist($site); }
                    $site->setCode($this->texte($request, 'code', 30, true))
                        ->setNom($this->texte($request, 'nom', 120, true))
                        ->setAdresse($this->texte($request, 'adresse', 255) ?: null)
                        ->setActif($request->request->get('actif') !== '0');
                    $this->em->flush();
                    $this->addFlash('success', 'Site enregistré.');
                } elseif ($type === 'atelier') {
                    $id = (string) $request->request->get('id', '');
                    $atelier = $id !== '' && Uuid::isValid($id) ? $this->em->getRepository(Atelier::class)->find(Uuid::fromString($id)) : null;
                    if (!$atelier) { $atelier = new Atelier(); $this->em->persist($atelier); }
                    $site = $this->choix(Site::class, (string) $request->request->get('site'));
                    if (!$site) { throw new \DomainException('Sélectionnez le site de l’atelier.'); }
                    $atelier->setSite($site)
                        ->setCode($this->texte($request, 'code', 30, true))
                        ->setNom($this->texte($request, 'nom', 120, true))
                        ->setResponsable($this->texte($request, 'responsable', 120) ?: null)
                        ->setDescription($this->texte($request, 'description', 2000) ?: null)
                        ->setActif($request->request->get('actif') !== '0');
                    $this->em->flush();
                    $this->addFlash('success', 'Atelier enregistré.');
                }
            } catch (\Throwable $e) {
                $this->addFlash('danger', $e instanceof \DomainException ? $e->getMessage() : 'Enregistrement impossible : ' . $e->getMessage());
            }
            return $this->redirectToRoute('parc_machines_sites');
        }

        $editionSite = null;
        $editionAtelier = null;
        $editSite = (string) $request->query->get('edit_site', '');
        $editAtelier = (string) $request->query->get('edit_atelier', '');
        if ($editSite !== '' && Uuid::isValid($editSite)) {
            $editionSite = $this->em->getRepository(Site::class)->find(Uuid::fromString($editSite));
        }
        if ($editAtelier !== '' && Uuid::isValid($editAtelier)) {
            $editionAtelier = $this->em->getRepository(Atelier::class)->find(Uuid::fromString($editAtelier));
        }

        return $this->render('maintenance/parc/sites.html.twig', [
            'sites' => $this->em->getRepository(Site::class)->findBy([], ['nom' => 'ASC']),
            'ateliers' => $this->em->getRepository(Atelier::class)->findBy([], ['nom' => 'ASC']),
            'editionSite' => $editionSite,
            'editionAtelier' => $editionAtelier,
            'droits' => $this->droitsParc(),
        ]);
    }

    #[Route('/sites/site/{id}/supprimer', name: 'site_supprimer', methods: ['POST'])]
    public function siteSupprimer(string $id, Request $request): Response
    {
        $this->securiser(true);
        $this->acces->exiger('supprimer');
        $this->csrf($request, 'parc_sites');
        $site = Uuid::isValid($id) ? $this->em->getRepository(Site::class)->find(Uuid::fromString($id)) : null;
        if ($site) {
            if ($site->getAteliers()->count() > 0 || $this->em->getRepository(Equipement::class)->count(['site' => $site]) > 0) {
                $this->addFlash('danger', 'Ce site contient des ateliers ou des machines. Déplacez-les avant suppression.');
            } else {
                $this->em->remove($site);
                $this->em->flush();
                $this->addFlash('success', 'Site supprimé.');
            }
        }
        return $this->redirectToRoute('parc_machines_sites');
    }

    #[Route('/sites/atelier/{id}/supprimer', name: 'atelier_supprimer', methods: ['POST'])]
    public function atelierSupprimer(string $id, Request $request): Response
    {
        $this->securiser(true);
        $this->acces->exiger('supprimer');
        $this->csrf($request, 'parc_sites');
        $atelier = Uuid::isValid($id) ? $this->em->getRepository(Atelier::class)->find(Uuid::fromString($id)) : null;
        if ($atelier) {
            if ($this->em->getRepository(Equipement::class)->count(['atelier' => $atelier]) > 0) {
                $this->addFlash('danger', 'Cet atelier contient des machines. Affectez-les ailleurs avant suppression.');
            } else {
                $this->em->remove($atelier);
                $this->em->flush();
                $this->addFlash('success', 'Atelier supprimé.');
            }
        }
        return $this->redirectToRoute('parc_machines_sites');
    }
}
