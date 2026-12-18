<?php

namespace App\Controller\Admin;

use App\Entity\Groupe;
use App\Entity\Menu;
use App\Entity\Permission;
use App\Repository\PermissionRepository;
use App\Service\Administration\AccesMenu;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Uid\Uuid;

#[Route('/administration/acces', name: 'admin_permissions_')]
final class AccesController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PermissionRepository $permissions,
        private readonly RouterInterface $router,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $groupes = $this->em->getRepository(Groupe::class)->findBy([], ['nom_groupe' => 'ASC']);
        $groupe = $this->groupeDemande($request, $groupes);
        $menus = $this->em->getRepository(Menu::class)->findBy([], ['ordre' => 'ASC', 'nom_menu' => 'ASC']);

        $permissions = [];
        $stats = ['menus' => 0, 'droits' => 0, 'ecriture' => 0, 'suppression' => 0];
        if ($groupe) {
            foreach ($this->permissions->findBy(['code_groupe' => $groupe]) as $permission) {
                $menu = $permission->getCodeMenu();
                if (!$menu) {
                    continue;
                }
                $permissions[(string) $menu->getId()] = $permission;
            }
            foreach ($permissions as $permission) {
                foreach ($permission->getDroits() as $actif) {
                    if ($actif) {
                        ++$stats['droits'];
                    }
                }
                if ($permission->peutConsulter()) { ++$stats['menus']; }
                if ($permission->peutEcrire()) { ++$stats['ecriture']; }
                if ($permission->peutSupprimer()) { ++$stats['suppression']; }
            }
        }

        return $this->render('admin/acces/index.html.twig', [
            'groupes' => $groupes,
            'groupe' => $groupe,
            'arbre' => $this->arbreMenus($menus),
            'permissions' => $permissions,
            'stats' => $stats,
            'droits' => AccesMenu::DROITS,
            'nbMenus' => count($menus),
        ]);
    }

    #[Route('/enregistrer', name: 'enregistrer', methods: ['POST'])]
    public function enregistrer(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $groupe = $this->em->getRepository(Groupe::class)->find((string) $request->request->get('groupe'));
        if (!$groupe || !$this->isCsrfTokenValid('acces_' . $groupe->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Groupe introuvable ou session expirée. Rechargez la page puis recommencez.');
            return $this->redirectToRoute('admin_permissions_index');
        }

        $saisie = $request->request->all('perm');
        $menus = $this->em->getRepository(Menu::class)->findAll();
        $existantes = [];
        foreach ($this->permissions->findBy(['code_groupe' => $groupe]) as $permission) {
            if ($permission->getCodeMenu()) {
                $existantes[(string) $permission->getCodeMenu()->getId()] = $permission;
            }
        }

        $utilisateur = $this->getUser()?->getUserIdentifier() ?? 'system';
        $connection = $this->em->getConnection();
        $connection->beginTransaction();
        try {
            foreach ($menus as $menu) {
                $id = (string) $menu->getId();
                $choix = is_array($saisie[$id] ?? null) ? $saisie[$id] : [];
                $droits = [];
                foreach (array_keys(AccesMenu::DROITS) as $droit) {
                    $droits[$droit] = !empty($choix[$droit]);
                }
                // Tout droit opérationnel suppose au minimum la consultation du menu.
                if ($droits['ecrire'] || $droits['supprimer'] || $droits['imprimer'] || $droits['exporter']) {
                    $droits['consulter'] = true;
                }

                $permission = $existantes[$id] ?? null;
                if (!array_filter($droits)) {
                    if ($permission) {
                        $this->em->remove($permission);
                    }
                    continue;
                }

                if (!$permission) {
                    $permission = (new Permission())
                        ->setCodeGroupe($groupe)
                        ->setCodeMenu($menu)
                        ->setCreatedAt(new \DateTimeImmutable())
                        ->setCreatedBy($utilisateur);
                    $this->em->persist($permission);
                }

                $permission
                    ->setPeutConsulter($droits['consulter'])
                    ->setPeutEcrire($droits['ecrire'])
                    ->setPeutSupprimer($droits['supprimer'])
                    ->setPeutImprimer($droits['imprimer'])
                    ->setPeutExporter($droits['exporter']);
            }

            $this->em->flush();
            $connection->commit();
            $this->addFlash('success', 'Droits du groupe « ' . $groupe->getNomGroupe() . ' » enregistrés.');
        } catch (\Throwable $e) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            $this->addFlash('danger', 'Enregistrement impossible, aucune modification partielle conservée. ' . $e->getMessage());
        }

        return $this->redirectToRoute('admin_permissions_index', ['groupe' => $groupe->getId()]);
    }

    #[Route('/groupe', name: 'groupe', methods: ['POST'])]
    public function creerGroupe(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        if (!$this->isCsrfTokenValid('acces_groupe', (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Session expirée. Rechargez la page.');
            return $this->redirectToRoute('admin_permissions_index');
        }

        $nom = strtoupper(trim((string) $request->request->get('nom_groupe')));
        if ($nom === '' || mb_strlen($nom) > 100) {
            $this->addFlash('danger', 'Le nom du groupe est obligatoire (100 caractères maximum).');
            return $this->redirectToRoute('admin_permissions_index');
        }
        if ($this->em->getRepository(Groupe::class)->findOneBy(['nom_groupe' => $nom])) {
            $this->addFlash('danger', 'Ce groupe existe déjà.');
            return $this->redirectToRoute('admin_permissions_index');
        }

        $groupe = (new Groupe())
            ->setNomGroupe($nom)
            ->setCraetedAt(new \DateTimeImmutable())
            ->setCreatedBy($this->getUser()?->getUserIdentifier() ?? 'system');
        $this->em->persist($groupe);
        $this->em->flush();

        $this->addFlash('success', 'Groupe créé. Attribuez maintenant ses droits.');
        return $this->redirectToRoute('admin_permissions_index', ['groupe' => $groupe->getId()]);
    }

    #[Route('/menus', name: 'menus', methods: ['GET'])]
    public function menus(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $menus = $this->em->getRepository(Menu::class)->findBy([], ['ordre' => 'ASC', 'nom_menu' => 'ASC']);
        $edition = null;
        $id = (string) $request->query->get('edit', '');
        if ($id !== '' && Uuid::isValid($id)) {
            $edition = $this->em->getRepository(Menu::class)->find(Uuid::fromString($id));
        }

        $compte = [];
        foreach ($this->permissions->findAll() as $permission) {
            if ($permission->getCodeMenu()) {
                $cle = (string) $permission->getCodeMenu()->getId();
                $compte[$cle] = ($compte[$cle] ?? 0) + 1;
            }
        }

        return $this->render('admin/acces/menus.html.twig', [
            'arbre' => $this->arbreMenus($menus),
            'menus' => $menus,
            'edition' => $edition,
            'compteDroits' => $compte,
        ]);
    }

    #[Route('/menus/enregistrer', name: 'menus_enregistrer', methods: ['POST'])]
    public function menuEnregistrer(Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        if (!$this->isCsrfTokenValid('acces_menu', (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Session expirée. Rechargez la page.');
            return $this->redirectToRoute('admin_permissions_menus');
        }

        $id = (string) $request->request->get('id', '');
        $nom = trim((string) $request->request->get('nom_menu'));
        $route = trim((string) $request->request->get('classname_menu'));
        $icone = trim((string) $request->request->get('icon_menu'));
        $description = trim((string) $request->request->get('description'));
        $ordre = max(0, (int) $request->request->get('ordre', 0));
        $actif = $request->request->get('actif') === '1';
        $parentId = (string) $request->request->get('parent_menu', '');

        if ($nom === '' || mb_strlen($nom) > 100 || $route === '' || mb_strlen($route) > 100) {
            $this->addFlash('danger', 'Le libellé et la route sont obligatoires (100 caractères maximum).');
            return $this->redirectToRoute('admin_permissions_menus', $id !== '' ? ['edit' => $id] : []);
        }
        if (!$this->routeOuPrefixeExiste($route)) {
            $this->addFlash('danger', 'La route « ' . $route . ' » n\'existe pas. Indiquez une route exacte ou un préfixe de routes.');
            return $this->redirectToRoute('admin_permissions_menus', $id !== '' ? ['edit' => $id] : []);
        }

        $menu = null;
        if ($id !== '' && Uuid::isValid($id)) {
            $menu = $this->em->getRepository(Menu::class)->find(Uuid::fromString($id));
        }
        if (!$menu) {
            $menu = new Menu();
        }

        $doublon = $this->em->getRepository(Menu::class)->findOneBy(['classname_menu' => $route]);
        if ($doublon && $doublon->getId() && (string) $doublon->getId() !== (string) $menu->getId()) {
            $this->addFlash('danger', 'Cette route est déjà rattachée au menu « ' . $doublon->getNomMenu() . ' ».');
            return $this->redirectToRoute('admin_permissions_menus', $menu->getId() ? ['edit' => $menu->getId()] : []);
        }

        $parent = null;
        if ($parentId !== '' && Uuid::isValid($parentId) && (string) $menu->getId() !== $parentId) {
            $parent = $this->em->getRepository(Menu::class)->find(Uuid::fromString($parentId));
        }

        $menu
            ->setNomMenu($nom)
            ->setClassnameMenu($route)
            ->setIconMenu($icone !== '' ? $icone : null)
            ->setDescription($description !== '' ? $description : null)
            ->setOrdre($ordre)
            ->setActif($actif)
            ->setParentM($parent)
            ->setParentMenu($parent ? null : 0);

        $this->em->persist($menu);
        $this->em->flush();

        $this->addFlash('success', 'Menu enregistré.');
        return $this->redirectToRoute('admin_permissions_menus');
    }

    #[Route('/menus/{id}/supprimer', name: 'menus_supprimer', methods: ['POST'])]
    public function menuSupprimer(string $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        if (!$this->isCsrfTokenValid('acces_menu_supprimer', (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Session expirée. Rechargez la page.');
            return $this->redirectToRoute('admin_permissions_menus');
        }
        $menu = Uuid::isValid($id) ? $this->em->getRepository(Menu::class)->find(Uuid::fromString($id)) : null;
        if (!$menu) {
            $this->addFlash('danger', 'Menu introuvable.');
            return $this->redirectToRoute('admin_permissions_menus');
        }
        if ($menu->getMenus()->count() > 0) {
            $this->addFlash('danger', 'Ce menu possède des sous-menus. Déplacez-les ou supprimez-les d\'abord.');
            return $this->redirectToRoute('admin_permissions_menus');
        }
        foreach ($this->permissions->findBy(['code_menu' => $menu]) as $permission) {
            $this->em->remove($permission);
        }
        $this->em->remove($menu);
        $this->em->flush();
        $this->addFlash('success', 'Menu supprimé avec ses droits associés.');
        return $this->redirectToRoute('admin_permissions_menus');
    }

    /**
     * @param Groupe[] $groupes
     */
    private function groupeDemande(Request $request, array $groupes): ?Groupe
    {
        $id = (string) $request->query->get('groupe', '');
        if ($id !== '' && Uuid::isValid($id)) {
            $groupe = $this->em->getRepository(Groupe::class)->find(Uuid::fromString($id));
            if ($groupe) { return $groupe; }
        }
        return $groupes[0] ?? null;
    }

    /**
     * Transforme la liste des menus en arbre aplati et lisible.
     *
     * @param Menu[] $menus
     * @return array<int, array{menu: Menu, niveau: int, chemin: string}>
     */
    private function arbreMenus(array $menus): array
    {
        $parParent = [];
        $ids = [];
        foreach ($menus as $menu) {
            $ids[(string) $menu->getId()] = true;
            $parent = $menu->getParentM();
            $cle = $parent ? (string) $parent->getId() : '0';
            $parParent[$cle][] = $menu;
        }
        foreach ($parParent as &$liste) {
            usort($liste, static function (Menu $a, Menu $b): int {
                return [$a->getOrdre(), $a->getNomMenu()] <=> [$b->getOrdre(), $b->getNomMenu()];
            });
        }
        unset($liste);

        $resultat = [];
        $vus = [];
        $parcourir = function (string $parentId, int $niveau, string $chemin) use (&$parcourir, &$resultat, &$vus, $parParent): void {
            if ($niveau > 8) { return; }
            foreach ($parParent[$parentId] ?? [] as $menu) {
                $id = (string) $menu->getId();
                if (isset($vus[$id])) { continue; }
                $vus[$id] = true;
                $libelleChemin = $chemin === '' ? $menu->getNomMenu() : $chemin . ' / ' . $menu->getNomMenu();
                $resultat[] = ['menu' => $menu, 'id' => $id, 'niveau' => $niveau, 'chemin' => $libelleChemin];
                $parcourir($id, $niveau + 1, $libelleChemin);
            }
        };
        $parcourir('0', 0, '');

        // Menus orphelins (parent absent de la base) : ne jamais les masquer.
        foreach ($menus as $menu) {
            $id = (string) $menu->getId();
            if (!isset($vus[$id])) {
                $resultat[] = ['menu' => $menu, 'id' => $id, 'niveau' => 0, 'chemin' => $menu->getNomMenu()];
            }
        }

        return $resultat;
    }

    private function routeOuPrefixeExiste(string $valeur): bool
    {
        $routes = $this->router->getRouteCollection();
        if ($routes->get($valeur)) {
            return true;
        }
        foreach ($routes as $nom => $route) {
            if (str_starts_with($nom, $valeur . '_') || str_starts_with($nom, $valeur . '.')) {
                return true;
            }
        }
        return false;
    }
}
