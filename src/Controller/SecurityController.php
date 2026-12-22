<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\Mobile\ApkManager;
use App\Service\Security\CaptchaService;
use App\Service\Security\TwoFactorAuthenticationService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    public function __construct(
        private readonly CaptchaService $captcha,
        private readonly TwoFactorAuthenticationService $twoFactor,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly LoggerInterface $logger,
        private readonly ApkManager $apk,
    ) {
    }

    #[Route(path: '/Authentification', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils, Request $request): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('tdb_role');
        }

        // get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();
        // last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        $challenge = $this->captcha->generate($request);

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
            'captcha_question' => $challenge['question'],
            'derniere_apk' => $this->apk->dernierePubliee(),
        ]);
    }

    #[Route(path: '/Authentification/code', name: 'app_two_factor', methods: ['GET'])]
    public function twoFactorForm(Request $request): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('tdb_role');
        }

        $pending = $this->twoFactor->pending($request);
        if ($pending === null) {
            $this->addFlash('danger', 'Votre session de vérification a expiré. Reconnectez-vous.');

            return $this->redirectToRoute('app_login');
        }

        $expiresAt = (int) ($pending['expires_at'] ?? time());
        $minutes = max(1, (int) ceil(($expiresAt - time()) / 60));

        return $this->render('security/two_factor.html.twig', [
            'email_masked' => $this->twoFactor->maskedEmail($request),
            'expires_minutes' => $minutes,
        ]);
    }

    #[Route(path: '/Authentification/code', name: 'app_two_factor_verify', methods: ['POST'])]
    public function twoFactorVerify(Request $request, Security $security): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('tdb_role');
        }

        if (!$this->isCsrfTokenValid('two_factor_verify', (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Session expirée, veuillez recommencer la connexion.');

            return $this->redirectToRoute('app_login');
        }

        if ($this->twoFactor->pending($request) === null) {
            $this->addFlash('danger', 'Votre session de vérification a expiré. Reconnectez-vous.');

            return $this->redirectToRoute('app_login');
        }

        $redirect = $this->twoFactor->redirectAfterVerification($request);

        try {
            $user = $this->twoFactor->verify($request, (string) $request->request->get('code', ''));
        } catch (\Throwable $e) {
            $this->addFlash('danger', $e instanceof \DomainException
                ? $e->getMessage()
                : 'La vérification du code a échoué. Réessayez.');

            return $this->twoFactor->hasPending($request)
                ? $this->redirectToRoute('app_two_factor')
                : $this->redirectToRoute('app_login');
        }

        // Nouvel identifiant de session avant d'ouvrir la session authentifiée.
        $request->getSession()->migrate(true);
        $request->getSession()->set('citrac_2fa_verified', (string) $user->getId());
        $request->getSession()->set('citrac_2fa_session', (string) $user->getId());

        try {
            // Le pare-feu possède plusieurs authentificateurs (formulaire + API JSON).
            // Security::login() exige donc que l'on désigne explicitement celui du
            // formulaire, sinon Symfony lève « No authenticator was found ».
            $firewall = $security->getFirewallConfig($request);
            $authenticator = null;
            foreach ($firewall?->getAuthenticators() ?? [] as $candidat) {
                if (str_contains($candidat, 'form_login') || str_contains($candidat, 'AppCustomAuthenticator')) {
                    $authenticator = $candidat;
                    break;
                }
            }
            if ($authenticator === null) {
                foreach ($firewall?->getAuthenticators() ?? [] as $candidat) {
                    if (!str_contains($candidat, 'json_login') && !str_contains($candidat, 'remember_me')) {
                        $authenticator = $candidat;
                        break;
                    }
                }
            }

            $security->login($user, $authenticator, $firewall?->getName());
        } catch (\Throwable $e) {
            $this->logger->error('Finalisation de la connexion 2FA impossible.', [
                'user_id' => (string) $user->getId(),
                'authenticator' => $authenticator ?? null,
                'firewall' => $firewall?->getName(),
                'erreur' => $e->getMessage(),
            ]);
            $this->tokenStorage->setToken(null);
            $this->addFlash('danger', 'La connexion n’a pas pu être finalisée. Reconnectez-vous.');

            return $this->redirectToRoute('app_login');
        } finally {
            $request->getSession()->remove('citrac_2fa_verified');
        }

        $this->addFlash('success', 'Connexion confirmée.');

        return $this->redirect($redirect ?: $this->generateUrl('tdb_role'));
    }

    #[Route(path: '/Authentification/code/renvoyer', name: 'app_two_factor_resend', methods: ['POST'])]
    public function twoFactorResend(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('two_factor_resend', (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Session expirée, veuillez recommencer la connexion.');

            return $this->redirectToRoute('app_login');
        }

        if ($this->twoFactor->pending($request) === null) {
            $this->addFlash('danger', 'Votre session de vérification a expiré. Reconnectez-vous.');

            return $this->redirectToRoute('app_login');
        }

        try {
            $this->twoFactor->resend($request);
            $this->addFlash('success', 'Un nouveau code de connexion vous a été envoyé par e-mail.');
        } catch (\Throwable $e) {
            $this->addFlash('danger', $e instanceof \DomainException
                ? $e->getMessage()
                : 'Le nouveau code n’a pas pu être envoyé. Réessayez dans quelques instants.');
        }

        return $this->redirectToRoute('app_two_factor');
    }

    #[Route(path: '/Authentification/code/annuler', name: 'app_two_factor_cancel', methods: ['POST'])]
    public function twoFactorCancel(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('two_factor_cancel', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('app_login');
        }

        $this->twoFactor->clear($request);
        $this->addFlash('info', 'Vérification annulée. Vous pouvez vous connecter avec un autre compte.');

        return $this->redirectToRoute('app_login');
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    #[Route('/api/login', name: 'api_login', methods: ['POST'])]
    public function apiLogin(#[CurrentUser] ?User $user): JsonResponse
    {
        // json_login authentifie AVANT le contrôleur ; en cas d'échec il renvoie
        // automatiquement un 401 JSON. Ici on n'arrive que si succès.
        if (!$user) {
            return $this->json(['code' => 'error', 'msg' => 'Identifiants invalides'], 401);
        }

        // Un compte protégé par 2FA ne peut pas obtenir une session API avec
        // le seul mot de passe : le parcours mobile doit repasser par le web.
        if ($user->isTwoFactorEnabled()) {
            $this->tokenStorage->setToken(null);

            return $this->json([
                'code' => 'two_factor_required',
                'msg' => 'Ce compte est protégé par la double authentification. Connectez-vous depuis l’interface web.',
            ], 403);
        }

        return $this->json([
            'code' => 'success',
            'msg'  => 'Connexion réussie',
            'data' => ['id' => (string) $user->getId(), 'email' => $user->getEmail()],
        ]);
    }
}
