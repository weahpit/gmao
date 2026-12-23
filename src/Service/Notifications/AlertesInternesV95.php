<?php
namespace App\Service\Notifications;
use App\Entity\User;
use App\Entity\Notification\{AlerteInterne,RegleNotification};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;
use App\Service\Chat\NotificationPush;
final class AlertesInternesV95
{
 public function __construct(private EntityManagerInterface $em,private RoleHierarchyInterface $hierarchy,private NotificationPush $push){}
 public function programmer(string $code,string $event,string $title,?string $reference=null,?string $demandeur=null): array {
  $regle=$this->em->getRepository(RegleNotification::class)->findOneBy(['code'=>$code]);$configured=$regle?->getDestinataires()??[];
  $out=[];$pushUsers=[];$cle=$code.'|'.hash('sha256',$event);
  foreach($this->em->getRepository(User::class)->findAll() as $u){
   if(!$u->getId()||!$u->isActive()||$u->isBloque())continue;
   $roles=$this->hierarchy->getReachableRoleNames($u->getRoles());
   $dg=in_array('ROLE_DG',$roles,true);$pdr=in_array('ROLE_PDR',$roles,true);$admin=in_array('ROLE_ADMIN',$roles,true);
   $owner=$demandeur!==null&&strcasecmp($u->getUserIdentifier(),$demandeur)===0;
   $allowed=match(true){str_starts_with($code,'DA_')=>$dg||$pdr||$owner,
    str_starts_with($code,'BS_')=>$dg||$pdr,
    str_starts_with($code,'REU_')=>$admin||in_array((string)$u->getId(),$configured,true),
    default=>in_array((string)$u->getId(),$configured,true)};
   if(!$allowed)continue;
   if($this->em->getConnection()->fetchOne('SELECT id FROM public.citrac_alerte_interne WHERE cle=? AND user_id=?',[$cle,(string)$u->getId()]))continue;
   $alert=new AlerteInterne($code,$event,$u->getId(),$title,$reference);$this->em->persist($alert);$out[]=$alert;$pushUsers[]=$u;
  }
  if($pushUsers!==[]){try{$this->push->envoyer($pushUsers,'CITRAC · '.$title,$reference!==null&&$reference!==''?$title.' · '.$reference:$title,['type'=>'alerte','code'=>$code,'reference'=>(string)($reference??''),'titre'=>$title,'corps'=>$title]);}catch(\Throwable $e){}}
  return $out;
 }
}
