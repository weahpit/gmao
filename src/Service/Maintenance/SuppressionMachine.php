<?php

namespace App\Service\Maintenance;

use App\Entity\Equipement;
use App\Service\Informatique\PhotosMateriel;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Supprime une machine du parc avec toutes ses activités rattachées.
 *
 * Les suppressions sont faites en SQL direct dans une transaction unique, avec
 * le marqueur transactionnel utilisé par les déclencheurs GMAO. Les fichiers
 * sont supprimés uniquement après validation de la transaction.
 */
final class SuppressionMachine
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PhotosMateriel $photosMateriel,
        private readonly LoggerInterface $logger,
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
    ) {
    }

    /**
     * @return array<string, int>
     */
    public function supprimer(Equipement $machine): array
    {
        $db = $this->em->getConnection();
        $identifiant = $machine->getId();
        if ($identifiant === null) {
            throw new \DomainException('Machine introuvable.');
        }
        $machineId = $identifiant->toRfc4122();
        $fichiers = $this->fichiersMachine($machine);
        $photosMateriel = [];
        $stats = [
            'dossiers' => 0,
            'fiches' => 0,
            'plans' => 0,
            'profils' => 0,
            'lignes' => 0,
            'reservations' => 0,
            'achats' => 0,
            'alertes' => 0,
            'organes' => 0,
            'documents' => 0,
            'mouvements' => 0,
            'materiels' => 0,
        ];

        $db->beginTransaction();
        try {
            // Les déclencheurs GMAO attendent ce marqueur dans la transaction.
            $db->executeStatement("SELECT set_config('citrac.gmao_interne', '1', true)");

            if (!$db->fetchOne('SELECT id FROM public.equipement WHERE id = ? FOR UPDATE', [$machineId], [ParameterType::STRING])) {
                throw new \DomainException('Cette machine a déjà été supprimée.');
            }

            $organeIds = $this->tableExiste($db, 'maintenance.machine_organe')
                ? $this->ids($db, 'SELECT id FROM maintenance.machine_organe WHERE machine_id = ?', [$machineId], [ParameterType::STRING])
                : [];

            $organeCondition = '';
            $organeParams = [];
            $organeTypes = [];
            if ($organeIds !== []) {
                $organeCondition = ' OR organe_id IN (?)';
                $organeParams = [$organeIds];
                $organeTypes = [ArrayParameterType::STRING];
            }

            $dossierIds = [];
            if ($this->tableExiste($db, 'maintenance.gmao_dossier')) {
                $dossierIds = $this->ids(
                    $db,
                    'SELECT id FROM maintenance.gmao_dossier WHERE machine_id = ? OR equipement_id = ?' . $organeCondition,
                    array_merge([$machineId, $machineId], $organeParams),
                    array_merge([ParameterType::STRING, ParameterType::STRING], $organeTypes)
                );
            }

            $ficheIds = [];
            if ($this->tableExiste($db, 'maintenance.fiche_intervention')) {
                $conditions = ['machine_id = ?', 'equipement_id = ?'];
                $params = [$machineId, $machineId];
                $types = [ParameterType::STRING, ParameterType::STRING];
                if ($organeIds !== []) {
                    $conditions[] = 'organe_id IN (?)';
                    $params[] = $organeIds;
                    $types[] = ArrayParameterType::STRING;
                }
                if ($dossierIds !== []) {
                    $conditions[] = 'id IN (SELECT fiche_id FROM maintenance.gmao_dossier WHERE id IN (?))';
                    $params[] = $dossierIds;
                    $types[] = ArrayParameterType::STRING;
                }
                $ficheIds = $this->ids(
                    $db,
                    'SELECT id FROM maintenance.fiche_intervention WHERE ' . implode(' OR ', $conditions),
                    $params,
                    $types
                );
            }

            // Compléter dans les deux sens : fiche -> dossier et dossier -> fiche.
            if ($this->tableExiste($db, 'maintenance.gmao_dossier') && $ficheIds !== []) {
                $dossierIds = array_values(array_unique(array_merge(
                    $dossierIds,
                    $this->ids($db, 'SELECT id FROM maintenance.gmao_dossier WHERE fiche_id IN (?)', [$ficheIds], [ArrayParameterType::STRING])
                )));
            }
            if ($this->tableExiste($db, 'maintenance.gmao_dossier') && $dossierIds !== []) {
                $ficheIds = array_values(array_unique(array_merge(
                    $ficheIds,
                    $this->ids($db, 'SELECT fiche_id FROM maintenance.gmao_dossier WHERE id IN (?) AND fiche_id IS NOT NULL', [$dossierIds], [ArrayParameterType::STRING])
                )));
            }

            // 1. Activités GMAO : lignes, réservations, achats liés, alertes, dossiers.
            if ($dossierIds !== [] && $this->tableExiste($db, 'maintenance.gmao_ligne')) {
                $documentsGmao = $db->fetchFirstColumn(
                    "SELECT donnees->>'fichier' FROM maintenance.gmao_ligne WHERE dossier_id IN (?) AND type = 'DOCUMENT'",
                    [$dossierIds],
                    [ArrayParameterType::STRING]
                );
                foreach ($documentsGmao as $nom) {
                    if (is_string($nom) && preg_match('/^[a-f0-9]{48}\.(pdf|png|jpg|jpeg|docx)$/', $nom)) {
                        $fichiers[] = $this->projectDir . '/var/gmao/documents/' . $nom;
                    }
                }
                $stats['lignes'] = $this->supprimerParIds($db, 'maintenance.gmao_ligne', 'dossier_id', $dossierIds);
            }
            if ($dossierIds !== [] && $this->tableExiste($db, 'maintenance.gmao_reservation')) {
                $stats['reservations'] += $this->supprimerParIds($db, 'maintenance.gmao_reservation', 'dossier_id', $dossierIds);
            }
            if ($this->tableExiste($db, 'maintenance.gmao_reservation')) {
                $stats['reservations'] += $db->executeStatement('DELETE FROM maintenance.gmao_reservation WHERE article_id = ?', [$machineId], [ParameterType::STRING]);
            }

            $achatIds = [];
            if ($dossierIds !== [] && $this->tableExiste($db, 'maintenance.gmao_achat_lie')) {
                $achatIds = $this->ids(
                    $db,
                    'SELECT achat_id FROM maintenance.gmao_achat_lie WHERE dossier_id IN (?)',
                    [$dossierIds],
                    [ArrayParameterType::STRING]
                );
                $stats['achats'] = $this->supprimerParIds($db, 'maintenance.gmao_achat_lie', 'dossier_id', $dossierIds);
            }
            if ($achatIds !== [] && $this->tableExiste($db, 'public.demande_achat')) {
                $stats['achats'] += $db->executeStatement(
                    'DELETE FROM public.demande_achat d WHERE d.id IN (?) AND NOT EXISTS (SELECT 1 FROM maintenance.gmao_achat_lie l WHERE l.achat_id = d.id)',
                    [$achatIds],
                    [ArrayParameterType::STRING]
                );
            }
            if ($dossierIds !== [] && $this->tableExiste($db, 'public.citrac_alerte_interne')) {
                $stats['alertes'] = $db->executeStatement(
                    "DELETE FROM public.citrac_alerte_interne WHERE reference_id IN (?) AND code LIKE 'GM_%'",
                    [$dossierIds],
                    [ArrayParameterType::STRING]
                );
            }
            if ($dossierIds !== [] && $this->tableExiste($db, 'maintenance.gmao_dossier')) {
                $stats['dossiers'] = $this->supprimerParIds($db, 'maintenance.gmao_dossier', 'id', $dossierIds);
            }

            // 2. Plans, occurrences et profil GMAO.
            if ($ficheIds !== [] && $this->tableExiste($db, 'maintenance.plan_maintenance_occurrence')) {
                $db->executeStatement(
                    'UPDATE maintenance.plan_maintenance_occurrence SET fiche_id = NULL WHERE fiche_id IN (?)',
                    [$ficheIds],
                    [ArrayParameterType::STRING]
                );
            }

            $planIds = [];
            if ($this->tableExiste($db, 'maintenance.gmao_plan_equipement')) {
                $planIds = $this->ids(
                    $db,
                    'SELECT plan_id FROM maintenance.gmao_plan_equipement WHERE equipement_id = ?',
                    [$machineId],
                    [ParameterType::STRING]
                );
                if ($planIds !== [] && $this->tableExiste($db, 'maintenance.plan_maintenance_occurrence')) {
                    $this->supprimerParIds($db, 'maintenance.plan_maintenance_occurrence', 'plan_id', $planIds);
                }
                if ($planIds !== []) {
                    $this->supprimerParIds($db, 'maintenance.gmao_plan_equipement', 'plan_id', $planIds);
                }
                $db->executeStatement(
                    'DELETE FROM maintenance.gmao_plan_equipement WHERE equipement_id = ?',
                    [$machineId],
                    [ParameterType::STRING]
                );
                if ($planIds !== [] && $this->tableExiste($db, 'maintenance.plan_maintenance')) {
                    $stats['plans'] = $this->supprimerParIds($db, 'maintenance.plan_maintenance', 'id', $planIds);
                }
            }
            if ($this->tableExiste($db, 'maintenance.gmao_profil_equipement')) {
                $stats['profils'] = $db->executeStatement(
                    'DELETE FROM maintenance.gmao_profil_equipement WHERE equipement_id = ?',
                    [$machineId],
                    [ParameterType::STRING]
                );
            }

            // 3. Fiches d'intervention et tables de liaison associées.
            if ($ficheIds !== [] && $this->tableExiste($db, 'maintenance.fiche_intervention')) {
                $this->detacherJoinTablesFiche($db, $ficheIds);
                $stats['fiches'] = $this->supprimerParIds($db, 'maintenance.fiche_intervention', 'id', $ficheIds);
            }

            // 4. Parc informatique lié à la machine.
            if ($this->tableExiste($db, 'maintenance.it_materiel')) {
                $materielIds = $this->ids(
                    $db,
                    'SELECT id FROM maintenance.it_materiel WHERE equipement_id = ?',
                    [$machineId],
                    [ParameterType::STRING]
                );
                if ($materielIds !== []) {
                    foreach (['maintenance.it_affectation', 'maintenance.it_installation', 'maintenance.it_journal'] as $table) {
                        if ($this->tableExiste($db, $table)) {
                            $this->supprimerParIds($db, $table, 'materiel_id', $materielIds);
                        }
                    }
                    if ($this->colonneExiste($db, 'maintenance.it_materiel', 'photo_fichier')) {
                        $photos = $db->fetchFirstColumn(
                            'SELECT photo_fichier FROM maintenance.it_materiel WHERE id IN (?) AND photo_fichier IS NOT NULL',
                            [$materielIds],
                            [ArrayParameterType::STRING]
                        );
                        foreach ($photos as $photo) {
                            if (is_string($photo) && $photo !== '') {
                                $photosMateriel[] = $photo;
                            }
                        }
                    }
                    $stats['materiels'] = $this->supprimerParIds($db, 'maintenance.it_materiel', 'id', $materielIds);
                }
            }

            // 5. Mouvements de stock de la machine.
            if ($this->tableExiste($db, 'public.mouvement_equipement') && $this->colonneExiste($db, 'public.mouvement_equipement', 'code_equipement_id')) {
                $stats['mouvements'] = $db->executeStatement(
                    'DELETE FROM public.mouvement_equipement WHERE code_equipement_id = ?',
                    [$machineId],
                    [ParameterType::STRING]
                );
            }

            // 6. Organes, pièces, documents techniques et typologies.
            if ($this->tableExiste($db, 'maintenance.machine_organe_piece')) {
                if ($organeIds !== []) {
                    $stats['organes'] += $this->supprimerParIds($db, 'maintenance.machine_organe_piece', 'organe_id', $organeIds);
                }
                $stats['organes'] += $db->executeStatement(
                    'DELETE FROM maintenance.machine_organe_piece WHERE article_id = ?',
                    [$machineId],
                    [ParameterType::STRING]
                );
            }
            if ($this->tableExiste($db, 'maintenance.machine_organe')) {
                $db->executeStatement(
                    'UPDATE maintenance.machine_organe SET article_id = NULL WHERE article_id = ?',
                    [$machineId],
                    [ParameterType::STRING]
                );
                $stats['organes'] += $this->supprimerParIds($db, 'maintenance.machine_organe', 'machine_id', [$machineId]);
            }
            if ($this->tableExiste($db, 'maintenance.machine_document')) {
                $stats['documents'] = $db->executeStatement(
                    'DELETE FROM maintenance.machine_document WHERE machine_id = ?',
                    [$machineId],
                    [ParameterType::STRING]
                );
            }
            if ($this->tableExiste($db, 'maintenance.machine_typologie')) {
                $db->executeStatement(
                    'DELETE FROM maintenance.machine_typologie WHERE machine_id = ?',
                    [$machineId],
                    [ParameterType::STRING]
                );
            }

            // 7. Refuser explicitement toute dépendance inconnue avant le DELETE final.
            $this->verifierDependancesRestantes($db, $machineId);

            $stats['machine'] = $db->executeStatement(
                'DELETE FROM public.equipement WHERE id = ?',
                [$machineId],
                [ParameterType::STRING]
            );
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->isTransactionActive()) {
                $db->rollBack();
            }
            $this->em->clear();
            throw $e;
        }

        $this->em->clear();
        try {
            $this->nettoyerFichiers($fichiers, $photosMateriel);
        } catch (\Throwable $e) {
            try {
                $this->logger->warning('Suppression machine : nettoyage des fichiers incomplet', [
                    'machine' => $machineId,
                    'erreur' => $e->getMessage(),
                ]);
            } catch (\Throwable) {
            }
        }
        try {
            $this->logger->notice('Machine supprimée avec ses activités rattachées', [
                'machine' => $machineId,
                'statistiques' => $stats,
            ]);
        } catch (\Throwable) {
        }

        return $stats;
    }

    /**
     * @return list<string>
     */
    private function fichiersMachine(Equipement $machine): array
    {
        $fichiers = [];
        foreach ($machine->getDocuments() as $document) {
            $chemin = $this->cheminPublicSur((string) $document->getFichier(), 'uploads/machines/docs/');
            if ($chemin !== null) {
                $fichiers[] = $chemin;
            }
        }
        if ($machine->getPhoto()) {
            $chemin = $this->cheminPublicSur((string) $machine->getPhoto(), 'uploads/machines/photos/');
            if ($chemin !== null) {
                $fichiers[] = $chemin;
            }
        }

        return $fichiers;
    }

    private function cheminPublicSur(string $relatif, string $prefixe): ?string
    {
        $relatif = ltrim(str_replace('\\', '/', $relatif), '/');
        if (!str_starts_with($relatif, $prefixe)) {
            return null;
        }
        $nom = substr($relatif, strlen($prefixe));
        if ($nom === '' || $nom === '.' || $nom === '..' || str_contains($nom, '/') || str_contains($nom, '..') || str_contains($nom, "\0")) {
            return null;
        }

        return $this->projectDir . '/public/' . $prefixe . $nom;
    }

    /**
     * @param list<string> $fichiers
     * @param list<string> $photosMateriel
     */
    private function nettoyerFichiers(array $fichiers, array $photosMateriel): void
    {
        foreach (array_unique($fichiers) as $fichier) {
            if (is_file($fichier) && !@unlink($fichier)) {
                $this->logger->warning('Suppression machine : fichier non supprimé', ['fichier' => $fichier]);
            }
        }
        foreach (array_unique($photosMateriel) as $photo) {
            try {
                $this->photosMateriel->supprimer($photo);
            } catch (\Throwable $e) {
                $this->logger->warning('Suppression machine : photo informatique non supprimée', [
                    'photo' => $photo,
                    'erreur' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Supprime les lignes des tables de liaison (ex. techniciens d'une fiche)
     * et de toute autre table qui référence directement une fiche.
     *
     * @param list<string> $ficheIds
     */
    private function detacherJoinTablesFiche(Connection $db, array $ficheIds): void
    {
        $relations = $db->fetchAllAssociative(<<<'SQL'
SELECT ns.nspname AS schema_source, cl.relname AS table_source, att.attname AS colonne_source
FROM pg_constraint c
JOIN pg_class cl ON cl.oid = c.conrelid
JOIN pg_namespace ns ON ns.oid = cl.relnamespace
JOIN pg_attribute att ON att.attrelid = c.conrelid AND att.attnum = c.conkey[1]
WHERE c.contype = 'f'
  AND c.confrelid = to_regclass('maintenance.fiche_intervention')
  AND cardinality(c.conkey) = 1
SQL);

        foreach ($relations as $relation) {
            $table = $relation['schema_source'] . '.' . $relation['table_source'];
            if (in_array($table, ['maintenance.gmao_dossier', 'maintenance.plan_maintenance_occurrence'], true)) {
                continue;
            }
            $source = $db->quoteIdentifier($relation['schema_source']) . '.' . $db->quoteIdentifier($relation['table_source']);
            $colonne = $db->quoteIdentifier($relation['colonne_source']);
            $db->executeStatement(
                'DELETE FROM ' . $source . ' WHERE ' . $colonne . ' IN (?)',
                [$ficheIds],
                [ArrayParameterType::STRING]
            );
        }
    }

    private function verifierDependancesRestantes(Connection $db, string $machineId): void
    {
        $relations = $db->fetchAllAssociative(<<<'SQL'
SELECT ns.nspname AS schema_source, cl.relname AS table_source, att.attname AS colonne_source
FROM pg_constraint c
JOIN pg_class cl ON cl.oid = c.conrelid
JOIN pg_namespace ns ON ns.oid = cl.relnamespace
JOIN pg_attribute att ON att.attrelid = c.conrelid AND att.attnum = c.conkey[1]
WHERE c.contype = 'f'
  AND c.confrelid = to_regclass('public.equipement')
  AND cardinality(c.conkey) = 1
SQL);

        foreach ($relations as $relation) {
            $sql = 'SELECT COUNT(*) FROM '
                . $db->quoteIdentifier($relation['schema_source']) . '.' . $db->quoteIdentifier($relation['table_source'])
                . ' WHERE ' . $db->quoteIdentifier($relation['colonne_source']) . ' = ?';
            if ((int) $db->fetchOne($sql, [$machineId], [ParameterType::STRING]) > 0) {
                throw new \DomainException(
                    'Suppression bloquée : la machine est encore utilisée dans '
                    . $relation['schema_source'] . '.' . $relation['table_source']
                    . '. Corrigez cette dépendance puis réessayez.'
                );
            }
        }
    }

    private function tableExiste(Connection $db, string $table): bool
    {
        return (bool) $db->fetchOne('SELECT to_regclass(?)', [$table]);
    }

    private function colonneExiste(Connection $db, string $table, string $colonne): bool
    {
        $parties = explode('.', $table, 2);
        [$schema, $nom] = count($parties) === 2 ? $parties : ['public', $parties[0]];

        return (bool) $db->fetchOne(
            'SELECT 1 FROM information_schema.columns WHERE table_schema = ? AND table_name = ? AND column_name = ?',
            [$schema, $nom, $colonne]
        );
    }

    /**
     * @param array<int, mixed> $params
     * @param array<int, mixed> $types
     * @return list<string>
     */
    private function ids(Connection $db, string $sql, array $params = [], array $types = []): array
    {
        $valeurs = $db->fetchFirstColumn($sql, $params, $types);

        return array_values(array_map(static fn ($valeur): string => (string) $valeur, $valeurs));
    }

    /**
     * @param list<string> $ids
     */
    private function supprimerParIds(Connection $db, string $table, string $colonne, array $ids): int
    {
        $ids = array_values(array_unique(array_filter($ids, static fn ($id): bool => $id !== null && $id !== '')));
        if ($ids === []) {
            return 0;
        }
        $parties = explode('.', $table, 2);
        [$schema, $nom] = count($parties) === 2 ? $parties : ['public', $parties[0]];

        return $db->executeStatement(
            'DELETE FROM ' . $db->quoteIdentifier($schema) . '.' . $db->quoteIdentifier($nom)
            . ' WHERE ' . $db->quoteIdentifier($colonne) . ' IN (?)',
            [$ids],
            [ArrayParameterType::STRING]
        );
    }
}
