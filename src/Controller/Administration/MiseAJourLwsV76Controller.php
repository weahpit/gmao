<?php

declare(strict_types=1);

namespace App\Controller\Administration;

use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\MigratorConfiguration;
use Doctrine\Migrations\Version\Direction;
use Doctrine\Migrations\Version\Version;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Aucun SQL fourni par l'utilisateur, aucune commande système, aucune migration arbitraire. */
#[IsGranted('ROLE_ADMIN')]
final class MiseAJourLwsV76Controller extends AbstractController
{
    private string $versionAdresse = 'V76';

    private const VERSIONS = [
        'DoctrineMigrations\\Version20261202140000' => 'V69 — installation informatique',
        'DoctrineMigrations\\Version20261202170000' => 'V70 — journal des lots et réunions',
        'DoctrineMigrations\\Version20261203120000' => 'V72 — sites et refoulés',
        'DoctrineMigrations\\Version20261203180000' => 'V74 — campagnes',
        'DoctrineMigrations\\Version20261203220000' => 'V75 — correction du journal OT',
        'DoctrineMigrations\\Version20261203230000' => 'V76 — déchargements CCC et natures',
        'DoctrineMigrations\\Version20261204190000' => 'V79 — conformité UE des déchargements',
        'DoctrineMigrations\\Version20261204210000' => 'V80 — fichier Instructions des dossiers',
        'DoctrineMigrations\\Version20261205120000' => 'V81 — réclamations clients et portail CITRAC PROCESS',
        'DoctrineMigrations\\Version20261205140000' => 'V82 — plan CITRAC et localisation du parc informatique',
        'DoctrineMigrations\\Version20261206120000' => 'V83 — employés bénéficiaires et gestion des plans CITRAC',
        'DoctrineMigrations\\Version20261207120000' => 'V84 — photos du parc et lisibilité du portail client',
    ];

