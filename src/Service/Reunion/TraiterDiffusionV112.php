<?php
namespace App\Service\Reunion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Psr\Log\LoggerInterface;
final class TraiterDiffusionV112 {
 public function __construct(private EntityManagerInterface $em,private MailerInterface $mailer,private TransportWhatsAppV112 $whatsapp,private LoggerInterface $logger,#[Autowire('%mail_from%')] private string $mailFrom){}
 public function traiter(int $limite=20): array {
  $db=$this->em->getConnection();if(!$db->fetchOne("SELECT to_regclass('public.reunion_message_v112')::text"))throw new \DomainException('Migration V112 manquante.');$counts=['acceptes'=>0,'echecs'=>0,'indetermines'=>0];
  // Un processus interrompu peut avoir envoyé : ne jamais relancer sans vérification.
  $db->executeStatement("UPDATE public.reunion_message_v112 SET statut='INDETERMINE' WHERE statut='EN_COURS' AND traite_le<timezone('UTC',now())-interval '15 minutes'");
  for($i=0;$i<max(1,min(100,$limite));$i++){
   $db->beginTransaction();try{$row=$db->fetchAssociative("SELECT * FROM public.reunion_message_v112 WHERE statut='EN_ATTENTE' ORDER BY cree_le,id FOR UPDATE SKIP LOCKED LIMIT 1");if(!$row){$db->commit();break;}$db->executeStatement("UPDATE public.reunion_message_v112 SET statut='EN_COURS',traite_le=timezone('UTC',now()) WHERE id=?",[$row['id']]);$db->commit();}catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();throw $e;}
   $reference=null;$attempted=false;
   try{
    $v=is_array($row['contenu'])?$row['contenu']:json_decode($row['contenu'],true,512,JSON_THROW_ON_ERROR);
    if($row['canal']==='WHATSAPP'){$attempted=true;$reference=$this->whatsapp->envoyer($row['destinataire'],$v['texte']);}
    else{
     $email=(new Email())->from(\App\Service\Notifications\IdentiteExpediteurV96::adresse($this->mailFrom))->to(DiffusionReunionV112::email($row['destinataire']))->subject($v['sujet'])->text('Bonjour '.$row['nom'].",\n\n".$v['texte']);
     if(!empty($v['pdf'])){$pdf=base64_decode($v['pdf'],true);if($pdf===false||!str_starts_with($pdf,'%PDF-'))throw new \DomainException('Pièce jointe PDF invalide.');$email->attach($pdf,'compte-rendu.pdf','application/pdf');}
     $attempted=true;$this->mailer->send($email);
    }
   }catch(\Throwable $e){$state=$attempted&&!($e instanceof \DomainException)?'INDETERMINE':'ECHEC';$counts[$state==='ECHEC'?'echecs':'indetermines']++;$db->executeStatement('UPDATE public.reunion_message_v112 SET statut=?,traite_le=timezone(\'UTC\',now()) WHERE id=?',[$state,$row['id']]);$this->logger->error('Diffusion réunion V112 non confirmée',['message_id'=>$row['id'],'canal'=>$row['canal']]);continue;}
   // Après acceptation transport, un échec de sauvegarde ne doit pas renvoyer le message.
   $db->executeStatement("UPDATE public.reunion_message_v112 SET statut='ACCEPTE',reference_transport=?,traite_le=timezone('UTC',now()) WHERE id=?",[$reference,$row['id']]);$counts['acceptes']++;
  }return $counts;
 }
}
