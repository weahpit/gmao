<?php

namespace App\EventSubscriber;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Ferme toute session authentifiée qui n'a pas franchi la double
 * authentification, notamment celles ouvertes par un ancien cookie
 * « se souvenir de moi » avant l'activation de l'option.
 */
final class TwoFactorSessionSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly RouterInterface $router,
    ) {
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $route = (string) $request->attributes->get('_route');
        if (in_array($route, ['app_login', 'app_logout'], true)) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User || !$user->isTwoFactorEnabled()) {
            return;
        }

        if (!$request->hasSession()) {
            return;
        }

        $session = $request->getSession();
        if ($session->get('citrac_2fa_session') === (string) $user->getId()) {
            return;
        }

        // Session ouverte sans la seconde étape : on la révoque.
        $this->tokenStorage->setToken(null);
        $session->invalidate();
        $session->getFlashBag()->add('danger', 'Votre session a été fermée : la double authentification est requise. Reconnectez-vous.');

        $event->setResponse(new RedirectResponse($this->router->generate('app_login')));
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => 'onKernelRequest',
        ];
    }
}
