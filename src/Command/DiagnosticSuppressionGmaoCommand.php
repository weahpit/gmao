<?php
namespace App\Command;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:gmao:diagnostic-suppression', description: 'Diagnostic en lecture seule des dépendances de suppression des dossiers GMAO.')]
final class DiagnosticSuppressionGmaoCommand extends Command
{
    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Suppression GMAO — diagnostic en lecture seule');

        try {
            $db = $this->em->getConnection();

            $tables = [
                'maintenance.gmao_dossier',
                'maintenance.gmao_ligne',
                'maintenance.gmao_reservation',
                'maintenance.gmao_achat_lie',
                'public.citrac_alerte_interne',
            ];
            $etats = [];
            foreach ($tables as $table) {
                $present = $db->fetchOne('SELECT to_regclass(?)::text', [$table]) !== null;
                $etats[] = [$table, $present ? 'Présente' : 'Absente'];
            }
            $io->table(['Table', 'État'], $etats);

            $fk = $db->fetchAllAssociative(<<<'SQL'
SELECT ns.nspname || '.' || cl.relname AS table_source,
       string_agg(att.attname, ', ' ORDER BY att.attname) AS colonnes,
       con.conname AS contrainte,
       con.confdeltype AS action_suppression
FROM pg_constraint con
JOIN pg_class cl ON cl.oid = con.conrelid
JOIN pg_namespace ns ON ns.oid = cl.relnamespace
JOIN pg_class ref ON ref.oid = con.confrelid
JOIN pg_namespace refns ON refns.oid = ref.relnamespace
JOIN LATERAL unnest(con.conkey) AS k(attnum) ON true
JOIN pg_attribute att ON att.attrelid = con.conrelid AND att.attnum = k.attnum
WHERE con.contype = 'f'
  AND refns.nspname = 'maintenance'
  AND ref.relname IN ('gmao_dossier', 'gmao_ligne', 'gmao_reservation', 'gmao_achat_lie')
GROUP BY ns.nspname, cl.relname, con.conname, con.confdeltype
ORDER BY 1, 3
SQL);
            $actions = ['a' => 'NO ACTION', 'r' => 'RESTRICT', 'c' => 'CASCADE', 'n' => 'SET NULL', 'd' => 'SET DEFAULT'];
            $lignesFk = [];
            foreach ($fk as $row) {
                $action = $actions[$row['action_suppression']] ?? (string) $row['action_suppression'];
                $lignesFk[] = [
                    $row['table_source'],
                    $row['colonnes'],
                    $row['contrainte'],
                    $action,
                    in_array($action, ['NO ACTION', 'RESTRICT'], true) ? 'oui' : 'non',
                ];
            }
            if (!$lignesFk) {
                $lignesFk[] = ['—', '—', '—', '—', '—'];
            }
            $io->section('Clés étrangères qui référencent les tables GMAO');
            $io->table(['Table source', 'Colonne(s)', 'Contrainte', 'Action', 'Bloquant'], $lignesFk);

            $triggers = $db->fetchAllAssociative(<<<'SQL'
SELECT ns.nspname || '.' || cl.relname AS table_name, t.tgname AS trigger_name
FROM pg_trigger t
JOIN pg_class cl ON cl.oid = t.tgrelid
JOIN pg_namespace ns ON ns.oid = cl.relnamespace
WHERE NOT t.tgisinternal
  AND ((ns.nspname = 'maintenance' AND (cl.relname LIKE 'gmao_%' OR cl.relname = 'fiche_intervention'))
       OR (ns.nspname = 'public' AND cl.relname = 'citrac_alerte_interne'))
ORDER BY 1, 2
SQL);
            $io->section('Déclencheurs applicatifs');
            if ($triggers) {
                $io->table(['Table', 'Déclencheur'], array_map(static fn(array $r): array => [$r['table_name'], $r['trigger_name']], $triggers));
            } else {
                $io->text('Aucun déclencheur applicatif trouvé sur les tables GMAO.');
            }

            $routines = $db->fetchAllAssociative(<<<'SQL'
SELECT n.nspname || '.' || p.proname AS routine_name
FROM pg_proc p
JOIN pg_namespace n ON n.oid = p.pronamespace
WHERE p.prosrc ILIKE '%gmao_interne%'
ORDER BY 1
SQL);
            $io->section('Routines qui utilisent le marqueur citrac.gmao_interne');
            if ($routines) {
                $io->table(['Routine'], array_map(static fn(array $r): array => [$r['routine_name']], $routines));
            } else {
                $io->text('Aucune routine PostgreSQL ne référence citrac.gmao_interne.');
            }

            $io->note("La suppression V146 pose set_config('citrac.gmao_interne','1',true) dans la transaction. Ce diagnostic ne modifie aucune donnée.");
            $io->success('Diagnostic terminé.');

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }
    }
}
