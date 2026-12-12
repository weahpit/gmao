<?php
namespace App\Service\Reunion;
use App\Entity\Reunion\Reunion;
use App\Entity\Reunion\ParticipantReunion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
/** Ne publie ni contacts, ni signatures, ni jetons personnels. */
final class ConsultationParticipantsV104 {
 public function __construct(private EntityManagerInterface $em,private RequestStack $requests){}
 public function enregistrer(Reunion $r,ParticipantReunion $p): void {
  $this->requests->getSession()->set('reunion_participant_v104_'.(string)$r->getId(),(string)$p->getId());
 }
 public function inscrit(Reunion $r): bool {
  $request=$this->requests->getCurrentRequest();if(!$request||!$request->hasSession())return false;
  $id=$request->getSession()->get('reunion_participant_v104_'.(string)$r->getId());if(!is_string($id)||!\Symfony\Component\Uid\Uuid::isValid($id))return false;
  return $this->em->getRepository(ParticipantReunion::class)->findOneBy(['id'=>$id,'reunion'=>$r])!==null;
 }
 public function liste(Reunion $r): array {
  $db=$this->em->getConnection();$invitations=[];
  if($db->fetchOne("SELECT to_regclass('public.reunion_invitation_rubriques')")){
   foreach($db->fetchAllAssociative('SELECT email,lignes FROM public.reunion_invitation_rubriques WHERE reunion_id=?',[(string)$r->getId()]) as $row){$lignes=json_decode($row['lignes'],true,512,JSON_THROW_ON_ERROR);$invitations[mb_strtolower(trim($row['email']))]=is_array($lignes)?$lignes:[];}
  }
  $result=[];foreach($this->em->getRepository(ParticipantReunion::class)->findParReunion($r) as $p){
   $lignes=[];foreach($invitations[mb_strtolower(trim((string)$p->getEmail()))]??[] as $ligne)$lignes[]=['rubrique'=>(string)($ligne['rubrique']??''),'valeur'=>(string)($ligne['valeur']??''),'observation'=>(string)($ligne['observation']??''),'additif'=>(string)($ligne['additif']??'')];
   $result[]=['nom'=>$p->getNomComplet(),'structure'=>$p->getStructure(),'externe'=>$p->isExterne(),'service'=>$p->getService(),'arrivee'=>$p->getInstantArrivee(),'retard'=>$p->getRetardMinutes(),'lignes'=>$lignes];
  }return $result;
 }
}
