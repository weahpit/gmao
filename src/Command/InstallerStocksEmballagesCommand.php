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
#[AsCommand(name:'app:stocks-emballages:installer',description:'Installe les stocks palettes/sacherie V63 sans toucher aux stocks historiques.')]
final class InstallerStocksEmballagesCommand extends Command
{
    public function __construct(private EntityManagerInterface $em,private StockEmballagesService $service,#[Autowire('%kernel.project_dir%')] private string $projectDir){parent::__construct();}
    protected function configure(): void {
        $this->addOption('appliquer',null,InputOption::VALUE_NONE,'Applique les tables et le référentiel.');
        $this->addOption('date-inventaire',null,InputOption::VALUE_REQUIRED,'Date réelle YYYY-MM-DD : reprend aussi les neuf cellules chiffrées du fichier source.');
    }
    protected function execute(InputInterface $input,OutputInterface $output): int {
        $io=new SymfonyStyle($input,$output);$c=$this->em->getConnection();
        try{
            if(!str_contains(strtolower(get_class($c->getDatabasePlatform())),'postgresql'))throw new \RuntimeException('PostgreSQL requis.');
            $date=(string)($input->getOption('date-inventaire')??'');if($date!=='')StockEmballagesService::date($date);
            if(!$c->fetchOne("SELECT to_regclass('bon_sortie')"))throw new \RuntimeException('Installez le stock PDR (table bon_sortie) avant les emballages.');
            $sql=array_merge(require $this->projectDir.'/migrations/stocks_emballages_v62.php',require $this->projectDir.'/migrations/stocks_emballages_v63.php');
            foreach($sql as $q)$io->writeln($q.';');
            if(!$input->getOption('appliquer')){$io->note('Diagnostic uniquement. Sauvegardez la base avant --appliquer. Sans date explicite, aucune quantité ne sera inventoriée.');return Command::SUCCESS;}
            $r=$c->transactional(function()use($c,$sql,$date){foreach($sql as $q)$c->executeStatement($q);$this->service->referentiel();foreach($c->fetchFirstColumn("SELECT id FROM stock_emballage_mouvement WHERE type='SORTIE' AND bon_id IS NULL ORDER BY created_at") as $id)$this->service->rattacherBon($id);return $date!==''?$this->service->reprendre($date,'Installation CLI'):null;});
            $io->success('V63 installée : 17 lignes propriétaires/catégories, aucune donnée historique supprimée.');
            if($r)$io->note($r['importe'].' lignes reprises ; '.$r['ignore'].' déjà inventoriées, conservées.');
            else $io->note('Confirmez la date réelle et reprenez le fichier depuis la page Palettes et sacherie. Les cellules vides restent non renseignées.');
            return Command::SUCCESS;
        }catch(\Throwable $e){$io->error($e->getMessage());return Command::FAILURE;}
    }
}
