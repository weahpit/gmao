<?php

namespace App\Service\Administration;

use App\Entity\Groupe;
use App\Entity\Menu;
use App\Entity\Permission;
use App\Entity\User;
use App\Repository\PermissionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Contrôle d'accès aux menus et aux pages.
 *
 * Un menu peut désigner une route exacte (ex. gmao_dossiers) ou un préfixe
 * de routes (ex. parc_machines pour parc_machines_index, parc_machines_detail…).
 * Le préfixe le plus long gagne, ce qui permet de protéger finement une page
 * tout en gardant un droit global sur un module.
 */
final class AccesMenu
{
    public const DROITS = [
        'consulter' => 'Consulter',
        'ecrire' => 'Écrire',
        'supprimer' => 'Supprimer',
        'imprimer' => 'Imprimer',
        'exporter' => 'Exporter',
    ];

    /** @var array<string, Menu|null> */
    private array $menusParRoute = [];

    /** @var array<string, bool> */
    private array $cacheDroits = [];

    private ?array $menusTries = null;

    public function __construct(
        private readonly Security $security,
        private readonly EntityManagerInterface $em,
        private readonly PermissionRepository $permissions,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function utilisateur(): ?User
    {
        $user = $this->security->getUser();
        return $user instanceof User ? $user : null;
    }

    public function groupe(): ?Groupe
    {
        return $this->utilisateur()?->getCodeGroupe();
    }

    public function estAdministrateur(): bool
    {
        return $this->security->isGranted('ROLE_ADMIN');
    }

    public function routeCourante(): ?string
    {
        return $this->requestStack->getCurrentRequest()?->attributes->get('_route');
    }

    public function menuCourant(?string $route = null): ?Menu
    {
        $route ??= $this->routeCourante();
        if (!$route) {
            return null;
        }
        if (array_key_exists($route, $this->menusParRoute)) {
            return $this->menusParRoute[$route];
        }

        $menu = $this->em->getRepository(Menu::class)->findOneBy([
            'classname_menu' => $route,
            'actif' => true,
        ]);

        if (!$menu) {
            $meilleur = null;
            $longueur = -1;
            foreach ($this->menusTries() as $candidat) {
                $code = trim((string) $candidat->getClassnameMenu());
                if ($code === '' || !$candidat->isActif()) {
                    continue;
                }
                $correspond = $route === $code
                    || str_starts_with($route, $code . '_')
                    || str_starts_with($route, $code . '.');
                if ($correspond && strlen($code) > $longueur) {
                    $meilleur = $candidat;
                    $longueur = strlen($code);
                }
            }
            $menu = $meilleur;
        }

        return $this->menusParRoute[$route] = $menu;
    }

    /** @return Menu[] */
    private function menusTries(): array
    {
        if ($this->menusTries === null) {
            $this->menusTries = $this->em->getRepository(Menu::class)->findBy(['actif' => true]);
        }
        return $this->menusTries;
    }

    public function permission(?Menu $menu = null, ?Groupe $groupe = null): ?Permission
    {
        $menu ??= $this->menuCourant();
        $groupe ??= $this->groupe();
        if (!$menu || !$groupe) {
            return null;
        }

        return $this->permissions->findOneBy([
            'code_menu' => $menu,
            'code_groupe' => $groupe,
        ]);
    }

    public function peut(string $droit, ?string $route = null): bool
    {
        $droit = strtolower($droit);
        $route ??= $this->routeCourante();
        $cle = $droit . '|' . ($route ?? '');
        if (array_key_exists($cle, $this->cacheDroits)) {
            return $this->cacheDroits[$cle];
        }

        if ($this->estAdministrateur()) {
            return $this->cacheDroits[$cle] = true;
        }
        if (!$this->utilisateur()) {
            return $this->cacheDroits[$cle] = false;
        }

        $menu = $this->menuCourant($route);
        // Une page qui n'est pas encore rattachée à un menu reste accessible :
        // cela évite de bloquer les anciens modules lors du déploiement.
        if (!$menu) {
            return $this->cacheDroits[$cle] = true;
        }

        $permission = $this->permission($menu);
        if (!$permission) {
            return $this->cacheDroits[$cle] = false;
        }

        return $this->cacheDroits[$cle] = $permission->peut($droit);
    }

    public function exiger(string $droit, ?string $route = null): void
    {
        if ($this->peut($droit, $route)) {
            return;
        }

        $libelle = self::DROITS[strtolower($droit)] ?? 'Accéder';
        throw new AccessDeniedException(sprintf(
            'Droit « %s » non accordé à votre groupe sur cette page. Contactez un administrateur.',
            $libelle
        ));
    }

    public function menuAutorise(Menu $menu): bool
    {
        if ($this->estAdministrateur()) {
            return true;
        }
        $permission = $this->permission($menu);
        return $permission !== null && $permission->peutConsulter();
    }

    /**
     * @param iterable<Menu> $menus
     * @return Menu[]
     */
    public function filtrerMenus(iterable $menus): array
    {
        $resultat = [];
        foreach ($menus as $menu) {
            if ($this->menuAutorise($menu)) {
                $resultat[] = $menu;
            }
        }
        return $resultat;
    }

    /**
     * @return array{consulter: bool, ecrire: bool, supprimer: bool, imprimer: bool, exporter: bool}
     */
    public function droitsCourants(?string $route = null): array
    {
        $droits = [];
        foreach (array_keys(self::DROITS) as $droit) {
            $droits[$droit] = $this->peut($droit, $route);
        }
        return $droits;
    }
}
