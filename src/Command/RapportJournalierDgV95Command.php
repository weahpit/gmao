<?php
namespace App\Command;
use App\Service\Notifications\RapportDgV95;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:citrac:rapport-dg',description:'Préparer le rapport détaillé DG à la coupure de 20 h Africa/Abidjan (V95).')]
final class RapportJournalierDgV95Command extends Command
{
 public function __construct(private RapportDgV95 $rapport){parent::__construct();}
 protected function execute(InputInterface $input,OutputInterface $output):int {
  try{$now=new \DateTimeImmutable('now',new \DateTimeZone('Africa/Abidjan'));if((int)$now->format('G')<20){$output->writeln('Pas de nouvelle édition avant 20 h Abidjan.');return Command::SUCCESS;}
   $n=$this->rapport->programmer($now);$output->writeln($n.' e-mail(s) DG préparés. Lancer app:notifications:envoyer pour l’envoi.');return Command::SUCCESS;
  }catch(\Throwable){$output->writeln('Rapport non confirmé : vérifier migrations V90/V91/V95, profil DG, e-mail, données et PDF. Consulter les journaux serveur.');return Command::FAILURE;}
 }
}
