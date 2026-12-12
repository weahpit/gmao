<?php
namespace App\Service\Rh;
use App\Entity\Rh\{ReferenceRhV114,DocumentRh};
use Doctrine\ORM\EntityManagerInterface;
final class ReferentielsRhV114 {
 public function __construct(private EntityManagerInterface $em){}
 public function liste(string $famille):array {
  $this->famille($famille);$r=[];
  foreach($this->em->getRepository(ReferenceRhV114::class)->findBy(['famille'=>$famille],['libelle'=>'ASC']) as $v)$r[$v->getCode()]=$v->getLibelle();
  return $r;
 }
 public function types():array{return DocumentRh::TYPES+$this->liste('piece');}
 public function ajouter(string $famille,string $libelle):ReferenceRhV114 {
  $this->famille($famille);$libelle=trim($libelle);
  if($libelle===''||mb_strlen($libelle)>120||preg_match('/[\x00-\x1F\x7F]/u',$libelle))throw new \InvalidArgumentException('Libellé obligatoire, 120 caractères maximum, sans caractères de contrôle.');
  if($famille==='structure'&&in_array(mb_strtoupper($libelle),['CITRAC','IVCAO','AUTRES'],true))throw new \InvalidArgumentException('Cette structure est déjà un choix principal.');
  foreach($famille==='piece'?DocumentRh::TYPES:[] as $v)if(mb_strtolower($v)===mb_strtolower($libelle))throw new \InvalidArgumentException('Ce type de pièce existe déjà.');
  foreach($this->em->getRepository(ReferenceRhV114::class)->findBy(['famille'=>$famille]) as $v)if(mb_strtolower($v->getLibelle())===mb_strtolower($libelle))return $v;
  $v=new ReferenceRhV114('V114_'.bin2hex(random_bytes(12)),$famille,$libelle);$this->em->persist($v);return $v;
 }
 private function famille(string $v):void {if(!in_array($v,['structure','piece'],true))throw new \InvalidArgumentException('Référentiel invalide.');}
}
