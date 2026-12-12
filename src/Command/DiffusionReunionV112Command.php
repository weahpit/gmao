<?php
namespace App\Command;
use App\Service\Reunion\TraiterDiffusionV112;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:reunions-diffuser',description:'Traite la file privée des mails de clôture et invitations WhatsApp V112.')]
final class DiffusionReunionV112Command extends Command {
 public function __construct(private TraiterDiffusionV112 $diffusion){parent::__construct();}
 protected function configure(): void {$this->addOption('limite',null,InputOption::VALUE_REQUIRED,'Messages maximum par exécution',20);}
 protected function execute(InputInterface $input,OutputInterface $output): int {try{$r=$this->diffusion->traiter((int)$input->getOption('limite'));$output->writeln(json_encode($r,JSON_UNESCAPED_UNICODE));return $r['echecs']||$r['indetermines']?Command::FAILURE:Command::SUCCESS;}catch(\Throwable){$output->writeln('Diffusion interrompue. Vérifiez migration, configuration et journaux serveur.');return Command::FAILURE;}}
}
