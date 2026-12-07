<?php
namespace App\Service\Reclamation;
use App\Entity\Reclamation\{Message,CompteClient};
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
final class NotificationsMessages
{
 public function __construct(private EntityManagerInterface $em) {}
 public static function environnement(string $nom): string { return (string)($_ENV[$nom]??$_SERVER[$nom]??(getenv($nom)?:'')); }
 public static function destinataires(array $adresses,?string $auteur): array {
  $auteur=strtolower(trim($auteur??''));$result=[];
  foreach($adresses as $a){$a=strtolower(trim((string)$a));if($a!==$auteur && filter_var($a,FILTER_VALIDATE_EMAIL))$result[$a]=$a;}
  return array_values($result);
 }
 public function programmer(Message $message,?string $auteur): void {
  $db=$this->em->getConnection();if(!$db->isTransactionActive())throw new \LogicException('Notification hors transaction.');
  $adresses=[];$ticket=$message->getTicket();
  if(!$message->isInterne())foreach($this->em->getRepository(CompteClient::class)->findBy(['client'=>$ticket->getClient(),'actif'=>true]) as $c)$adresses[]=$c->getEmail();
  foreach($this->em->getRepository(User::class)->findBy(['active'=>true]) as $u)if(!$u->isBloque()&&array_intersect(GestionReclamations::ROLES,$u->getRoles()))$adresses[]=$u->getEmail();
  $adresses=array_merge($adresses,preg_split('/[,;\s]+/',self::environnement('RECLAMATIONS_NOTIFY_TO'),-1,PREG_SPLIT_NO_EMPTY));
  $sujet=mb_substr('CITRAC — '.$ticket->getNumero().' — Nouveau message',0,255);
  // No attachment or message contents in mail: private documents stay in the authenticated portal.
  $contenu="Un nouveau message est disponible pour le ticket ".$ticket->getNumero()." (OT ".$ticket->getDossier()->getNumeroOt().").\nA new message is available. Sign in to your CITRAC portal.\n";
  foreach(self::destinataires($adresses,$auteur) as $email)$db->executeStatement('INSERT INTO public.reclamation_mail_v86(message_id,destinataire,sujet,contenu) VALUES (?,?,?,?) ON CONFLICT(message_id,destinataire) DO NOTHING',[(string)$message->getId(),$email,$sujet,$contenu]);
 }
}
