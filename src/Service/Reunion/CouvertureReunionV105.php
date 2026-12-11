<?php
namespace App\Service\Reunion;
use App\Entity\Reunion\Reunion;
final class CouvertureReunionV105 {
 /** Fragments conservant chaque caractère de l’objet, même sur plusieurs pages. */
 public static function pages(Reunion $r): array {
  $text=(string)($r->getObjet()??'');if($text==='')$text='Objet non renseigné.';
  $lines=[];$buffer='';$used=0.0;$limit=40.0;
  $chars=preg_split('//u',$text,-1,PREG_SPLIT_NO_EMPTY);if($chars===false)throw new \DomainException('L’objet de réunion n’est pas encodé en UTF-8.');
  foreach($chars as $c){if($c==="\n"){$buffer.=$c;$lines[]=$buffer;$buffer='';$used=0;continue;}$u=preg_match('/[ilI.,:;!\'| ]/u',$c)?0.38:(preg_match('/[MW@%#]/u',$c)?1.0:(preg_match('/[A-Z0-9]/u',$c)?0.78:0.70));if($buffer!==''&&$used+$u>$limit){$lines[]=$buffer;$buffer='';$used=0;}$buffer.=$c;$used+=$u;}
  if($buffer!=='')$lines[]=$buffer;$chunks=array_chunk($lines?:[''],4);$pages=[];
  foreach($chunks as $n=>$chunk)$pages[]=['couverture'=>true,'texte'=>implode('',$chunk),'suite'=>$n+1,'total'=>count($chunks)];return $pages;
 }
}