    public function __construct(
        #[Autowire(service: 'doctrine.migrations.dependency_factory')]
        private readonly DependencyFactory $migrations,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/administration/mise-a-jour-lws-v84', name: 'admin_mise_a_jour_lws_v84', methods: ['GET', 'POST'])]
    #[Route('/administration/mise-a-jour-lws-v83', name: 'admin_mise_a_jour_lws_v83', methods: ['GET', 'POST'])]
    #[Route('/administration/mise-a-jour-lws-v82', name: 'admin_mise_a_jour_lws_v82', methods: ['GET', 'POST'])]
    #[Route('/administration/mise-a-jour-lws-v81', name: 'admin_mise_a_jour_lws_v81', methods: ['GET', 'POST'])]
    #[Route('/administration/mise-a-jour-lws-v80', name: 'admin_mise_a_jour_lws_v80', methods: ['GET', 'POST'])]
    #[Route('/administration/mise-a-jour-lws-v79', name: 'admin_mise_a_jour_lws_v79', methods: ['GET', 'POST'])]
    #[Route('/administration/mise-a-jour-lws-v76', name: 'admin_mise_a_jour_lws_v76', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $this->versionAdresse = match ($request->attributes->get('_route')) { 'admin_mise_a_jour_lws_v84'=>'V84', 'admin_mise_a_jour_lws_v83'=>'V83', 'admin_mise_a_jour_lws_v82'=>'V82', 'admin_mise_a_jour_lws_v81'=>'V81', 'admin_mise_a_jour_lws_v80'=>'V80','admin_mise_a_jour_lws_v79'=>'V79',default=>'V76' };
        $confirmationAttendue = 'MIGRER '.$this->versionAdresse;
        $connection = $this->migrations->getConnection();
        if (!($connection->getDatabasePlatform() instanceof PostgreSQLPlatform)) {
            return $this->page([], 'Cette mise à jour nécessite PostgreSQL. Ne pas la lancer sur MySQL ou MariaDB.', false, 409);
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('migration_lws_v76', $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException('Confirmation expirée. Recharger la page.');
            }
            if ($request->request->getString('sauvegarde') !== 'oui'
                || $request->request->getString('confirmation') !== $confirmationAttendue) {
                return $this->page([], 'Confirmer la sauvegarde et saisir exactement '.$confirmationAttendue.'.', false, 422);
            }

            $locked = false;
            $finished = false;
            try {
                // Un deuxième clic/session ne doit pas lancer simultanément la mise à jour.
                $locked = in_array($connection->fetchOne('SELECT pg_try_advisory_lock(741205)'), [true, 1, '1', 't'], true);
                if (!$locked) {
                    return $this->page([], 'Une mise à jour est déjà en cours. Ne pas relancer ; attendre son résultat.', false, 409);
                }
                $storage = $this->migrations->getMetadataStorage();
                $storage->ensureInitialized();
                $executed = $storage->getExecutedMigrations();
                $pending = [];
                foreach (array_keys(self::VERSIONS) as $name) {
                    $version = new Version($name);
                    if (!$executed->hasMigration($version)) {
                        $pending[] = $version;
                    }
                }
                if ($pending !== []) {
                    // Liste blanche précise : les autres migrations anciennes ne sont pas rejouées.
                    $plan = $this->migrations->getMigrationPlanCalculator()->getPlanForVersions($pending, Direction::UP);
                    $configuration = new MigratorConfiguration();
                    $configuration->setAllOrNothing(true);
                    $this->migrations->getMigrator()->migrate($plan, $configuration);
                }
                // Pas de message de succès avant vérification des versions attendues réellement enregistrées.
                $after = $storage->getExecutedMigrations();
                foreach (array_keys(self::VERSIONS) as $name) {
                    if (!$after->hasMigration(new Version($name))) {
                        throw new \RuntimeException('Une version attendue ne figure pas dans le suivi Doctrine.');
                    }
                }
                $finished = true;
            } catch (\Throwable $exception) {
                // Une erreur PostgreSQL laisse parfois une transaction ouverte et inutilisable.
                while ($connection->isTransactionActive()) {
                    $connection->rollBack();
                }
                $reference = bin2hex(random_bytes(6));
                $this->logger->error('Migration LWS V76 en échec — référence {reference}', [
                    'reference' => $reference,
                    'exception' => $exception,
                ]);
                $sqlState = $exception instanceof DriverException ? $exception->getSQLState() : null;
                $message = 'La mise à jour n’a pas abouti. Consulter le journal de production avec la référence '.$reference;
                if ($sqlState !== null) {
                    $message .= ' (SQLSTATE '.$sqlState.')';
                }
                $message .= '. Ne pas forcer la migration ni modifier son suivi manuellement.';
                return $this->page([], $message, false, 500);
            } finally {
                if ($locked) {
                    try {
                        $connection->executeQuery('SELECT pg_advisory_unlock(741205)')->free();
                    } catch (\Throwable $unlockError) {
                        $this->logger->warning('Libération du verrou migration LWS impossible.', ['exception' => $unlockError]);
                        $connection->close();
                    }
                }
            }
            if ($finished) {
                $this->addFlash('migration_lws_v76_ok', 'Mise à jour informatique et V70/V72/V74/V75/V76/V79/V80/V81/V82/V83 enregistrée. Vous pouvez retester l’opération OT et les écrans concernés.');
                return $this->redirectToRoute('admin_mise_a_jour_lws_'.strtolower($this->versionAdresse), [], Response::HTTP_SEE_OTHER);
            }
        }

        try {
            // Lecture seule sur GET : pas de CREATE/ALTER ni de correction automatique.
            $executed = $this->migrations->getMetadataStorage()->getExecutedMigrations();
            $rows = [];
            $remaining = false;
            foreach (self::VERSIONS as $name => $label) {
                $done = $executed->hasMigration(new Version($name));
                $remaining = $remaining || !$done;
                $rows[] = ['version' => $name, 'label' => $label, 'done' => $done];
            }
            return $this->page($rows, null, $remaining);
        } catch (\Throwable $exception) {
            $this->logger->warning('Lecture du suivi Doctrine LWS impossible.', ['exception' => $exception]);
            return $this->page([], 'Le suivi Doctrine n’est pas lisible. Le lancement confirmé tentera de l’initialiser ; les tables métier préexistantes restent obligatoires.', true);
        }
    }

    private function page(array $rows, ?string $error, bool $canRun, int $status = 200): Response
    {
        $response = $this->render('administration/mise_a_jour_lws_v76.html.twig', [
            'route_mise_a_jour' => 'admin_mise_a_jour_lws_'.strtolower($this->versionAdresse),
            'confirmation_attendue' => 'MIGRER '.$this->versionAdresse,
            'version_adresse' => $this->versionAdresse,
            'versions' => $rows,
            'error' => $error,
            'can_run' => $canRun,
        ]);
        $response->setStatusCode($status);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        return $response;
    }
}
