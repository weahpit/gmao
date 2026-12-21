<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\Security\CaptchaService;
use App\Service\Security\TwoFactorAuthenticationService;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\SecurityRequestAttributes;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class AppCustomAuthenticator extends AbstractLoginFormAuthenticator
{
    use TargetPathTrait;

    public const LOGIN_ROUTE = 'app_login';

    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private LoginThrottler $throttler,
        private CaptchaService $captcha,
        private TwoFactorAuthenticationService $twoFactor,
        private TokenStorageInterface $tokenStorage,
        private UserRepository $users,
    ) {
    }

    public function authenticate(Request $request): Passport
    {
        $email = trim($request->getPayload()->getString('email'));

        // Verrouillage : si trop de tentatives ont echoue pour cet identifiant
        // et cette adresse IP, on bloque la page de connexion jusqu'a la fin du
        // delai (5 min / 15 min / 1 h selon le nombre d'echecs).
        $key = $this->throttler->buildKey($email, $request->getClientIp());
        $lock = $this->throttler->getLockState($key);
        if ($lock['locked']) {
            $minutes = (int) ceil($lock['seconds'] / 60);
            throw new AccountLockedException(
                sprintf(
                    'Trop de tentatives de connexion. Page verrouillee, reessayez dans %d minute%s.',
                    $minutes,
                    $minutes > 1 ? 's' : ''
                )
            );
        }

        // Vérification anti-robot : la question est à usage unique.
        if (!$this->captcha->validate($request)) {
            throw new CustomUserMessageAuthenticationException(
                'La vérification anti-robot a échoué. Répondez à la nouvelle question affichée.'
            );
        }

        $request->getSession()->set(SecurityRequestAttributes::LAST_USERNAME, $email);

        $badges = [
            new CsrfTokenBadge('authenticate', $request->getPayload()->getString('_csrf_token')),
        ];

        // Ne jamais poser de cookie « se souvenir de moi » pour un compte 2FA :
        // ce cookie permettrait de contourner la seconde étape. En cas d'incident
        // de lecture, on reste prudent et on n'accorde pas le remember-me.
        $rememberMeAutorise = false;
        try {
            $candidat = $this->users->findOneBy(['email' => $email])
                ?: $this->users->findOneBy(['email' => mb_strtolower($email)]);
            $rememberMeAutorise = !$candidat instanceof User || !$candidat->isTwoFactorEnabled();
        } catch (\Throwable) {
            $rememberMeAutorise = false;
        }

        if ($rememberMeAutorise) {
            $badges[] = new RememberMeBadge();
        }

        return new Passport(
            new UserBadge($email),
            new PasswordCredentials($request->getPayload()->getString('password')),
            $badges
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $user = $token->getUser();

        if ($user instanceof User && $user->isTwoFactorEnabled()) {
            $dejaVerifie = $request->getSession()->get('citrac_2fa_verified') === (string) $user->getId();

            if (!$dejaVerifie) {
                $targetPath = $this->getTargetPath($request->getSession(), $firewallName);
                $destination = self::destinationModuleInterne($targetPath, $request->getSchemeAndHttpHost());

                // Le mot de passe est valide, mais la session ne doit pas être
                // authentifiée tant que le code e-mail n'a pas été vérifié.
                $this->tokenStorage->setToken(null);
                $request->getSession()->migrate(true);

                try {
                    $this->twoFactor->begin($request, $user, $destination);
                } catch (\Throwable $e) {
                    $this->tokenStorage->setToken(null);
                    $request->getSession()->getFlashBag()->add(
                        'danger',
                        $e instanceof \DomainException
                            ? $e->getMessage()
                            : 'Le code de vérification n’a pas pu être envoyé. Réessayez dans quelques instants.'
                    );

                    return new RedirectResponse($this->urlGenerator->generate(self::LOGIN_ROUTE));
                }

                return new RedirectResponse($this->urlGenerator->generate('app_two_factor'));
            }

            $request->getSession()->remove('citrac_2fa_verified');
        }

        // Après reconnexion, reprendre seulement une destination Maintenance/Réclamations locale.
        // Les autres parcours gardent leur redirection historique vers le tableau de bord.
        $targetPath = $this->getTargetPath($request->getSession(), $firewallName);
        $destination = self::destinationModuleInterne($targetPath, $request->getSchemeAndHttpHost());
        if ($destination !== null) {
            $this->removeTargetPath($request->getSession(), $firewallName);

            return new RedirectResponse($destination);
        }

        return new RedirectResponse($this->urlGenerator->generate('tdb_role'));
    }

    private static function destinationModuleInterne(?string $target, string $origin): ?string
    {
        if (!$target || preg_match('/[\x00-\x20\x7f\\\\]/', $target)) {
            return null;
        }
        if (str_starts_with($target, $origin . '/')) {
            $target = substr($target, strlen($origin));
        }
        if (!preg_match('~^/(?:maintenance|logistique/reclamations|admin/reunions)(?:/|\?|$)|^/(?:administration/comptes-portail-clients|direction/statistiques-rh)(?:\?|$)~D', $target)) {
            return null;
        }
        $path = parse_url($target, PHP_URL_PATH);
        if (!is_string($path) || str_contains($path, '%') || str_contains($path, '//')) {
            return null;
        }
        foreach (explode('/', $path) as $part) {
            if ($part === '.' || $part === '..') {
                return null;
            }
        }

        return $target;
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate(self::LOGIN_ROUTE);
    }
}
