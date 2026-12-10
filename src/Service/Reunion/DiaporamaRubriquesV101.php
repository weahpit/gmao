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
 public static function pages(array $invitations): array {
  $pages=[];foreach($invitations as $i){$rows=$i['lignes'];if(!$rows)$rows=[['rubrique'=>'Préparation attendue','valeur'=>'Aucune rubrique personnelle validée.','observation'=>'','additif'=>'']];
   foreach($rows as $r){$texts=['VALEUR'=>($r['valeur']??'')!==''?$r['valeur']:'Non renseignée','OBSERVATION PARTICIPANT'=>$r['observation']??'','ADDITIF AQ / ADMIN'=>$r['additif']??''];$chunks=[];
    foreach($texts as $label=>$text)if($text!==''){
     // Découpe sans omission : au plus 500 caractères ou 11 lignes par page.
     $rest=$text;while($rest!==''){$part=mb_substr($rest,0,500);$lines=explode("\n",$part);if(count($lines)>11)$part=implode("\n",array_slice($lines,0,11));if($part==='')$part=mb_substr($rest,0,1);$chunks[]=['label'=>$label,'texte'=>$part];$rest=mb_substr($rest,mb_strlen($part));}
    }
    foreach($chunks as $n=>$chunk)$pages[]=['nom'=>$i['nom'],'rubrique'=>$r['rubrique'],'label'=>$chunk['label'],'texte'=>$chunk['texte'],'suite'=>$n+1,'total'=>count($chunks),'valide'=>!empty($i['valide_le'])];
   }
  }
  if(count($pages)>500)throw new \DomainException('Le diaporama dépasse 500 pages. Réduisez le contenu avant de générer cet export.');
  if(!$pages)throw new \DomainException('Aucun participant invité à présenter.');return $pages;
 }
 public function generer(Reunion $reunion,array $invitations,string $logo): string {
  $archive=class_exists(\ZipArchive::class)?\ZipArchive::class:ArchivePpsxV102::class;
  $pages=self::pages($invitations);$image=is_file($logo)&&is_readable($logo)?@getimagesize($logo):false;if(!$image||!in_array($image[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG],true))throw new \DomainException('Logo PNG/JPEG requis.');$ext=$image[2]===IMAGETYPE_PNG?'png':'jpeg';
  $dir=$this->racine.'/var/reunions-v101';if(!is_dir($dir)&&!@mkdir($dir,0770,true)&&!is_dir($dir))throw new \RuntimeException('Export indisponible.');$path=is_writable($dir)?@tempnam($dir,'ppsx_'):false;if($path===false)throw new \RuntimeException('Stockage du diaporama non accessible en écriture.');
  $base=new $archive();$z=new $archive();
  try{
   if(@$base->open($this->racine.'/assets/reunions/theme-cacao-v101.pptx')!==true)throw new \RuntimeException('Thème PowerPoint manquant ou illisible.');
   if(@$z->open($path,$archive::OVERWRITE)!==true)throw new \RuntimeException('Export indisponible.');
   $presentation=$base->getFromName('ppt/presentation.xml');$rels=$base->getFromName('ppt/_rels/presentation.xml.rels');$ct=$base->getFromName('[Content_Types].xml');if(!is_string($presentation)||!is_string($rels)||!is_string($ct))throw new \RuntimeException('Thème PowerPoint invalide.');
   for($i=0;$i<$base->numFiles;$i++){$name=$base->getNameIndex($i);if(!in_array($name,['ppt/presentation.xml','ppt/_rels/presentation.xml.rels','[Content_Types].xml'],true))$z->addFromString($name,$base->getFromIndex($i));}
   $ids='';$newrels='';$types='';if(!$z->addFile($logo,'ppt/media/logo-v101.'.$ext))throw new \DomainException('Le logo sélectionné est illisible.');
   foreach($pages as $n=>$page){$k=$n+1;$rid='rIdV101_'.$k;$ids.='<p:sldId id="'.(256+$k).'" r:id="'.$rid.'"/>';$newrels.='<Relationship Id="'.$rid.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slide" Target="slides/slide'.$k.'.xml"/>';$types.='<Override PartName="/ppt/slides/slide'.$k.'.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.slide+xml"/>';
    $shape=self::texte(2,mb_substr((string)$reunion->getTitre(),0,180),500000,250000,9900000,500000,24,'513222',true);
    $shape.=self::texte(3,$page['nom'],500000,900000,10800000,550000,30,'513222',true);
    $shape.=self::texte(4,$page['rubrique'],500000,1570000,10800000,650000,28,'795033',true);
    $shape.=self::texte(5,$page['label'],500000,2450000,10800000,350000,14,'9B733F',true);
    $shape.=self::texte(6,$page['texte'],500000,2920000,10800000,3100000,22,'35281E');
    $shape.=self::texte(7,($page['valide']?'Participant : validé':'Participant : validation attendue').'  ·  Rubrique '.$page['suite'].'/'.$page['total'].'  ·  Page '.$k.'/'.count($pages),500000,6400000,10800000,250000,12,'795033');
    $lw=1000000;$lh=(int)($lw*$image[1]/$image[0]);if($lh>600000){$lh=600000;$lw=(int)($lh*$image[0]/$image[1]);}
    $shape.='<p:pic><p:nvPicPr><p:cNvPr id="8" name="Logo société"/><p:cNvPicPr><a:picLocks noChangeAspect="1"/></p:cNvPicPr><p:nvPr/></p:nvPicPr><p:blipFill><a:blip r:embed="rIdLogo"/><a:stretch><a:fillRect/></a:stretch></p:blipFill><p:spPr><a:xfrm><a:off x="'.(11600000-$lw).'" y="200000"/><a:ext cx="'.$lw.'" cy="'.$lh.'"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></p:spPr></p:pic>';
    $xml='<?xml version="1.0" encoding="UTF-8" standalone="yes"?><p:sld xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main"><p:cSld><p:bg><p:bgPr><a:solidFill><a:srgbClr val="FAF5ED"/></a:solidFill><a:effectLst/></p:bgPr></p:bg><p:spTree><p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr><p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr>'.$shape.'</p:spTree></p:cSld><p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr></p:sld>';
    $z->addFromString('ppt/slides/slide'.$k.'.xml',$xml);$z->addFromString('ppt/slides/_rels/slide'.$k.'.xml.rels','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rIdLayout" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideLayout" Target="../slideLayouts/slideLayout7.xml"/><Relationship Id="rIdLogo" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/logo-v101.'.$ext.'"/></Relationships>');
   }
   $presentation=str_replace('</p:presentation>','</p:presentation>',$presentation);$presentation=str_replace('<p:sldSz','<p:sldIdLst>'.$ids.'</p:sldIdLst><p:sldSz',$presentation);$rels=str_replace('</Relationships>',$newrels.'</Relationships>',$rels);$ct=str_replace('application/vnd.openxmlformats-officedocument.presentationml.presentation.main+xml','application/vnd.openxmlformats-officedocument.presentationml.slideshow.main+xml',$ct);$imageType=str_contains($ct,'Extension="'.$ext.'"')?'':'<Default Extension="'.$ext.'" ContentType="image/'.($ext==='jpeg'?'jpeg':'png').'"/>';$ct=str_replace('</Types>',$imageType.$types.'</Types>',$ct);
   $z->addFromString('ppt/presentation.xml',$presentation);$z->addFromString('ppt/_rels/presentation.xml.rels',$rels);$z->addFromString('[Content_Types].xml',$ct);if(!$z->close())throw new \RuntimeException('Écriture du diaporama impossible.');$base->close();$content=@file_get_contents($path);if($content===false)throw new \RuntimeException('Export illisible.');return $content;
  }finally{if(is_file($path))@unlink($path);}
 }
}
