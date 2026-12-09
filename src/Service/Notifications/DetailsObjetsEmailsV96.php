<?php
namespace App\Service\Notifications;
use App\Entity\{DemandeAchat,BonSortie,Equipement};
use App\Entity\Stock\{SortieStock,InitialisationStock};
use App\Entity\Reunion\Reunion;
use App\Entity\Logistique\Dossier;
/** Instantané métier à la programmation ; aucune introspection de secrets ou de documents privés. */
final class DetailsObjetsEmailsV96
{
 private static function texte(mixed $v): string {
  if($v===null||$v==='')return 'Non renseigné';
  if($v instanceof \DateTimeInterface)return \DateTimeImmutable::createFromInterface($v)->setTimezone(new \DateTimeZone('Africa/Abidjan'))->format('d/m/Y H:i').' (Abidjan)';
  if(is_bool($v))return $v?'Oui':'Non';
  if(is_int($v)||is_float($v))return rtrim(rtrim(number_format((float)$v,6,',',' '),'0'),',');
  if(is_scalar($v))return (string)$v;
  if(is_object($v)){
   foreach(['getLibelle','getNom','getNomNavire','getNomEquipement','getNumeroCvExecution','getNumero','getRaisonSociale','getId'] as $method)
    if(method_exists($v,$method)){ $s=$v->$method();if($s!==null&&$s!=='')return (string)$s; }
  }
  return 'Non renseigné';
 }
 private static function champs(object $o,array $map): string {
  $lines=[];foreach($map as $label=>$method)if(method_exists($o,$method))$lines[]=$label.' : '.self::texte($o->$method());
  return implode("\n",$lines);
 }
 private static function lignes(array $rows,bool $da,bool $decisionFinale=false): string {
  if(!$rows)return 'Articles : aucune ligne enregistrée.';
  $out=['ARTICLES ET QUANTITÉS ('.count($rows).' ligne(s))'];$i=0;
  foreach($rows as $row){++$i;if(!is_array($row)){$out[]=$i.'. Ligne ancienne non structurée : '.self::texte($row);continue;}
   $out[]=$i.'. '.self::texte($row['designation']??$row['libelle']??$row['article']??null);
   $map=['Code / référence'=>['code','reference'],'Quantité demandée'=>['quantite','qte','quantite_demandee'],'Unité'=>['unite','unit']];
   if($da)$map+=['Quantité '.($decisionFinale?'validée':'proposée à validation')=>['quantite_validee'],'Stock au moment de la demande'=>['qte_stock'],'Disponible'=>['disponible'],'Ligne '.($decisionFinale?'retenue':'proposée')=>['valide'],'À commander'=>['a_commander']];
   else {$map['Quantité sortie']=$map['Quantité demandée'];unset($map['Quantité demandée']);$map+=['Stock avant'=>['stock_avant'],'Stock après'=>['stock_apres']];}
   $map+=['Observation / mention'=>['observation','mention']];
   foreach($map as $label=>$keys){$found=false;foreach($keys as $key)if(array_key_exists($key,$row)){$out[]='   '.$label.' : '.self::texte($row[$key]);$found=true;break;}
    if(!$found&&in_array($label,['Code / référence','Quantité demandée','Quantité sortie','Unité'],true))$out[]='   '.$label.' : Non renseigné';
   }
  }
  return implode("\n",$out);
 }
 public static function rendre(object $o): string {
  if($o instanceof DemandeAchat){
   $info=self::champs($o,['Référence'=>'getNumero','Demandeur'=>'getDemandeur','Service'=>'getService','Motif'=>'getMotif','État actuel'=>'getStatutLabel','Créée le'=>'getCreatedAt','Créée par'=>'getCreatedBy','Enregistrée par'=>'getEnregistrePar','Soumise le'=>'getSoumiseAt','Validée le'=>'getValideAt','Validée par'=>'getValidePar','Commentaire DG'=>'getCommentaireDg','Type de traitement'=>'getTypeTraitement','Fournisseur'=>'getFournisseurNom','Commande le'=>'getCommandeAt','Servie le'=>'getServieAt','Servie par'=>'getServiePar','Bon de sortie'=>'getBonSortieRef']);
   if(!$o->getService())$info.="\nService rattaché : ".self::texte($o->getCodeService());
   if(!$o->getFournisseurNom())$info.="\nFournisseur rattaché : ".self::texte($o->getFournisseur());
   return $info."\n\n".self::lignes($o->getLignes()??[],true,$o->getValideAt()!==null);
  }
  if($o instanceof BonSortie)return self::champs($o,['Référence'=>'getReference','Demandeur'=>'getDemandeur','Service'=>'getService','Établi par'=>'getEtabliPar','État actuel'=>'getStatutLabel','Créé le'=>'getCreatedAt','Créé par'=>'getCreatedBy','Signé par'=>'getSignePar','Signé le'=>'getSigneAt','Validé par'=>'getValidePar','Validé le'=>'getValideAt','Poste de contrôle'=>'getPosteControle','Clôturé par'=>'getCloturePar','Clôturé le'=>'getClotureAt','Refusé par'=>'getRefusPar','Refusé le'=>'getRefusAt','Motif du refus'=>'getRefusMotif'])."\n\n".self::lignes($o->getLignes()??[],false);
  if($o instanceof Equipement)return self::champs($o,['Article'=>'getNom','Code'=>'getCode','Référence / modèle'=>'getModele','Famille / type'=>'getCodeEquipementType','Stock enregistré'=>'getQte','Seuil'=>'getSeuil']);
  if($o instanceof SortieStock)return self::champs($o,['Référence'=>'getReference','Rubrique'=>'getRubrique','Nature'=>'getNature','Quantité'=>'getQuantite','Unité'=>'getUnite','Agent'=>'getAgentLibelle','Service'=>'getServiceLibelle','Emplacement'=>'getEmplacementLibelle','Motif'=>'getMotif','Date de sortie'=>'getDateSortie','Créé le'=>'getCreatedAt','État'=>'getStatutLibelle','Signé par'=>'getSignePar','Signé le'=>'getSigneAt','Observation de signature'=>'getObservationSignature','Clôturé par'=>'getCloturePar','Clôturé le'=>'getClotureAt','Poste de contrôle'=>'getPosteControle','Motif de refus'=>'getRefusMotif']);
  if($o instanceof InitialisationStock)return self::champs($o,['Rubrique'=>'getRubrique','Nature'=>'getNature','Quantité inventoriée'=>'getQuantite','Unité'=>'getUnite','Date inventaire'=>'getDateInventaire','Stock théorique'=>'getStockTheorique','Écart'=>'getEcart','Observation'=>'getObservation','Auteur'=>'getAuteurLibelle','Créé le'=>'getCreatedAt']);
  if($o instanceof Reunion)return self::champs($o,['Titre'=>'getTitre','Objet / ordre du jour'=>'getObjet','Lieu'=>'getLieu','Début'=>'getDateDebut','Fin prévue'=>'getDateFin','État'=>'getStatut','Créée le'=>'getCreatedAt','Clôturée le'=>'getClotureeLe','Participants enregistrés'=>'getNombreParticipants']);
  if($o instanceof Dossier)return self::champs($o,['OT'=>'getNumeroOt','Date OT'=>'getDateOt','Client'=>'getClient','Propriétaire'=>'getProprietaire','Produit'=>'getProduit','Destination'=>'getDestination','Tonnage'=>'getTonnage','Conteneurs'=>'getNbTc','Navire'=>'getCodeNavire','Booking'=>'getBooking','ETA'=>'getEta','Empotage'=>'getDateEmpotage','Relevage'=>'getDateRelevage','Embarquement'=>'getDateEmbarquement','BL'=>'getNumeroBl','Date BL'=>'getDateBl','Remise documents'=>'getRemiseDoc','CV déblocage'=>'getCvDeblocage','CV exécution'=>'getCvExecution','Campagne'=>'getCampagne','Sous-campagne'=>'getSousCampagne','Créé par'=>'getCreatedBy','Créé le'=>'getCreatedAt']);
  return '';
 }
}
