<?php
namespace App\Entity\Notification;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name:'citrac_alerte_interne',schema:'public')]
#[ORM\UniqueConstraint(name:'uniq_alerte_interne',columns:['cle','user_id'])]
#[ORM\Index(name:'idx_alerte_user_date',columns:['user_id','cree_le'])]
#[ORM\Index(name:'idx_alerte_user_non_lue',columns:['user_id'],options:['where'=>'lu_le IS NULL'])]
final class AlerteInterne
{
 #[ORM\Id] #[ORM\Column(type:'uuid')] private Uuid $id;
 #[ORM\Column(length:120)] private string $cle;
 #[ORM\Column(name:'user_id',type:'uuid')] private Uuid $userId;
 #[ORM\Column(length:40)] private string $code;
 #[ORM\Column(length:255)] private string $titre;
 #[ORM\Column(name:'reference_id',length:80,nullable:true)] private ?string $referenceId;
 #[ORM\Column(name:'cree_le',type:'datetime_immutable')] private \DateTimeImmutable $creeLe;
 #[ORM\Column(name:'lu_le',type:'datetime_immutable',nullable:true)] private ?\DateTimeImmutable $luLe=null;
 public function __construct(string $code,string $event,Uuid $user,string $title,?string $ref=null) {
  $this->id=Uuid::v4();$this->cle=$code.'|'.hash('sha256',$event);$this->userId=$user;$this->code=$code;
  $this->titre=mb_substr($title,0,255);$this->referenceId=$ref;$this->creeLe=new \DateTimeImmutable('now',new \DateTimeZone('UTC'));
 }
}
