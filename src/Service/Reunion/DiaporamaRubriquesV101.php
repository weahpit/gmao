<?php
namespace App\Service\Reunion;
use App\Entity\Reunion\Reunion;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
final class DiaporamaRubriquesV101 {
 public function __construct(#[Autowire('%kernel.project_dir%')]private string $racine) {}
 private static function xml(string $s): string {return htmlspecialchars($s,ENT_XML1|ENT_QUOTES,'UTF-8');}
 private static function texte(int $id,string $s,int $x,int $y,int $w,int $h,int $size=22,string $color='513222',bool $bold=false): string {
  $paragraphs='';foreach(explode("\n",$s) as $line)$paragraphs.='<a:p><a:pPr/><a:r><a:rPr lang="fr-FR" sz="'.($size*100).'" b="'.($bold?'1':'0').'"><a:solidFill><a:srgbClr val="'.$color.'"/></a:solidFill><a:latin typeface="Aptos"/></a:rPr><a:t>'.self::xml($line).'</a:t></a:r><a:endParaRPr lang="fr-FR" sz="'.($size*100).'"/></a:p>';
  return '<p:sp><p:nvSpPr><p:cNvPr id="'.$id.'" name="Texte '.$id.'"/><p:cNvSpPr txBox="1"/><p:nvPr/></p:nvSpPr><p:spPr><a:xfrm><a:off x="'.$x.'" y="'.$y.'"/><a:ext cx="'.$w.'" cy="'.$h.'"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom><a:noFill/><a:ln><a:noFill/></a:ln></p:spPr><p:txBody><a:bodyPr wrap="square" lIns="0" tIns="0" rIns="0" bIns="0"><a:spAutoFit/></a:bodyPr><a:lstStyle/>'.$paragraphs.'</p:txBody></p:sp>';
 }
 public static function pages(array $invitations): array {return TableauParticipantsV103::pages($invitations);}
 private static function motif(int $id,string $name,int $x,int $y,int $w,int $h,string $geom,string $color,int $rot=0,int $alpha=15000): string {
  return '<p:sp><p:nvSpPr><p:cNvPr id="'.$id.'" name="'.self::xml($name).'"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr><p:spPr><a:xfrm rot="'.$rot.'"><a:off x="'.$x.'" y="'.$y.'"/><a:ext cx="'.$w.'" cy="'.$h.'"/></a:xfrm><a:prstGeom prst="'.$geom.'"><a:avLst/></a:prstGeom><a:solidFill><a:srgbClr val="'.$color.'"><a:alpha val="'.$alpha.'"/></a:srgbClr></a:solidFill><a:ln><a:noFill/></a:ln></p:spPr></p:sp>';
 }
 private static function filigrane(): string {
  $s='';$id=30;
  foreach([[8600000,1400000,1450000,540000,-1200000],[10300000,1450000,1050000,470000,1300000]] as $pod){
   [$x,$y,$w,$h,$rot]=$pod;$s.=self::motif($id++,'Cabosse cacao',$x,$y,$w,$h,'ellipse','C09350',$rot);
   for($r=1;$r<=3;$r++)$s.=self::motif($id++,'Nervure cabosse',$x+100000,$y+(int)($h*$r/5),$w-200000,35000,'ellipse','795426',$rot,18000);
  }
  for($n=0;$n<5;$n++)$s.=self::motif($id++,'Fève de cacao',8700000+$n*420000,1960000+($n%2)*60000,250000,130000,'ellipse','795426',1200000,20000);
  $s.=self::motif($id++,'Tablette chocolat',9600000,5940000,950000,360000,'roundRect','5A321C',0,18000);
  for($r=0;$r<2;$r++)for($c=0;$c<4;$c++)$s.=self::motif($id++,'Carré chocolat',9640000+$c*220000,5970000+$r*150000,190000,120000,'rect','A77647',0,23000);
  $s.=self::motif($id++,'Produit cacao poudre',10800000,5870000,530000,480000,'can','B38854',0,18000);return $s;
 }
 private static function cellule(string $text,string $fill,string $color,bool $bold): string {
  $paragraphs='';
  foreach(explode("\n",$text) as $line)$paragraphs.='<a:p><a:pPr><a:lnSpc><a:spcPts val="1850"/></a:lnSpc><a:spcBef><a:spcPts val="0"/></a:spcBef><a:spcAft><a:spcPts val="0"/></a:spcAft></a:pPr><a:r><a:rPr lang="fr-FR" sz="1400" b="'.($bold?'1':'0').'"><a:solidFill><a:srgbClr val="'.$color.'"/></a:solidFill><a:latin typeface="Arial"/></a:rPr><a:t xml:space="preserve">'.self::xml($line).'</a:t></a:r><a:endParaRPr lang="fr-FR" sz="1400"/></a:p>';
  $border='<a:solidFill><a:srgbClr val="D7C2A6"/></a:solidFill><a:prstDash val="solid"/>';
  return '<a:tc><a:txBody><a:bodyPr wrap="square"/><a:lstStyle/>'.$paragraphs.'</a:txBody><a:tcPr marL="100000" marR="100000" marT="70000" marB="70000" anchor="t"><a:lnL w="6350">'.$border.'</a:lnL><a:lnR w="6350">'.$border.'</a:lnR><a:lnT w="6350">'.$border.'</a:lnT><a:lnB w="6350">'.$border.'</a:lnB><a:solidFill><a:srgbClr val="'.$fill.'"/></a:solidFill></a:tcPr></a:tc>';
 }
 private static function tableau(array $rows): string {
  $height=520000+array_sum(array_column($rows,'hauteur'));
  $s='<p:graphicFrame><p:nvGraphicFramePr><p:cNvPr id="7" name="Tableau du participant"/><p:cNvGraphicFramePr/><p:nvPr/></p:nvGraphicFramePr><p:xfrm><a:off x="500000" y="2150000"/><a:ext cx="10900000" cy="'.$height.'"/></p:xfrm><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/table"><a:tbl><a:tblPr firstRow="1" bandRow="1"/><a:tblGrid>';
  foreach(TableauParticipantsV103::LARGEURS as $w)$s.='<a:gridCol w="'.$w.'"/>';
  $s.='</a:tblGrid><a:tr h="520000">';foreach(['Rubrique','Valeur','Observation','Additif'] as $text)$s.=self::cellule($text,'5A321C','FFFFFF',true);$s.='</a:tr>';
  foreach($rows as $i=>$row){$s.='<a:tr h="'.$row['hauteur'].'">';foreach(['rubrique','valeur','observation','additif'] as $key)$s.=self::cellule((string)$row[$key],$i%2?'F1E5D5':'FFFCF6','382B23',false);$s.='</a:tr>';}
  return $s.'</a:tbl></a:graphicData></a:graphic></p:graphicFrame>';
 }
 public function generer(Reunion $reunion,array $invitations,string $logo,string $format='ppsx'): string {
  if(!in_array($format,['pptx','ppsx'],true))throw new \DomainException('Format PowerPoint invalide.');
  $archive=class_exists(\ZipArchive::class)?\ZipArchive::class:ArchivePpsxV102::class;
  $pages=array_merge(CouvertureReunionV105::pages($reunion),self::pages($invitations));if(count($pages)>500)throw new \DomainException('Le diaporama dépasse 500 pages, couverture incluse.');$image=is_file($logo)&&is_readable($logo)?@getimagesize($logo):false;if(!$image||!in_array($image[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG],true))throw new \DomainException('Logo PNG/JPEG requis.');$ext=$image[2]===IMAGETYPE_PNG?'png':'jpeg';
  $dir=$this->racine.'/var/reunions-v101';if(!is_dir($dir)&&!@mkdir($dir,0770,true)&&!is_dir($dir))throw new \RuntimeException('Export indisponible.');$path=is_writable($dir)?@tempnam($dir,'ppsx_'):false;if($path===false)throw new \RuntimeException('Stockage du diaporama non accessible en écriture.');
  $base=new $archive();$z=new $archive();
  try{
   if(@$base->open($this->racine.'/assets/reunions/theme-cacao-v101.pptx')!==true)throw new \RuntimeException('Thème PowerPoint manquant ou illisible.');
   if(@$z->open($path,$archive::OVERWRITE)!==true)throw new \RuntimeException('Export indisponible.');
   $presentation=$base->getFromName('ppt/presentation.xml');$rels=$base->getFromName('ppt/_rels/presentation.xml.rels');$ct=$base->getFromName('[Content_Types].xml');if(!is_string($presentation)||!is_string($rels)||!is_string($ct))throw new \RuntimeException('Thème PowerPoint invalide.');
   for($i=0;$i<$base->numFiles;$i++){$name=$base->getNameIndex($i);if(!in_array($name,['ppt/presentation.xml','ppt/_rels/presentation.xml.rels','[Content_Types].xml'],true))$z->addFromString($name,$base->getFromIndex($i));}
   $ids='';$newrels='';$types='';if(!$z->addFile($logo,'ppt/media/logo-v101.'.$ext))throw new \DomainException('Le logo sélectionné est illisible.');
   foreach($pages as $n=>$page){$k=$n+1;$rid='rIdV101_'.$k;$ids.='<p:sldId id="'.(256+$k).'" r:id="'.$rid.'"/>';$newrels.='<Relationship Id="'.$rid.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slide" Target="slides/slide'.$k.'.xml"/>';$types.='<Override PartName="/ppt/slides/slide'.$k.'.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.slide+xml"/>';
    $shape=self::filigrane();
    if(!empty($page['couverture'])){
     $shape.=self::texte(2,'CITRAC · RÉUNION'.($page['total']>1?' · Objet '.$page['suite'].'/'.$page['total']:''),500000,250000,9300000,500000,22,'795033',true);
     $shape.=self::texte(3,(string)$reunion->getTitre(),500000,1050000,10800000,1500000,mb_strlen((string)$reunion->getTitre())>90?20:28,'513222',true);
     $timezone=new \DateTimeZone('Africa/Abidjan');$date=static fn($d)=>$d?$d->setTimezone($timezone)->format('d/m/Y H:i'):'Non renseigné';
     $facts='Début : '.$date($reunion->getDateDebut())."\n".'Fin prévue : '.$date($reunion->getDateFin())."\n".'Lieu : '.((string)$reunion->getLieu()?:'Non renseigné');
     $shape.=self::texte(4,$facts,500000,2700000,10800000,1400000,16,'513222');
     $shape.=self::texte(5,'OBJET DE LA RÉUNION',500000,4200000,10000000,320000,14,'795033',true);
     $shape.=self::texte(7,$page['texte'],500000,4650000,10800000,1500000,18,'35281E');
     $shape.=self::texte(6,'Horaires : Abidjan · Page '.$k.'/'.count($pages),500000,6400000,10800000,250000,12,'795033');
    }else{
    $shape.=self::texte(2,mb_substr((string)$reunion->getTitre(),0,180),500000,250000,9900000,500000,24,'513222',true);
    $shape.=self::texte(3,$page['nom'],500000,900000,10800000,550000,30,'513222',true);
    $shape.=self::texte(4,'Rubriques / valeurs'.($page['total']>1?' — Suite '.$page['suite'].'/'.$page['total']:''),500000,1570000,7200000,350000,18,'795033',true);
    $shape.=self::tableau($page['lignes']);
    $shape.=self::texte(6,($page['valide']?'Participant : validé':'Participant : validation attendue').'  ·  Page '.$k.'/'.count($pages),500000,6400000,10800000,250000,12,'795033');
    }
    $lw=!empty($page['couverture'])?1800000:1000000;$lh=(int)($lw*$image[1]/$image[0]);$limiteLogo=!empty($page['couverture'])?800000:600000;if($lh>$limiteLogo){$lh=$limiteLogo;$lw=(int)($lh*$image[0]/$image[1]);}
    $shape.='<p:pic><p:nvPicPr><p:cNvPr id="8" name="Logo société"/><p:cNvPicPr><a:picLocks noChangeAspect="1"/></p:cNvPicPr><p:nvPr/></p:nvPicPr><p:blipFill><a:blip r:embed="rIdLogo"/><a:stretch><a:fillRect/></a:stretch></p:blipFill><p:spPr><a:xfrm><a:off x="'.(11600000-$lw).'" y="200000"/><a:ext cx="'.$lw.'" cy="'.$lh.'"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></p:spPr></p:pic>';
    $xml='<?xml version="1.0" encoding="UTF-8" standalone="yes"?><p:sld xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main"><p:cSld><p:bg><p:bgPr><a:solidFill><a:srgbClr val="FAF5ED"/></a:solidFill><a:effectLst/></p:bgPr></p:bg><p:spTree><p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr><p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr>'.$shape.'</p:spTree></p:cSld><p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr></p:sld>';
    $z->addFromString('ppt/slides/slide'.$k.'.xml',$xml);$z->addFromString('ppt/slides/_rels/slide'.$k.'.xml.rels','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rIdLayout" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideLayout" Target="../slideLayouts/slideLayout7.xml"/><Relationship Id="rIdLogo" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/logo-v101.'.$ext.'"/></Relationships>');
   }
   $presentation=str_replace('</p:presentation>','</p:presentation>',$presentation);$presentation=str_replace('<p:sldSz','<p:sldIdLst>'.$ids.'</p:sldIdLst><p:sldSz',$presentation);$rels=str_replace('</Relationships>',$newrels.'</Relationships>',$rels);if($format==='ppsx')$ct=str_replace('application/vnd.openxmlformats-officedocument.presentationml.presentation.main+xml','application/vnd.openxmlformats-officedocument.presentationml.slideshow.main+xml',$ct);$imageType=str_contains($ct,'Extension="'.$ext.'"')?'':'<Default Extension="'.$ext.'" ContentType="image/'.($ext==='jpeg'?'jpeg':'png').'"/>';$ct=str_replace('</Types>',$imageType.$types.'</Types>',$ct);
   $z->addFromString('ppt/presentation.xml',$presentation);$z->addFromString('ppt/_rels/presentation.xml.rels',$rels);$z->addFromString('[Content_Types].xml',$ct);if(!$z->close())throw new \RuntimeException('Écriture du diaporama impossible.');$base->close();$content=@file_get_contents($path);if($content===false)throw new \RuntimeException('Export illisible.');return $content;
  }finally{if(is_file($path))@unlink($path);}
 }
}
