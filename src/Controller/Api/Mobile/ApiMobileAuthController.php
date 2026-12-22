<?php

namespace App\Controller\Api\Mobile;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\LoginThrottler;
use App\Service\Security\CaptchaService;
use App\Service\Security\TwoFactorAuthenticationService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Authentification de l'application mobile CITRAC.
 *
 * Le parcours est volontairement distinct de `api/login` :
 *  - une question anti-robot est générée et consommée côté serveur ;
 *  - le mot de passe est vérifié par le hasher Symfony ;
 *  - si le compte est protégé par la double authentification, un code à
 *    6 chiffres est envoyé par e-mail, puis vérifié avant l'ouverture de la
 *    session authentifiée.
 */
#[Route('/api/mobile/auth', name: 'api_mobile_auth_')]
final class ApiMobileAuthController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly CaptchaService $captcha,
        private readonly TwoFactorAuthenticationService $twoFactor,
        private readonly LoginThrottler $throttler,
        private readonly Security $security,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/captcha', name: 'captcha', methods: ['GET'])]
    public function captcha(Request $request): JsonResponse
    {
        $challenge = $this->captcha->generate($request);

        return $this->json([
            'ok' => true,
            'question' => $challenge['question'],
            'expires_at' => $challenge['expires_at'],
        ]);
    }

    #[Route('/login', name: 'login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $data = $this->donnees($request);
        $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
        $motDePasse = (string) ($data['password'] ?? '');

        // CaptchaService lit les champs dans $request->request. On y recopie
        // le corps JSON pour conserver exactement la même vérification que le web.
        $request->request->add([
            'captcha_answer' => (string) ($data['captcha_answer'] ?? ''),
            'site_web' => (string) ($data['site_web'] ?? ''),
        ]);

        if (!$this->captcha->validate($request)) {
            return $this->json([
                'ok' => false,
                'code' => 'captcha_invalide',
                'message' => 'La vérification anti-robot a échoué. Répondez à la nouvelle question affichée.',
            ], 422);
        }

        if ($email === '' || $motDePasse === '') {
            return $this->json([
                'ok' => false,
                'code' => 'champs_manquants',
                'message' => 'Saisissez votre email et votre mot de passe.',
            ], 422);
        }

        $ip = $request->getClientIp();
        $cle = $this->throttler->buildKey($email, $ip);
        $verrou = $this->throttler->getLockState($cle);
        if ($verrou['locked']) {
            $minutes = max(1, (int) ceil($verrou['seconds'] / 60));

            return $this->json([
                'ok' => false,
                'code' => 'compte_verrouille',
                'message' => sprintf('Trop de tentatives. Réessayez dans %d minute%s.', $minutes, $minutes > 1 ? 's' : ''),
            ], 429);
        }

        $utilisateur = $this->trouverUtilisateur($email);
        if (!$utilisateur || !$this->motDePasseValide($utilisateur, $motDePasse)) {
            $this->throttler->registerFailure($cle, $email, $ip);

            return $this->json([
                'ok' => false,
                'code' => 'identifiants_invalides',
                'message' => 'Email ou mot de passe incorrect.',
            ], 401);
        }

        if ($utilisateur->isBloque() === true || $utilisateur->isActive() === false) {
            return $this->json([
                'ok' => false,
                'code' => 'compte_indisponible',
                'message' => 'Ce compte est bloqué ou inactif. Contactez un administrateur.',
            ], 403);
        }

        $this->throttler->reset($cle);

        if ($utilisateur->isTwoFactorEnabled()) {
            try {
                $this->twoFactor->begin($request, $utilisateur);
            } catch (\Throwable $e) {
                $this->logger->error('Mobile 2FA : envoi du code impossible.', [
                    'user_id' => (string) $utilisateur->getId(),
                    'erreur' => $e->getMessage(),
                ]);

                return $this->json([
                    'ok' => false,
                    'code' => 'envoi_code_impossible',
                    'message' => $e instanceof \DomainException
                        ? $e->getMessage()
                        : 'Le code de vérification n’a pas pu être envoyé. Vérifiez la configuration e-mail du serveur.',
                ], 503);
            }

            return $this->json([
                'ok' => false,
                'code' => 'two_factor_required',
                'two_factor_required' => true,
                'email_masque' => $this->twoFactor->maskedEmail($request),
                'message' => 'Un code à 6 chiffres a été envoyé par e-mail.',
            ], 202);
        }

        $this->ouvrirSession($request, $utilisateur);

        return $this->json([
            'ok' => true,
            'code' => 'success',
            'message' => 'Connexion réussie.',
            'user' => $this->profil($utilisateur),
        ]);
    }

    #[Route('/2fa/verifier', name: 'two_factor_verify', methods: ['POST'])]
    public function verifierCode(Request $request): JsonResponse
    {
        $data = $this->donnees($request);
        $code = preg_replace('/\D+/', '', (string) ($data['code'] ?? ''));

        if (!is_string($code) || strlen($code) !== 6) {
            return $this->json([
                'ok' => false,
                'code' => 'code_invalide',
                'message' => 'Saisissez le code à 6 chiffres reçu par e-mail.',
            ], 422);
        }

        try {
            $utilisateur = $this->twoFactor->verify($request, $code);
        } catch (\DomainException $e) {
            return $this->json([
                'ok' => false,
                'code' => 'two_factor_refuse',
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            $this->logger->error('Mobile 2FA : vérification impossible.', ['erreur' => $e->getMessage()]);

            return $this->json([
                'ok' => false,
                'code' => 'two_factor_erreur',
                'message' => 'La vérification a échoué. Réessayez.',
            ], 500);
        }

        $this->ouvrirSession($request, $utilisateur);

        return $this->json([
            'ok' => true,
            'code' => 'success',
            'message' => 'Connexion confirmée.',
            'user' => $this->profil($utilisateur),
        ]);
    }

    #[Route('/2fa/renvoyer', name: 'two_factor_resend', methods: ['POST'])]
    public function renvoyerCode(Request $request): JsonResponse
    {
        if (!$this->twoFactor->hasPending($request)) {
            return $this->json([
                'ok' => false,
                'code' => 'session_2fa_expiree',
                'message' => 'Votre session de vérification a expiré. Reconnectez-vous.',
            ], 422);
        }

        try {
            $this->twoFactor->resend($request);
        } catch (\DomainException $e) {
            return $this->json([
                'ok' => false,
                'code' => 'renvoi_refuse',
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            $this->logger->error('Mobile 2FA : renvoi du code impossible.', ['erreur' => $e->getMessage()]);

            return $this->json([
                'ok' => false,
                'code' => 'renvoi_impossible',
                'message' => 'Le nouveau code n’a pas pu être envoyé. Réessayez dans quelques instants.',
            ], 503);
        }

        return $this->json([
            'ok' => true,
            'message' => 'Un nouveau code à 6 chiffres a été envoyé par e-mail.',
        ]);
    }

    #[Route('/session', name: 'session', methods: ['GET'])]
    public function session(): JsonResponse
    {
        $utilisateur = $this->getUser();
        if (!$utilisateur instanceof User) {
            return $this->json([
                'ok' => false,
                'code' => 'non_authentifie',
                'message' => 'Session expirée. Reconnectez-vous.',
            ], 401);
        }

        return $this->json([
            'ok' => true,
            'user' => $this->profil($utilisateur),
        ]);
    }

    private function trouverUtilisateur(string $email): ?User
    {
        $utilisateur = $this->users->findOneBy(['email' => $email]);
        if ($utilisateur instanceof User) {
            return $utilisateur;
        }

        return $this->users->createQueryBuilder('u')
            ->where('LOWER(u.email) = :email')
            ->setParameter('email', $email)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    private function motDePasseValide(User $utilisateur, string $motDePasse): bool
    {
        $hash = $utilisateur->getPassword();
        if (!is_string($hash) || $hash === '') {
            return false;
        }

        try {
            return $this->hasher->isPasswordValid($utilisateur, $motDePasse);
        } catch (\Throwable $e) {
            $this->logger->error('Mobile : vérification du mot de passe impossible.', ['erreur' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Ouvre la session Symfony avec l'authentificateur du pare-feu web.
     * La méthode reprend exactement la logique déjà utilisée par la page
     * de validation 2FA du site.
     */
    private function ouvrirSession(Request $request, User $utilisateur): void
    {
        $request->getSession()->migrate(true);

        // Security::login() appelle onAuthenticationSuccess() de
        // AppCustomAuthenticator. Sans ce marqueur, l'authentificateur croit
        // qu'une connexion 2FA vient de commencer : il vide le jeton, renvoie
        // un nouveau code et la session ouverte ici n'est jamais conservée.
        // La page web de validation 2FA pose exactement ces deux marqueurs.
        $request->getSession()->set('citrac_2fa_verified', (string) $utilisateur->getId());
        $request->getSession()->set('citrac_2fa_session', (string) $utilisateur->getId());

        $pareFeu = $this->security->getFirewallConfig($request);
        $authentificateur = null;

        foreach ($pareFeu?->getAuthenticators() ?? [] as $candidat) {
            if (str_contains($candidat, 'form_login') || str_contains($candidat, 'AppCustomAuthenticator')) {
                $authentificateur = $candidat;
                break;
            }
        }

        if ($authentificateur === null) {
            foreach ($pareFeu?->getAuthenticators() ?? [] as $candidat) {
                if (!str_contains($candidat, 'json_login') && !str_contains($candidat, 'remember_me')) {
                    $authentificateur = $candidat;
                    break;
                }
            }
        }

        try {
            if ($authentificateur !== null) {
                $this->security->login($utilisateur, $authentificateur, $pareFeu?->getName());
            } else {
                $this->security->login($utilisateur);
            }
        } catch (\Throwable $e) {
            $this->tokenStorage->setToken(null);
            $this->logger->error('Mobile : ouverture de session impossible.', [
                'user_id' => (string) $utilisateur->getId(),
                'authentificateur' => $authentificateur,
                'erreur' => $e->getMessage(),
            ]);
            throw $e;
        } finally {
            $request->getSession()->remove('citrac_2fa_verified');
            $request->getSession()->remove('citrac_2fa_session');
        }
    }

    /** @return array{id:string,email:string,nom:string,roles:list<string>} */
    private function profil(User $utilisateur): array
    {
        $nom = trim((string) $utilisateur->getNom() . ' ' . (string) $utilisateur->getPrenoms());

        return [
            'id' => (string) $utilisateur->getId(),
            'email' => (string) $utilisateur->getEmail(),
            'nom' => $nom !== '' ? $nom : (string) $utilisateur->getEmail(),
            'roles' => array_values($utilisateur->getRoles()),
        ];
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
