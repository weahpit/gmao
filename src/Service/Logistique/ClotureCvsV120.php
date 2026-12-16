<?php
namespace App\Service\Logistique;
use App\Entity\Logistique\{CvDeblocage,CvExecution,Dossier,FormuleExport};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/** Clôture : le CV sort des listes de travail, l’historique et les rapports restent intacts. */
final class ClotureCvsV120 {
 public function __construct(private EntityManagerInterface $em,private ReglesCvs $cvs) {}

 public static function motif(mixed $v):?string {
  if($v===null||!is_string($v))throw new \InvalidArgumentException('Motif de clôture invalide.');
  $v=trim(preg_replace('/\s+/u',' ',$v)??'');
  if(mb_strlen($v)>255)throw new \InvalidArgumentException('Motif limité à 255 caractères.');
  return $v===''?null:$v;
 }
 public function estClotureDeblocage(CvDeblocage $cv):bool { return $cv->getClotureLe()!==null; }
 public function estClotureExecution(CvExecution $cv):bool { return $cv->getClotureLe()!==null || $cv->getCodeCvDeblocage()?->getClotureLe()!==null; }

 private function dossiersOuverts(string $id,string $numero):array {
  return $this->em->createQueryBuilder()->select('d.numero_ot')->from(Dossier::class,'d')
   ->where('(LOWER(d.cv_execution) = :id OR LOWER(d.cv_execution) = :numero)')
   ->andWhere('d.cloture IS NULL OR d.cloture = false')->setParameter('id',mb_strtolower($id))->setParameter('numero',mb_strtolower($numero))
   ->orderBy('d.numero_ot','ASC')->setMaxResults(6)->getQuery()->getSingleColumnResult();
 }
 private function fermer(object $cv,string $utilisateur,?string $motif):void {
  $cv->setClotureLe(new \DateTimeImmutable())->setCloturePar(mb_substr(trim($utilisateur),0,180))->setMotifCloture($motif);
 }
 private function rouvrir(object $cv):void { $cv->setClotureLe(null)->setCloturePar(null)->setMotifCloture(null); }

 public function cloturerDeblocage(CvDeblocage $cv,string $utilisateur,?string $motif):void {
  $motif=self::motif($motif);
  if($this->estClotureDeblocage($cv))throw new \DomainException('Ce CV de déblocage est déjà clôturé.');
  $bilan=$this->cvs->bilanDeblocage($cv);
  if($bilan['restant']<0)throw new \DomainException('Solde négatif : régularisez les exécutions avant de clôturer.');
  $bloques=[];foreach($cv->getCvExecutions() as $e){foreach($this->dossiersOuverts((string)$e->getId(),(string)$e->getNumeroCvExecution()) as $ot)$bloques[$ot]=$ot;}
  if($bloques)throw new \DomainException('Clôture refusée : dossier(s) encore ouvert(s) '.implode(', ',array_slice(array_values($bloques),0,6)).'.');
  $this->em->wrapInTransaction(function()use($cv,$utilisateur,$motif):void{$this->em->refresh($cv,LockMode::PESSIMISTIC_WRITE);if($this->estClotureDeblocage($cv))throw new \DomainException('CV déjà clôturé.');$this->fermer($cv,$utilisateur,$motif);});
 }
 public function cloturerExecution(CvExecution $cv,string $utilisateur,?string $motif):void {
  $motif=self::motif($motif);
  if($this->estClotureExecution($cv))throw new \DomainException('Ce CV d’exécution est déjà clôturé ou son déblocage l’est.');
  $bilan=$this->cvs->bilanExecution($cv);
  if($bilan['restant']<0)throw new \DomainException('Solde négatif : régularisez les formules avant de clôturer.');
  $ot=$this->dossiersOuverts((string)$cv->getId(),(string)$cv->getNumeroCvExecution());
  if($ot)throw new \DomainException('Clôture refusée : dossier(s) encore ouvert(s) '.implode(', ',array_slice($ot,0,6)).'.');
  $this->em->wrapInTransaction(function()use($cv,$utilisateur,$motif):void{$this->em->refresh($cv,LockMode::PESSIMISTIC_WRITE);if($this->estClotureExecution($cv))throw new \DomainException('CV déjà clôturé.');$this->fermer($cv,$utilisateur,$motif);});
 }
 public function rouvrirDeblocage(CvDeblocage $cv):void {
  if(!$this->estClotureDeblocage($cv))throw new \DomainException('Ce CV de déblocage n’est pas clôturé.');
  $this->em->wrapInTransaction(function()use($cv):void{$this->em->refresh($cv,LockMode::PESSIMISTIC_WRITE);$this->rouvrir($cv);});
 }
 public function rouvrirExecution(CvExecution $cv):void {
  if($cv->getClotureLe()===null)throw new \DomainException($this->estClotureExecution($cv)?'Réouvrez d’abord le CV de déblocage parent.':'Ce CV d’exécution n’est pas clôturé.');
  $this->em->wrapInTransaction(function()use($cv):void{$this->em->refresh($cv,LockMode::PESSIMISTIC_WRITE);$this->rouvrir($cv);});
 }

 /** Critère commun : un CV disponible est ouvert et conserve un solde positif. */
 public function deblocagesVisibles(bool $clotures=false):array {
  $qb=$this->em->createQueryBuilder()->select('d')->from(CvDeblocage::class,'d')->orderBy('d.numero_cv','ASC');
  if(!$clotures)$qb->andWhere('d.clotureLe IS NULL');
  $out=[];foreach($qb->getQuery()->getResult() as $d){if($clotures||$this->cvs->bilanDeblocage($d)['restant']>0)$out[]=$d;}
  return $out;
 }
 public function executionsVisibles(bool $clotures=false):array {
  $qb=$this->em->createQueryBuilder()->select('e','d')->from(CvExecution::class,'e')->leftJoin('e.code_cv_deblocage','d')->orderBy('e.numero_cv_execution','ASC');
  if(!$clotures)$qb->andWhere('e.clotureLe IS NULL')->andWhere('d.clotureLe IS NULL');
  $out=[];foreach($qb->getQuery()->getResult() as $e){if($clotures||$this->cvs->bilanExecution($e)['restant']>0)$out[]=$e;}
  return $out;
 }
 public function executionsDisponibles(?\App\Entity\Logistique\Proprietaire $proprietaire=null):array {
  $qb=$this->em->createQueryBuilder()->select('e','d')->from(CvExecution::class,'e')->join('e.code_cv_deblocage','d')
   ->where('e.clotureLe IS NULL')->andWhere('d.clotureLe IS NULL')->orderBy('e.numero_cv_execution','ASC');
  if($proprietaire)$qb->andWhere('d.code_proprietaire = :p')->setParameter('p',$proprietaire);
  return array_values(array_filter($qb->getQuery()->getResult(),fn(CvExecution $e):bool=>$this->cvs->bilanExecution($e)['restant']>0));
 }
 public function formulesDisponibles():array {
  $out=[];foreach($this->em->getRepository(FormuleExport::class)->findBy([],['numero'=>'ASC']) as $f){$e=$f->getExecution();if(!$e||$this->estClotureExecution($e))continue;$out[]=$f;}
  return $out;
 }
}
