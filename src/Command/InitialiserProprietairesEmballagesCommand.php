<?php
namespace App\Command;
use App\Service\Stock\StockEmballagesService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
#[AsCommand(name:'app:stocks-emballages:proprietaires',description:'Complète les six catégories palettes/sacherie des propriétaires sans modifier les quantités.')]
final class InitialiserProprietairesEmballagesCommand extends Command
{
    public function __construct(private StockEmballagesService $service){parent::__construct();}
    protected function execute(InputInterface $input,OutputInterface $output): int {
        $io=new SymfonyStyle($input,$output);
        try{
            if(!$this->service->disponible())throw new \RuntimeException('Installez le module V63 avant cette commande.');
            $this->service->initialiserProprietaires();
            $io->success('CITRAC, IVCAO, SHAZA et propriétaires existants : six catégories disponibles. Quantités et historiques conservés ; nouvelles lignes à inventorier.');
            return Command::SUCCESS;
        }catch(\Throwable $e){$io->error($e->getMessage());return Command::FAILURE;}
    }
}
