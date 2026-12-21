<?php

namespace App\Service\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\Notifications\IdentiteExpediteurV96;
use App\Service\Reclamation\NotificationsMessages;
use App\Service\Reclamation\TransportLwsV87;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Uid\Uuid;

/**
 * Gère le défi de connexion à double facteur :
 *  - génération d'un code à 6 chiffres ;
 *  - envoi du code par e-mail ;
 *  - stockage en session uniquement du HMAC du code, jamais du code en clair ;
 *  - expiration, limitation des tentatives et renvoi espacé.
 */
final class TwoFactorAuthenticationService
{
    private const SESSION_KEY = 'citrac_2fa_pending';
    private const CODE_LIFETIME = 600;
    private const RESEND_DELAY = 60;
    private const MAX_ATTEMPTS = 5;

    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly TransportLwsV87 $lwsTransport,
        private readonly UserRepository $users,
        private readonly LoggerInterface $logger,
        #[Autowire('%kernel.secret%')]
        private readonly string $secret,
        #[Autowire('%mail_from%')]
        private readonly string $mailFrom = 'admin@ndiasoft.com',
    ) {
    }

    /**
     * Démarre un défi pour un utilisateur qui vient de saisir un mot de passe valide.
     */
    public function begin(Request $request, User $user, ?string $redirect = null): void
    {
        $email = trim((string) $user->getEmail());
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \DomainException('Aucune adresse e-mail valide n’est associée à ce compte. Contactez un administrateur.');
        }

        $code = $this->genererCode();
        $this->envoyerCode($user, $code);

        $request->getSession()->set(self::SESSION_KEY, [
            'user_id' => (string) $user->getId(),
            'email' => $email,
            'code_hash' => $this->hash($code),
            'expires_at' => time() + self::CODE_LIFETIME,
            'sent_at' => time(),
            'attempts' => 0,
            'redirect' => $this->safeRedirect($redirect),
        ]);
    }

    /**
     * Renvoie un nouveau code, avec un délai minimum entre deux envois.
     */
    public function resend(Request $request): void
    {
        $pending = $this->pending($request);
        if ($pending === null) {
            throw new \DomainException('Votre session de vérification a expiré. Reconnectez-vous.');
        }

        $prochainEnvoi = (int) ($pending['sent_at'] ?? 0) + self::RESEND_DELAY;
        if (time() < $prochainEnvoi) {
            $secondes = max(1, $prochainEnvoi - time());
            throw new \DomainException(sprintf('Veuillez patienter encore %d seconde%s avant de demander un nouveau code.', $secondes, $secondes > 1 ? 's' : ''));
        }

        $user = $this->utilisateur($pending);
        $code = $this->genererCode();
        $this->envoyerCode($user, $code);

        $pending['code_hash'] = $this->hash($code);
        $pending['expires_at'] = time() + self::CODE_LIFETIME;
        $pending['sent_at'] = time();
        $pending['attempts'] = 0;
        $request->getSession()->set(self::SESSION_KEY, $pending);
    }

    /**
     * Vérifie le code saisi et retourne l'utilisateur associé au défi.
     */
    public function verify(Request $request, string $code): User
    {
        $pending = $this->pending($request);
        if ($pending === null) {
            throw new \DomainException('Votre session de vérification a expiré. Reconnectez-vous.');
        }

        if ((int) ($pending['expires_at'] ?? 0) < time()) {
            $this->clear($request);
            throw new \DomainException('Le code a expiré. Reconnectez-vous pour en recevoir un nouveau.');
        }

        $tentatives = (int) ($pending['attempts'] ?? 0);
        if ($tentatives >= self::MAX_ATTEMPTS) {
            $this->clear($request);
            throw new \DomainException('Trop de codes incorrects. Reconnectez-vous pour recommencer.');
        }

        $code = preg_replace('/\D+/', '', $code);
        if (!is_string($code) || strlen($code) !== 6 || !hash_equals((string) ($pending['code_hash'] ?? ''), $this->hash($code))) {
            ++$tentatives;
            $pending['attempts'] = $tentatives;

            if ($tentatives >= self::MAX_ATTEMPTS) {
                $this->clear($request);
                throw new \DomainException('Trop de codes incorrects. Reconnectez-vous pour recommencer.');
            }

            $request->getSession()->set(self::SESSION_KEY, $pending);
            throw new \DomainException(sprintf('Code incorrect. Il vous reste %d tentative%s.', self::MAX_ATTEMPTS - $tentatives, self::MAX_ATTEMPTS - $tentatives > 1 ? 's' : ''));
        }

        try {
            $user = $this->utilisateur($pending);
        } catch (\Throwable $e) {
            $this->clear($request);
            throw $e;
        }

        $this->clear($request);

        return $user;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function pending(Request $request): ?array
    {
        $pending = $request->getSession()->get(self::SESSION_KEY);

        return is_array($pending) && isset($pending['user_id'], $pending['code_hash']) ? $pending : null;
    }

    public function hasPending(Request $request): bool
    {
        return $this->pending($request) !== null;
    }

    public function clear(Request $request): void
    {
        $request->getSession()->remove(self::SESSION_KEY);
    }

    public function maskedEmail(Request $request): string
    {
        $pending = $this->pending($request);
        $email = is_array($pending) ? (string) ($pending['email'] ?? '') : '';
        if ($email === '' || !str_contains($email, '@')) {
            return 'votre adresse e-mail';
        }

        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, 1);
        $masque = str_repeat('*', max(2, mb_strlen($local) - 1));

        return $visible . $masque . '@' . $domain;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function redirectAfterVerification(Request $request): ?string
    {
        $pending = $this->pending($request);
        if ($pending === null) {
            return null;
        }

        return $this->safeRedirect(isset($pending['redirect']) ? (string) $pending['redirect'] : null);
    }

    private function utilisateur(array $pending): User
    {
        $id = (string) ($pending['user_id'] ?? '');
        if (!Uuid::isValid($id)) {
            throw new \DomainException('Session de vérification invalide. Reconnectez-vous.');
        }

        /** @var User|null $user */
        $user = $this->users->find(Uuid::fromString($id));
        if (!$user || $user->isBloque() === true || $user->isActive() === false) {
            $this->logger->warning('Connexion 2FA refusée : compte absent, bloqué ou inactif.', ['user_id' => $id]);
            throw new \DomainException('Ce compte n’est plus autorisé à se connecter. Contactez un administrateur.');
        }

        return $user;
    }

    private function envoyerCode(User $user, string $code): void
    {
        $email = trim((string) $user->getEmail());
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \DomainException('Aucune adresse e-mail valide n’est associée à ce compte.');
        }

        $prenom = trim((string) $user->getPrenoms());
        $corps = "Bonjour" . ($prenom !== '' ? ' ' . $prenom : '') . ",\n\n"
            . "Votre code de connexion CITRAC est : " . $code . "\n\n"
            . "Ce code est valable pendant 10 minutes. Il ne peut être utilisé qu'une seule fois.\n"
            . "Si vous n'êtes pas à l'origine de cette connexion, ignorez ce message et changez votre mot de passe.\n\n"
            . "CITRAC — GMAO";

        // La production LWS dispose d'un transport SMTP dédié (mail.ndiasoft.com:465).
        // On l'utilise lorsqu'il est configuré : le transport Symfony par défaut
        // peut être resté sur « null://null », ce qui n'envoie aucun message.
        $transportLwsConfigure = NotificationsMessages::environnement('CITRAC_LWS_SMTP_PASSWORD') !== '';
        $expediteur = $transportLwsConfigure ? $this->lwsTransport->expediteur() : $this->mailFrom;

        try {
            $message = (new Email())
                ->from(IdentiteExpediteurV96::adresse($expediteur))
                ->to($email)
                ->subject('CITRAC — Votre code de connexion')
                ->text($corps);

            if ($transportLwsConfigure) {
                $this->lwsTransport->creer()->send($message);
                $this->logger->info('Code de double authentification remis au SMTP LWS.', [
                    'user_id' => (string) $user->getId(),
                    'destinataire' => $email,
                ]);
            } else {
                $this->mailer->send($message);
                $this->logger->info('Code de double authentification remis au mailer Symfony.', [
                    'user_id' => (string) $user->getId(),
                    'destinataire' => $email,
                ]);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Échec de l’envoi du code de double authentification.', [
                'user_id' => (string) $user->getId(),
                'destinataire' => $email,
                'transport' => $transportLwsConfigure ? 'lws' : 'symfony',
                'erreur' => $e->getMessage(),
            ]);
            throw new \RuntimeException('Le code de vérification n’a pas pu être envoyé. Vérifiez la configuration e-mail du serveur ou contactez un administrateur.', 0, $e);
        }
    }

    private function genererCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, $this->secret);
    }

    private function safeRedirect(?string $redirect): ?string
    {
        if ($redirect === null || $redirect === '') {
            return null;
        }

        // Uniquement un chemin interne : jamais d'URL absolue ou de schéma.
        if (!str_starts_with($redirect, '/') || str_starts_with($redirect, '//') || preg_match('/[\x00-\x20\x7f\\\\]/', $redirect)) {
            return null;
        }

        return $redirect;
    }
}
