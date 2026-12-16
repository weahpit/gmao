<?php
namespace App\Service\Administration;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;
final class NomsJournalV119 {
 public function __construct(private EntityManagerInterface $em){}
 public function enrichir(array $lignes):array {
  $users=[];$tables=[];$cache=[];
  foreach($this->em->getRepository(\App\Entity\User::class)->findAll() as $u)$users[(string)$u->getId()]=trim($u->getNom().' '.$u->getPrenoms())?:'Utilisateur';
  foreach($this->em->getMetadataFactory()->getAllMetadata() as $m){$table=trim($m->getTableName(),'`"');$tables[($m->getSchemaName()?:'public').'.'.$table]=$m->getName();}
  foreach($lignes as &$l){$acteur=(string)$l['acteur'];$id=preg_replace('/^Utilisateur\s+/u','',$acteur);$l['auteur_nom']=$users[$id]??$acteur;$l['objet_nom']=$l['entite'];
   if(!preg_match('/rh_|reclamation|message|chat|presence|reunion_participant|user$/i',$l['entite'])){
    foreach(['numero_lot','numero_ot','numero','libelle','denomination','titre','code'] as $k){$d=$l['details'][$k]??[];$x=$d['apres']??$d['avant']??null;if(is_string($x)&&$x!==''&&!str_contains($x,'masqu')){$l['objet_nom']=$x;break;}}
    $key=$l['entite'].'|'.$l['reference_id'];
    if($l['objet_nom']===$l['entite']&&isset($tables[$l['entite']])&&Uuid::isValid((string)$l['reference_id'])){
     if(!array_key_exists($key,$cache)){$o=$this->em->find($tables[$l['entite']],$l['reference_id']);$cache[$key]=null;if($o)foreach(['getNumeroLot','getNumeroOt','getLibelle','getDenomination','getTitre','getCode'] as $method)if(method_exists($o,$method)){$x=$o->$method();if(is_scalar($x)&&trim((string)$x)!==''){$cache[$key]=(string)$x;break;}}}
     $l['objet_nom']=$cache[$key]??$l['entite'].' — objet supprimé ou sans libellé';
    }
   }
  }unset($l);return $lignes;
 }
}
