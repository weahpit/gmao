<?php
namespace App\Service\Informatique;
use App\Entity\Informatique\{PlanLocalisation,ZonePlan,Materiel,Journal,JournalPlan};
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;
final class GestionPlans {
 public function __construct(private EntityManagerInterface $em,private AccesParc $acces,private \App\Service\Logistique\StockageDocumentsExport $stockage,private NumerotationInventaireV99 $numerotation) {}
 private function transaction(callable $op): mixed {
  $this->acces->exiger($this->acces->gestion());$db=$this->em->getConnection();$db->beginTransaction();
  try{$result=$op();$this->em->flush();$db->commit();return $result;}
  catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();if($this->em->isOpen())$this->em->clear();throw $e;}
 }
 public static function position(array $v,string $champ,bool $positif=false): int {
  $s=GestionParc::texte($v,$champ,10,true);$s=str_replace(',','.',$s);
  if(!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D',$s))throw new \DomainException('Position en pourcentage attendue, au plus deux décimales.');
  $n=(int)round((float)$s*100);if($n<($positif?1:0)||$n>10000)throw new \DomainException('Position comprise entre 0 et 100 %, taille strictement positive.');return $n;
 }
 private function unique(string $classe,string $code,?object $courant): void {
  $autre=$this->em->getRepository($classe)->findOneBy(['code'=>$code]);if($autre && (!$courant||(string)$autre->getId()!==(string)$courant->getId()))throw new \DomainException($classe===ZonePlan::class?'Doublon : identifiant du local '.$code.' déjà existant. Choisissez un autre code ou le mode LCL automatique.':'Doublon : le code du plan '.$code.' existe déjà.');
 }
 private function journal(string $action,string $ref,array $data): void { $this->em->persist(new JournalPlan($action,$ref,$data,$this->acces->auteur())); }
 private function synchroniser(ZonePlan $zone): void {
  $materials=$this->em->getRepository(Materiel::class)->findBy(['zonePlan'=>$zone],['id'=>'ASC']);
  foreach($materials as $m){$this->em->refresh($m,LockMode::PESSIMISTIC_WRITE);if((string)$m->getZonePlan()?->getId()!==(string)$zone->getId())continue;
   $nouveau=$zone->getLocalisationComplete();if(mb_strlen($nouveau)>255)throw new \DomainException('Localisation construite supérieure à 255 caractères. Raccourcissez le titre/secteur/local.');
   if($nouveau===$m->getLocalisation())continue;
   if($m->getEtat()==='REFORME')throw new \DomainException('Libellé utilisé par un matériel réformé : modification interdite pour conserver sa fiche verrouillée.');
   $ancien=$m->getLocalisation();$m->setLocalisation($nouveau)->setUpdatedAt(new \DateTimeImmutable());
   $this->em->persist((new Journal())->setMateriel($m)->setAction('PLAN_LIBELLE')->setAuteur($this->acces->auteur())->setDonnees(['avant'=>$ancien,'apres'=>$nouveau,'zone_id'=>(string)$zone->getId(),'motif'=>'Modification du référentiel des plans']));
  }
 }
 public function plan(?PlanLocalisation $plan,array $v,mixed $upload=null): PlanLocalisation {
  $code=mb_strtoupper(GestionParc::texte($v,'code',80,true));$titre=GestionParc::texte($v,'titre',255,true);$source=GestionParc::texte($v,'source',255);
  $w=GestionParc::entier(GestionParc::texte($v,'largeur',5,true),200,20000);$h=GestionParc::entier(GestionParc::texte($v,'hauteur',5,true),100,20000);
  $this->acces->exiger($this->acces->gestion());$fichier=null;$ancienFond=$plan?->getFondFichier();
  if($upload!==null){
   if(!$upload instanceof \Symfony\Component\HttpFoundation\File\UploadedFile || !$upload->isValid() || $upload->getSize()>5*1024*1024 || !in_array($upload->getMimeType(),['image/png','image/jpeg','image/webp'],true))throw new \DomainException('Fond de plan : image PNG, JPEG ou WEBP valide, 5 Mo maximum.');
   $dims=@getimagesize($upload->getPathname());if(!$dims || $dims[0]*$dims[1]>30000000)throw new \DomainException('Dimensions de l’image invalides ou supérieures à 30 millions de pixels.');
   $fichier=$this->stockage->enregistrer($upload);
  }
  try{$result=$this->transaction(function()use($plan,$v,$code,$titre,$source,$w,$h,$fichier,&$ancienFond){
   $new=$plan===null;if($plan)$this->em->refresh($plan,LockMode::PESSIMISTIC_WRITE);$ancienFond=$plan?->getFondFichier();$this->unique(PlanLocalisation::class,$code,$plan);
   $avant=$plan?['code'=>$plan->getCode(),'titre'=>$plan->getTitre(),'archive'=>$plan->isArchive()]:[];
   if(!$plan){$plan=new PlanLocalisation();$this->em->persist($plan);}
   if($fichier){$plan->setFondFichier($fichier['fichier'])->setContours('');}elseif(($v['retirer_fond']??'')==='1')$plan->setFondFichier(null)->setContours('');
   $plan->setCode($code)->setTitre($titre)->setSource($source?:'Saisie manuelle')->setLargeur($w)->setHauteur($h)->setArchive(($v['archive']??'')==='1');
   if(!$new && ($avant['titre']??'')!==$titre){$zones=$this->em->getRepository(ZonePlan::class)->findBy(['plan'=>$plan],['id'=>'ASC']);foreach($zones as $z){$this->em->lock($z,LockMode::PESSIMISTIC_WRITE);$this->synchroniser($z);}}
   $this->journal($new?'CREATION_PLAN':'MODIFICATION_PLAN',$code,['plan_id'=>(string)$plan->getId(),'avant'=>json_encode($avant,JSON_UNESCAPED_UNICODE),'titre'=>$titre,'archive'=>$plan->isArchive()?'oui':'non','fond'=>$plan->getFondFichier()??$plan->getContours(),'largeur'=>$w,'hauteur'=>$h]);return $plan;
  });}catch(\Throwable $e){if($fichier)$this->stockage->supprimer($fichier['fichier']);throw $e;}
  if($ancienFond && $ancienFond!==$result->getFondFichier())$this->stockage->supprimer($ancienFond);
  return $result;
 }
 public function zone(PlanLocalisation $plan,?ZonePlan $zone,array $v): ZonePlan {
  $auto=$zone===null && (($v['local_auto']??'')==='1' || trim((string)($v['code']??''))==='');$code=mb_strtoupper(GestionParc::texte($v,'code',80,!$auto));$libelle=GestionParc::texte($v,'libelle',255,true);$secteur=GestionParc::texte($v,'nouveau_secteur',255) ?: GestionParc::texte($v,'secteur',255);
  $x=self::position($v,'x');$y=self::position($v,'y');$w=self::position($v,'largeur',true);$h=self::position($v,'hauteur',true);
  if($x+$w>10000 || $y+$h>10000)throw new \DomainException('Le local dépasse les limites du plan.');
  return $this->transaction(function()use($plan,$zone,$code,$libelle,$secteur,$x,$y,$w,$h,$auto){
   if($auto)$code=$this->numerotation->proposer('LCL',true);
   $this->em->refresh($plan,LockMode::PESSIMISTIC_WRITE);if($plan->isArchive())throw new \DomainException('Réactivez le plan avant de modifier ses locaux.');
   $new=$zone===null;if($zone){$this->em->refresh($zone,LockMode::PESSIMISTIC_WRITE);if((string)$zone->getPlan()->getId()!==(string)$plan->getId())throw new \DomainException('Local étranger à ce plan.');}
   $this->unique(ZonePlan::class,$code,$zone);$ancien=$zone?$zone->getLocalisationComplete():'';
   if(!$zone){$zone=(new ZonePlan())->setPlan($plan);$this->em->persist($zone);}
   $zone->setCode($code)->setLibelle($libelle)->setSecteur($secteur)->setX($x)->setY($y)->setLargeur($w)->setHauteur($h);
   if(mb_strlen($zone->getLocalisationComplete())>255)throw new \DomainException('Titre, secteur et libellé combinés : 255 caractères maximum.');
   if(!$new && $ancien!==$zone->getLocalisationComplete())$this->synchroniser($zone);
   $this->journal($new?'CREATION_LOCAL':'MODIFICATION_LOCAL',$code,['zone_id'=>(string)$zone->getId(),'plan_id'=>(string)$plan->getId(),'avant'=>$ancien,'apres'=>$zone->getLocalisationComplete(),'rectangle'=>implode(',',[$x,$y,$w,$h])]);return $zone;
  });
 }
 public function deplacerRectangle(ZonePlan $zone,array $v): void {
  $x=self::position($v,'x');$y=self::position($v,'y');$w=isset($v['largeur'])?self::position($v,'largeur',true):null;$h=isset($v['hauteur'])?self::position($v,'hauteur',true):null;$attendu=GestionParc::texte($v,'rectangle_attendu',100,true);
  $this->transaction(function()use($zone,$x,$y,$w,$h,$attendu){
   $plan=$zone->getPlan();$this->em->refresh($plan,LockMode::PESSIMISTIC_WRITE);if($plan->isArchive())throw new \DomainException('Réactivez le plan avant de positionner ses locaux.');
   $this->em->refresh($zone,LockMode::PESSIMISTIC_WRITE);if((string)$zone->getPlan()->getId()!==(string)$plan->getId())throw new \DomainException('Le plan du local a changé : rechargez la page.');
   $avant=implode(',',[$zone->getX(),$zone->getY(),$zone->getLargeur(),$zone->getHauteur()]);
   if($attendu!==$avant)throw new \DomainException('La position ou la taille a été modifiée dans une autre session : rechargez la page avant de recommencer.');
   $w??=$zone->getLargeur();$h??=$zone->getHauteur();
   if($x+$w>10000 || $y+$h>10000)throw new \DomainException('Le local dépasse les limites du plan.');
   if($x===$zone->getX() && $y===$zone->getY() && $w===$zone->getLargeur() && $h===$zone->getHauteur())throw new \DomainException('Rectangle inchangé : déplacez ou redimensionnez le local avant d’enregistrer.');
   $zone->setX($x)->setY($y)->setLargeur($w)->setHauteur($h);
   $this->journal('POSITION_LOCAL',$zone->getCode(),['zone_id'=>(string)$zone->getId(),'plan_id'=>(string)$plan->getId(),'local'=>$zone->getLocalisationComplete(),'avant'=>$avant,'apres'=>implode(',',[$x,$y,$zone->getLargeur(),$zone->getHauteur()]),'motif'=>'Placement / redimensionnement graphique du rectangle, sans déplacement des matériels']);
  });
 }
 public function supprimerZone(ZonePlan $zone): void {
  $this->transaction(function()use($zone){$this->em->refresh($zone,LockMode::PESSIMISTIC_WRITE);
   if($this->em->getRepository(Materiel::class)->count(['zonePlan'=>$zone])>0)throw new \DomainException('Ce local est utilisé par des matériels : déplacez-les avant suppression.');
   $this->journal('SUPPRESSION_LOCAL',$zone->getCode(),['zone_id'=>(string)$zone->getId(),'libelle'=>$zone->getLocalisationComplete()]);$this->em->remove($zone);
  });
 }
 public function supprimerPlan(PlanLocalisation $plan): void {
  $ancienFond=$plan->getFondFichier();$this->transaction(function()use($plan,&$ancienFond){$this->em->refresh($plan,LockMode::PESSIMISTIC_WRITE);$ancienFond=$plan->getFondFichier();$zones=$this->em->getRepository(ZonePlan::class)->findBy(['plan'=>$plan],['id'=>'ASC']);
   foreach($zones as $z){$this->em->lock($z,LockMode::PESSIMISTIC_WRITE);if($this->em->getRepository(Materiel::class)->count(['zonePlan'=>$z])>0)throw new \DomainException('Plan utilisé par des matériels : archivez-le ou déplacez les matériels avant suppression.');}
   $this->journal('SUPPRESSION_PLAN',$plan->getCode(),['plan_id'=>(string)$plan->getId(),'titre'=>$plan->getTitre(),'locaux_supprimes'=>count($zones)]);
   foreach($zones as $z)$this->em->remove($z);$this->em->flush();$this->em->remove($plan);
  });if($ancienFond)$this->stockage->supprimer($ancienFond);
 }
}
