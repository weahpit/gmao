<?php
namespace App\Command;
use App\Service\Reclamation\TransportLwsV87;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Mime\Email;
#[AsCommand(name:'app:reclamations:test-mail-lws',description:'Envoyer un seul e-mail de recette LWS à une adresse explicitement indiquée.')]
final class TestMailLwsV87Command extends Command {
 public function __construct(private TransportLwsV87 $lws){parent::__construct();}
 protected function configure(): void {$this->addOption('to',null,InputOption::VALUE_REQUIRED,'Adresse de recette');}
 protected function execute(InputInterface $input,OutputInterface $output): int {
  $to=$input->getOption('to');if(!is_string($to)||!filter_var($to,FILTER_VALIDATE_EMAIL)){$output->writeln('Adresse de recette valide requise : --to=adresse');return Command::INVALID;}
  try {$this->lws->creer()->send((new Email())->from(\App\Service\Notifications\IdentiteExpediteurV96::adresse($this->lws->expediteur()))->to($to)->subject('CITRAC — Test SMTP LWS V87')->text('Test de configuration LWS : mail.ndiasoft.com, port 465, TLS.'));$output->writeln('SMTP a accepté le message ; vérifier sa réception et les indésirables.');return Command::SUCCESS;}
  catch(\Throwable $e){$output->writeln('Test non validé : vérifier le secret serveur, SMTP/TLS et l’expéditeur. Aucun identifiant affiché.');return Command::FAILURE;}
 }
}
