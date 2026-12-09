<?php
namespace App\Entity\Notification;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name:'citrac_activite',schema:'public')]
#[ORM\Index(name:'idx_activite_date',columns:['cree_le'])]
final class ActiviteCitrac
{
 #[ORM\Id] #[ORM\Column(type:'uuid')] private Uuid $id;
 #[ORM\Column(name:'cree_le',type:'datetime_immutable')] private \DateTimeImmutable $creeLe;
 #[ORM\Column(length:80)] private string $module;
 #[ORM\Column(length:100)] private string $entite;
 #[ORM\Column(name:'reference_id',length:80)] private string $referenceId;
 #[ORM\Column(length:20)] private string $action;
 #[ORM\Column(length:180)] private string $acteur;
 #[ORM\Column(type:'json')] private array $details;
 public function __construct(string $module,string $entity,string $id,string $action,string $actor,array $details){
  $this->id=Uuid::v4();$this->creeLe=new \DateTimeImmutable('now',new \DateTimeZone('UTC'));
  $this->module=$module;$this->entite=$entity;$this->referenceId=$id;$this->action=$action;$this->acteur=mb_substr($actor,0,180);$this->details=$details;
 }
}
