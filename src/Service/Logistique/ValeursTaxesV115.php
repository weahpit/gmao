<?php
namespace App\Service\Logistique;
use App\Entity\Logistique\{Proprietaire,SuiviEmbarquement};
use App\Entity\Production\Produit;
use App\Service\Production\NatureLot;
final class ValeursTaxesV115 {
 public static function bvApplicable(?Proprietaire $p,?Produit $produit):bool {
  $nom=preg_replace('/[^A-Z0-9]/','',mb_strtoupper((string)$p?->getDenomination()));
  return $nom==='IVCAO' && (new NatureLot())->natureProduit($produit)===NatureLot::FEVE;
 }
 public static function monnaie(mixed $v,string $champ):?string {
  if($v===null||$v==='')return null;
  if(!is_scalar($v)||is_bool($v))throw new \InvalidArgumentException($champ.' : montant invalide.');
  $t=str_replace([' ',"\u{00A0}","\u{202F}",','],['','','','.'],trim((string)$v));
  if($t==='')return null;
  if(!preg_match('/^([0-9]{1,14})(?:\.([0-9]{1,2}))?$/D',$t,$m))throw new \InvalidArgumentException($champ.' : montant positif ou nul, 14 chiffres et 2 décimales maximum.');
  return (ltrim($m[1],'0')?:'0').'.'.str_pad($m[2]??'',2,'0');
 }
 public static function appliquer(SuiviEmbarquement $s,array $d,Proprietaire $p,Produit $produit):void {
  foreach(['dus'=>'setDus','autres_taxes'=>'setAutresTaxes'] as $k=>$setter)if(array_key_exists($k,$d))$s->$setter(self::monnaie($d[$k],$k==='dus'?'DUS':'Parafiscalité'));
  $applicable=self::bvApplicable($p,$produit);
  if(!$applicable){
   foreach(['date_obtention_bv','date_peremption_bv'] as $k)if(isset($d[$k])&&$d[$k]!=='')throw new \InvalidArgumentException('Les dates BV sont réservées aux exports de fèves IVCAO.');
   $s->setDateObtentionBv(null)->setDatePeremptionBv(null);return;
  }
  foreach(['date_obtention_bv'=>'setDateObtentionBv','date_peremption_bv'=>'setDatePeremptionBv'] as $k=>$setter){
   if(!array_key_exists($k,$d))continue;$v=$d[$k];
   if(!is_string($v))throw new \InvalidArgumentException('Date BV invalide.');
   $date=$v!==''?\DateTimeImmutable::createFromFormat('!Y-m-d',$v):null;
   if($v!==''&&(!$date||$date->format('Y-m-d')!==$v))throw new \InvalidArgumentException('Date BV invalide : '.$k);
   $s->$setter($date?:null);
  }
  if($s->getDateObtentionBv()&&$s->getDatePeremptionBv()&&$s->getDatePeremptionBv()<$s->getDateObtentionBv())throw new \InvalidArgumentException('La péremption BV ne peut pas précéder son obtention.');
 }
}
