<?php

namespace App\Service\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;

/**
 * Vérification anti-robot simple et autonome (sans clé externe).
 *
 * Une question arithmétique est affichée sur la page de connexion ; la
 * réponse est stockée en session sous forme de HMAC et n'est utilisable
 * qu'une seule fois. Un champ piège (honeypot) complète le dispositif.
 */
final class CaptchaService
{
    private const SESSION_KEY = 'citrac_captcha_challenge';
    private const LIFETIME = 600;

    public function __construct(
        #[Autowire('%kernel.secret%')]
        private readonly string $secret,
    ) {
    }

    /**
     * Prépare une nouvelle question pour la page de connexion.
     *
     * @return array{question:string, expires_at:int}
     */
    public function generate(Request $request): array
    {
        $gauche = random_int(2, 9);
        $droite = random_int(2, 9);

        if (random_int(0, 1) === 0) {
            $question = sprintf('Combien font %d + %d ?', $gauche, $droite);
            $reponse = $gauche + $droite;
        } else {
            // On évite les résultats négatifs pour rester simple à saisir.
            if ($gauche < $droite) {
                [$gauche, $droite] = [$droite, $gauche];
            }
            $question = sprintf('Combien font %d - %d ?', $gauche, $droite);
            $reponse = $gauche - $droite;
        }

        $expiresAt = time() + self::LIFETIME;
        $request->getSession()->set(self::SESSION_KEY, [
            'hash' => $this->hash((string) $reponse),
            'expires_at' => $expiresAt,
        ]);

        return [
            'question' => $question,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Vérifie la réponse et consomme la question, qu'elle soit juste ou non.
     */
    public function validate(Request $request): bool
    {
        $session = $request->getSession();
        $challenge = $session->get(self::SESSION_KEY);
        $session->remove(self::SESSION_KEY);

        if (!is_array($challenge) || !isset($challenge['hash'], $challenge['expires_at'])) {
            return false;
        }

        if ((int) $challenge['expires_at'] < time()) {
            return false;
        }

        // Champ invisible pour les humains : s'il est rempli, c'est un robot.
        if (trim((string) $request->request->get('site_web', '')) !== '') {
            return false;
        }

        $reponse = trim((string) $request->request->get('captcha_answer', ''));
        if ($reponse === '' || !ctype_digit($reponse)) {
            return false;
        }

        return hash_equals((string) $challenge['hash'], $this->hash($reponse));
    }

    private function hash(string $valeur): string
    {
        return hash_hmac('sha256', $valeur, $this->secret);
    }
}
