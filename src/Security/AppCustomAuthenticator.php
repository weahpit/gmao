<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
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
    ) {
    }

    public function authenticate(Request $request): Passport
    {
        $email = $request->getPayload()->getString('email');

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

        $request->getSession()->set(SecurityRequestAttributes::LAST_USERNAME, $email);

        return new Passport(
            new UserBadge($email),
            new PasswordCredentials($request->getPayload()->getString('password')),
            [
                new CsrfTokenBadge('authenticate', $request->getPayload()->getString('_csrf_token')),
                new RememberMeBadge(),
            ]
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        // Après reconnexion, reprendre seulement une destination Maintenance/Réclamations locale.
        // Les autres parcours gardent leur redirection historique vers le tableau de bord.
        $targetPath=$this->getTargetPath($request->getSession(),$firewallName);
        $destination=self::destinationModuleInterne($targetPath,$request->getSchemeAndHttpHost());
        if($destination!==null){
            $this->removeTargetPath($request->getSession(),$firewallName);
            return new RedirectResponse($destination);
        }
        return new RedirectResponse($this->urlGenerator->generate('tdb_role'));
    }

    private static function destinationModuleInterne(?string $target,string $origin): ?string
    {
        if(!$target || preg_match('/[\x00-\x20\x7f\\\\]/',$target))return null;
        if(str_starts_with($target,$origin.'/'))$target=substr($target,strlen($origin));
        if(!preg_match('~^/(?:maintenance|logistique/reclamations|admin/reunions)(?:/|\?|$)|^/(?:administration/comptes-portail-clients|direction/statistiques-rh)(?:\?|$)~D',$target))return null;
        $path=parse_url($target,PHP_URL_PATH);
        if(!is_string($path)||str_contains($path,'%')||str_contains($path,'//'))return null;
        foreach(explode('/',$path) as $part)if($part==='.'||$part==='..')return null;
        return $target;
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate(self::LOGIN_ROUTE);
    }
}
