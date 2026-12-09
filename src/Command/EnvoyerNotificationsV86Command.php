<?php
namespace App\Command;
use App\Service\Reclamation\NotificationsMessages;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;
#[AsCommand(name:'app:reclamations:envoyer-notifications',description:'V86 : envoyer les notifications en attente via le transport serveur LWS.')]
final class EnvoyerNotificationsV86Command extends Command {
 public function __construct(private EntityManagerInterface $em,private \App\Service\Reclamation\TransportLwsV87 $lws){parent::__construct();}
 protected function configure(): void {$this->addOption('limit',null,InputOption::VALUE_REQUIRED,'Nombre maximum de messages par exécution','50');}
 protected function execute(InputInterface $input,OutputInterface $output): int {
  try {$mailer=$this->lws->creer();}catch(\Throwable $e){$output->writeln('Configurer CITRAC_LWS_SMTP_PASSWORD sur le serveur ; aucun envoi tenté.');return Command::FAILURE;}
  $from=$this->lws->expediteur();if(!filter_var($from,FILTER_VALIDATE_EMAIL)){$output->writeln('Configurer RECLAMATIONS_MAIL_FROM sur le serveur.');return Command::FAILURE;}
  $db=$this->em->getConnection();$limite=max(1,min(500,(int)$input->getOption('limit')));$envoyes=0;$echecs=0;
  for($i=0;$i<$limite;$i++){
   $db->beginTransaction();
   try {
    $r=$db->fetchAssociative('SELECT * FROM public.reclamation_mail_v86 WHERE envoye_le IS NULL AND prochain_essai<=NOW() ORDER BY id FOR UPDATE SKIP LOCKED LIMIT 1');
    if(!$r){$db->commit();break;}
    try {
     $mailer->send((new Email())->from(\App\Service\Notifications\IdentiteExpediteurV96::adresse($from))->to($r['destinataire'])->subject($r['sujet'])->text($r['contenu']));
     $db->executeStatement('UPDATE public.reclamation_mail_v86 SET envoye_le=NOW(),erreur=NULL WHERE id=?',[$r['id']]);++$envoyes;
    }catch(\Throwable $e){
     // Do not persist SMTP exceptions, which may contain account details.
     $secondes=min(86400,60*(2**min(10,(int)$r['tentatives'])));
     $db->executeStatement("UPDATE public.reclamation_mail_v86 SET tentatives=tentatives+1,prochain_essai=NOW()+(? * INTERVAL '1 second'),erreur='Échec transport ; vérifier configuration SMTP et accès LWS.' WHERE id=?",[$secondes,$r['id']]);++$echecs;
    }
    $db->commit();
   }catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();$output->writeln('Échec technique de la file de notifications ; contrôler la base et la migration V86.');return Command::FAILURE;}
  }
  $output->writeln(sprintf('%d notification(s) envoyée(s), %d échec(s) avec nouvelle tentative planifiée.',$envoyes,$echecs));return $echecs?Command::FAILURE:Command::SUCCESS;
 }
}
