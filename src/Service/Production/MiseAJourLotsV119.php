<?php
namespace App\Service\Production;
use App\Entity\Production\Lot;
use App\Repository\Production\LotRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;
final class MiseAJourLotsV119 {
 public function __construct(private EntityManagerInterface $em,private LotRepository $lots,private GestionLotService $gestion){}
 public static function champs(array $v):array {
  if(($v['confirmer_lots']??'')!=='oui')throw new \DomainException('Confirmez la mise à jour des lots sélectionnés.');
  $out=[];foreach(['poids_net_dispo','pn_th','pb_th','nb_sacs','qualite'] as $k){$x=$v['masse_'.$k]??'';if(!is_string($x))throw new \DomainException('Champ de mise à jour invalide.');if(trim($x)!=='')$out[$k]=trim($x);}
  if(!$out)throw new \DomainException('Renseignez au moins un champ à modifier.');return $out;
 }
 public function appliquer(array $ids,array $v,string $utilisateur):int {
  $champs=self::champs($v);$ids=array_values(array_unique($ids));if(!$ids||count($ids)>200)throw new \DomainException('Sélectionnez de 1 à 200 lots.');
  foreach($ids as $id)if(!is_string($id)||!Uuid::isValid($id))throw new \DomainException('Lot sélectionné invalide.');sort($ids);
  $db=$this->em->getConnection();$db->beginTransaction();
  try{foreach($ids as $id){$lot=$this->lots->find($id);if(!$lot instanceof Lot)throw new \DomainException('Un lot sélectionné est introuvable.');$this->em->refresh($lot,\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);
   if(!$lot->getCodeDossier()->isEmpty())throw new \DomainException('Lot '.$lot->getNumeroLot().' rattaché à un embarquement : aucune mise à jour de la sélection.');
   if(isset($champs['qualite'])){$nature=(new NatureLot())->natureProduit($lot->getCodeProduit());$q=$champs['qualite'];if(($nature===NatureLot::FEVE&&!in_array($q,['GRADE1','GRADE2','SOUS-GRADE'],true))||($nature===NatureLot::FINI&&!in_array($q,['C','NC'],true)))throw new \DomainException('Conformité incompatible avec le produit du lot '.$lot->getNumeroLot());}
   $d=['numero_lot'=>$lot->getNumeroLot(),'proprietaire'=>$lot->getCodeProprio(),'produit'=>$lot->getCodeProduit(),'magasin'=>$lot->getCodeMagasin(),'campagne_id'=>(string)($lot->getCampagne()?->getId()??''),'sous_campagne'=>$lot->getSousCampagne()??'','date_prod'=>$lot->getDateProd()?->format('Y-m-d')??'','pn_th'=>$lot->getPnTh(),'pb_th'=>$lot->getPbTht(),'nb_sacs'=>$lot->getNbSacs(),'poids_net_dispo'=>$lot->getPoidsNetDispo(),'qualite'=>$lot->getQualite()];
   $conserver=[];foreach(['pn_th'=>'setPnTh','pb_th'=>'setPbTht','nb_sacs'=>'setNbSacs','poids_net_dispo'=>'setPoidsNetDispo','qualite'=>'setQualite'] as $k=>$setter)if(!array_key_exists($k,$champs))$conserver[$setter]=$d[$k];
   $r=$this->gestion->enregistrer(array_replace($d,$champs),$lot,$utilisateur,$conserver);if(!$r['ok'])throw new \DomainException('Lot '.$lot->getNumeroLot().' : '.implode(' ',$r['erreurs']));
  }$db->commit();return count($ids);}catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();$this->em->clear();throw $e;}
 }
}
