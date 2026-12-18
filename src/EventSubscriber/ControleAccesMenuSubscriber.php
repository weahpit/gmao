<?php

namespace App\EventSubscriber;

use App\Service\Administration\AccesMenu;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Applique les droits du groupe avant l'exécution de chaque page rattachée
 * à un menu. Les routes non rattachées restent libres pour ne pas casser
 * les modules historiques.
 */
final class ControleAccesMenuSubscriber implements EventSubscriberInterface
{
    private const ROUTES_LIBRES = [
        'app_login', 'app_logout', 'app_pref_theme', 'app_langue_changer',
        'app_api_get_theme', 'app_api_get_langue', 'app_profile',
    ];

    public function __construct(
        private readonly AccesMenu $acces,
        private readonly Security $security,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::CONTROLLER => ['onController', 20]];
    }

    public function onController(ControllerEvent $event): void
    {
        if (!$event->isMainRequest() || !$this->security->getUser()) {
            return;
        }

        $request = $event->getRequest();
        $route = (string) $request->attributes->get('_route', '');
        if ($route === '' || in_array($route, self::ROUTES_LIBRES, true)) {
            return;
        }

        // Les pages de gestion des droits restent réservées au rôle administrateur
        // par leur contrôleur ; on ne les soumet pas à la matrice elle-même.
        if (str_starts_with($route, 'admin_permissions') || str_starts_with($route, 'admin_menus')) {
            return;
        }

        $droit = match (strtoupper($request->getMethod())) {
            'DELETE' => 'supprimer',
            'POST', 'PUT', 'PATCH' => 'ecrire',
            default => 'consulter',
        };

        $this->acces->exiger($droit, $route);
    }
}
