<?php
namespace App\EventListener;
use App\Entity\{DemandeAchat,BonSortie};
use App\Entity\Reunion\Reunion;
use App\Entity\Notification\{ActiviteCitrac,AlerteInterne};
use App\Service\Notifications\AlertesInternesV95;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\SecurityBundle\Security;
#[AsDoctrineListener(event:Events::onFlush)]
final class ActivitesEtAlertesV95Listener
{
 public function __construct(private Security $security,private AlertesInternesV95 $alerts){}
 private function module(string $class): ?string {
  if(str_contains($class,'\\Entity\\Notification\\')||str_contains($class,'\\Entity\\Chat\\')||str_ends_with($class,'\\Notification'))return null;
  $parts=explode('\\',$class);$name=end($parts);
  if(in_array($name,['DeviceToken','PreferenceGadget','Widget','CAppTdb','Customization'],true))return null;
  return match(true){str_contains($class,'\\Stock\\')=>'Stocks et cacao',str_contains($class,'\\Production\\')=>'Production',str_contains($class,'\\Logistique\\')=>'Logistique et embarquements',str_contains($class,'\\Rh\\')=>'Ressources humaines (données sensibles masquées)',str_contains($class,'\\Reunion\\')=>'Réunions',str_contains($class,'\\Courrier\\')=>'Courriers',str_contains($class,'\\Reclamation\\')=>'Réclamations',str_contains($class,'\\Informatique\\')=>'Parc informatique',str_contains($class,'\\Visite\\')=>'Visites',in_array($name,['DemandeAchat','BonSortie','MouvementEquipement','Equipement','EquipementType'],true)=>'Achats et PDR',default=>'Administration et maintenance'};
 }
 private function value(mixed $v): mixed {
  if($v instanceof \DateTimeInterface)return $v->format('Y-m-d H:i:s');
  if(is_bool($v)||is_int($v)||is_float($v)||$v===null)return $v;
  if(is_string($v))return mb_substr($v,0,500);
  if(is_object($v)&&method_exists($v,'getId'))return ['id'=>(string)$v->getId()];
  return '[contenu détaillé non exporté]';
 }
 public function onFlush(OnFlushEventArgs $event): void {
  $em=$event->getObjectManager();$u=$em->getUnitOfWork();$actor=$this->security->getUser()?->getUserIdentifier()??'Automatisation';
  foreach(['CREATION'=>$u->getScheduledEntityInsertions(),'MODIFICATION'=>$u->getScheduledEntityUpdates(),'SUPPRESSION'=>$u->getScheduledEntityDeletions()] as $action=>$entities)foreach($entities as $entity){
   $meta=$em->getClassMetadata(get_class($entity));$class=$meta->getName();$module=$this->module($class);if($module===null)continue;
   $changes=$u->getEntityChangeSet($entity);$details=[];
   // Liste positive : ne jamais journaliser mots de passe, jetons, corps de messages, santé ou salaires.
   $fields=['numero','reference','numero_ot','booking','numero_bl','nom','libelle','titre','statut','etat','active','bloque','roles','quantite','qte','value','type_mvt','stock_avant','stock_apres','poids','tonnage','pn_th','date_operation','dateSortie','dateInventaire','dateDebut','dateFin','date_production','code_equipement','code_service','code_dossier','campagne','sous_campagne'];
   if(str_contains($class,'\\Rh\\'))$fields=['statut','etat','code_service'];
   foreach($changes as $key=>$pair)if(in_array($key,$fields,true))$details[$key]=['avant'=>$this->value($pair[0]),'apres'=>$this->value($pair[1])];
   if($action==='SUPPRESSION')foreach($fields as $key)if($meta->hasField($key))$details[$key]=['avant'=>$this->value($meta->getFieldValue($entity,$key)),'apres'=>null];
   $id=method_exists($entity,'getId')?(string)$entity->getId():'';if($id==='')$id='en attente d’identifiant';
   $log=new ActiviteCitrac($module,substr(strrchr($class,'\\'),1),$id,$action,$actor,$details);$em->persist($log);$u->computeChangeSet($em->getClassMetadata(ActiviteCitrac::class),$log);
   $code=null;$title='';$owner=null;
   if($entity instanceof DemandeAchat){
    $owner=$entity->getCreatedBy()??$entity->getDemandeur();
    if($action==='CREATION'){$code='DA_CREATION';$title='Nouvelle demande d’achat '.$entity->getNumero();}
    elseif(isset($changes['statut'])){$code='DA_VALIDATION';$title='Demande '.$entity->getNumero().' : '.$entity->getStatutLabel();}
   }
   if($entity instanceof BonSortie){if($action==='CREATION'){$code='BS_CREATION';$title='Nouveau bon de sortie '.$entity->getReference();}elseif(isset($changes['statut'])){$code=$entity->getStatut()===BonSortie::STATUT_CLOTURE?'BS_CLOTURE':'BS_VALIDATION';$title='Bon '.$entity->getReference().' : '.$entity->getStatut();}}
   if($entity instanceof Reunion){if($action==='CREATION'){$code='REU_INVITATION';$title='Nouvelle réunion : '.$entity->getTitre();}elseif(isset($changes['statut'])||isset($changes['compteRendu'])){$code='REU_COMPTE_RENDU';$title='Réunion mise à jour : '.$entity->getTitre();}}
   if($code!==null&&$action!=='SUPPRESSION')foreach($this->alerts->programmer($code,$id.'|'.$action.'|'.bin2hex(random_bytes(12)),$title,$id,$owner) as $alert)$u->computeChangeSet($em->getClassMetadata(AlerteInterne::class),$alert);
  }
 }
}
