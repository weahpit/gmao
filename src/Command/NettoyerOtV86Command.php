<?php
namespace App\Command;
use App\Service\Logistique\SuppressionOtV86;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:ot:nettoyer-fichiers',description:'Retenter le nettoyage des fichiers après suppression OT V86.')]
final class NettoyerOtV86Command extends Command {
 public function __construct(private EntityManagerInterface $em,private SuppressionOtV86 $service){parent::__construct();}
 protected function configure(): void {$this->addOption('limit',null,InputOption::VALUE_REQUIRED,'Nombre de suppressions','20');}
 protected function execute(InputInterface $input,OutputInterface $output): int {
  $limite=max(1,min(100,(int)$input->getOption('limit')));$restants=0;
  $ids=$this->em->getConnection()->fetchFirstColumn('SELECT id FROM public.ot_suppression_v86 WHERE nettoye_le IS NULL ORDER BY id LIMIT '.$limite);
  foreach($ids as $id)$restants+=$this->service->nettoyer((int)$id);
  $output->writeln($restants.' fichier(s) encore référencé(s) ailleurs ou à nettoyer manuellement.');return $restants?Command::FAILURE:Command::SUCCESS;
 }
}
