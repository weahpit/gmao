<?php
namespace App\Command;
use App\Service\Stock\StockEmballagesService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
#[AsCommand(name:'app:stocks-emballages:aligner-pdr',description:'V63 : rattache les sorties palettes/sacherie au circuit commun des bons PDR.')]
final class AlignerStocksEmballagesPdrCommand extends Command
{
    public function __construct(private EntityManagerInterface $em,private StockEmballagesService $stocks,#[Autowire('%kernel.project_dir%')] private string $projectDir){parent::__construct();}
    protected function configure(): void {$this->addOption('appliquer',null,InputOption::VALUE_NONE,'Applique la mise à jour après sauvegarde.');}
    protected function execute(InputInterface $input,OutputInterface $output): int {
        $io=new SymfonyStyle($input,$output);$c=$this->em->getConnection();
        try {
            if(!str_contains(strtolower(get_class($c->getDatabasePlatform())),'postgresql'))throw new \RuntimeException('PostgreSQL requis.');
            foreach(['bon_sortie','stock_emballage_mouvement'] as $t)if(!$c->fetchOne('SELECT to_regclass(?)',[$t]))throw new \RuntimeException('Table absente : '.$t.'. Installez le stock PDR et la V62 avant V63.');
            $sql=require $this->projectDir.'/migrations/stocks_emballages_v63.php';foreach($sql as $q)$io->writeln($q.';');
            if(!$input->getOption('appliquer')){$io->note('Diagnostic seulement. Sauvegardez la base ; les demandes V62 en attente passent de réservation à sortie comptable PDR ; les sorties déjà déduites ne sont pas redéduites.');return Command::SUCCESS;}
            $n=$c->transactional(function()use($c,$sql){$c->executeStatement('SELECT pg_advisory_xact_lock(6363063)');foreach($sql as $q)$c->executeStatement($q);$ids=$c->fetchFirstColumn("SELECT id FROM stock_emballage_mouvement WHERE type='SORTIE' AND bon_id IS NULL ORDER BY created_at");foreach($ids as $id)$this->stocks->rattacherBon($id);return count($ids);});
            $io->success('V63 installée : '.$n.' bons rattachés, sorties déjà déduites conservées ; réservations V62 converties une seule fois en sorties comptables.');return Command::SUCCESS;
        }catch(\Throwable $e){$io->error($e->getMessage());return Command::FAILURE;}
    }
}
