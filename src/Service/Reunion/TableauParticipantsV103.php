<?php
namespace App\Service\Reunion;
/** Pagination conservatrice des tableaux ; données conservées sans troncature. */
final class TableauParticipantsV103 {
 public const LARGEURS=[2250000,2250000,3200000,3200000];
 public const CORPS=3720000;
 public const LIGNE=235000;
 public const MARGE=150000;
 private static function unite(string $c): float {
  if(preg_match('/[ilI.,:;!\'| ]/u',$c))return 0.38;
  if(preg_match('/[MW@%#]/u',$c))return 1.0;
  if(preg_match('/[A-Z0-9]/u',$c))return 0.78;
  return preg_match('/[\x{2E80}-\x{FFFF}]/u',$c)?1.1:0.70;
 }
 public static function lignesTexte(string $texte,int $colonne): array {
  if($texte==='')return [''];$limite=(self::LARGEURS[$colonne]-200000)/(14*12700);$lines=[];$buffer='';$used=0.0;
  $chars=preg_split('//u',$texte,-1,PREG_SPLIT_NO_EMPTY);if($chars===false)throw new \DomainException('Un texte de rubrique n’est pas encodé en UTF-8.');
  foreach($chars as $c){
   if($c==="\n"){$buffer.=$c;$lines[]=$buffer;$buffer='';$used=0;continue;}
   $u=self::unite($c);if($buffer!==''&&$used+$u>$limite){$lines[]=$buffer;$buffer='';$used=0;}
   $buffer.=$c;$used+=$u;
  }
  if($buffer!=='')$lines[]=$buffer;
  return $lines?:[''];
 }
 public static function pages(array $invitations): array {
  $pages=[];$maxLignes=(int)floor((self::CORPS-self::MARGE)/self::LIGNE);
  foreach($invitations as $participant=>$invite){
   $rows=$invite['lignes']??[];if(!is_array($rows))throw new \DomainException('Tableau des rubriques invalide.');
   if(!$rows)$rows=[['rubrique'=>'Préparation attendue','valeur'=>'Aucune rubrique personnelle définie.','observation'=>'','additif'=>'']];
   $participantPages=[];$current=[];$height=0;
   foreach($rows as $index=>$row){
    $rubrique=(string)($row['rubrique']??'');$valeur=(string)($row['valeur']??'');$observation=(string)($row['observation']??'');$additif=(string)($row['additif']??'');
    $nameLines=count(self::lignesTexte($rubrique,0));if($nameLines>$maxLignes)throw new \DomainException('Un nom de rubrique est trop long pour le diaporama.');
    $pieces=[];foreach([$valeur,$observation,$additif] as $c=>$text)$pieces[]=array_chunk(self::lignesTexte($text,$c+1),$maxLignes-1);
    $count=max(array_map('count',$pieces));
    for($part=0;$part<$count;$part++){
     $texts=[];$lines=$nameLines;foreach($pieces as $column){$chunk=$column[$part]??[];$texts[]=implode('',$chunk);$lines=max($lines,count($chunk)+(($chunk&&str_ends_with(end($chunk),"\n"))?1:0));}
     $h=max(360000,$lines*self::LIGNE+self::MARGE);
     if($current&&$height+$h>self::CORPS){$participantPages[]=$current;$current=[];$height=0;}
     $current[]=['rubrique'=>$rubrique,'valeur'=>$texts[0],'observation'=>$texts[1],'additif'=>$texts[2],'hauteur'=>$h,'suite'=>$part>0,'rubrique_index'=>$index,'fragment'=>$part+1];$height+=$h;
    }
   }
   if($current)$participantPages[]=$current;
   foreach($participantPages as $n=>$p){$pages[]=['nom'=>(string)($invite['nom']??'Participant'),'participant'=>$participant,'lignes'=>$p,'suite'=>$n+1,'total'=>count($participantPages),'valide'=>!empty($invite['valide_le'])];if(count($pages)>500)throw new \DomainException('Le diaporama dépasse 500 pages. Réduisez le contenu avant de générer cet export.');}
  }
  if(!$pages)throw new \DomainException('Aucun participant invité à présenter.');return $pages;
 }
}
