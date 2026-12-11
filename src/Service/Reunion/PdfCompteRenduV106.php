<?php
namespace App\Service\Reunion;
use App\Entity\Reunion\Reunion;
/** Mise en page native UTF-8 : aucun HTML participant, aucune interprétation de ses textes. */
final class PdfCompteRenduV106 {
 public function produire(Reunion $r,array $invitations,array $presences,?string $logo,string $auteur,int $revision): string {
  if(!class_exists(\TCPDF::class))throw new \DomainException('Génération PDF : TCPDF est absent. Réinstallez les dépendances à partir de composer.lock sur le serveur.');
  $pdf=new class extends \TCPDF {
   public string $policeCr='dejavusans';
   public function Error($msg){throw new \RuntimeException('TCPDF : '.(string)$msg);}
   public function Header(){ $this->SetFont($this->policeCr,'B',9);$this->SetTextColor(91,55,33);$this->SetXY(15,8);$this->Cell(180,6,'CITRAC  |  COMPTE RENDU DE RÉUNION',0,0);$this->SetDrawColor(200,171,141);$this->Line(15,17,195,17); }
   public function Footer(){ $this->SetY(-13);$this->SetFont($this->policeCr,'',8);$this->SetTextColor(110,100,90);$this->Cell(0,5,'Document interne · Page '.$this->getAliasNumPage().' / '.$this->getAliasNbPages(),0,0,'C'); }
  };
  $font=defined('K_PATH_FONTS')&&is_readable(K_PATH_FONTS.'dejavusans.php')&&is_readable(K_PATH_FONTS.'dejavusansb.php')?'dejavusans':'helvetica';$pdf->policeCr=$font;
  $pdf->SetCreator('CITRAC GMAO');$pdf->SetAuthor($auteur);$pdf->SetTitle('Compte rendu — '.$r->getTitre());$pdf->SetMargins(15,24,15);$pdf->SetAutoPageBreak(true,20);$pdf->SetFont($font,'',10);$pdf->AddPage();
  $write=static function(string $text,int $size=10,bool $bold=false)use($pdf,$font){if($pdf->getNumPages()>500)throw new \DomainException('Compte rendu supérieur à 500 pages.');$pdf->SetFont($font,$bold?'B':'',$size);$pdf->SetTextColor(49,43,38);$pdf->MultiCell(180,6,$text,0,'L',false,1);};
  $heading=static function(string $text)use($pdf,$write,$font){if($pdf->GetY()>248)$pdf->AddPage();$pdf->Ln(3);$pdf->SetFillColor(242,232,221);$pdf->SetFont($font,'B',11);$pdf->MultiCell(180,8,$text,0,'L',true,1);$pdf->Ln(2);};
  if($logo!==null){$image=@getimagesize($logo);if($image&&in_array($image[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG],true)){$pdf->Image($logo,15,24,0,12);$pdf->SetY(40);}else{$write('Logo société indisponible ou invalide : document généré sans logo.',9);}}
  $write('COMPTE RENDU',19,true);$write((string)$r->getTitre(),15,true);$tz=new \DateTimeZone('Africa/Abidjan');$date=static fn($d)=>$d?$d->setTimezone($tz)->format('d/m/Y H:i'):'Non renseigné';
  $write('Début : '.$date($r->getDateDebut()).'  |  Fin prévue : '.$date($r->getDateFin()),9);$write('Lieu : '.($r->getLieu()?:'Non renseigné').'  |  Statut : '.$r->getStatut(),9);$write('Révision '.$revision.' · Généré le '.(new \DateTimeImmutable('now',$tz))->format('d/m/Y H:i').' · '.$auteur,9);$write('Horaires : Abidjan. Instantané des contributions enregistrées ; les informations non saisies ne sont pas inventées.',9);
  $heading('1. Objet et cadre de la réunion');$write($r->getObjet()?:'Objet non renseigné.');
  $heading('2. Participants et présences');$write(count($presences).' présence(s) enregistrée(s) · '.count($invitations).' participant(s) invité(s) avec préparation.',9);
  foreach($presences as $p)$write($p['nom'].' · '.($p['service']?:'Service non renseigné').' · Arrivée : '.$date($p['arrivee']).($p['retard']>0?' · Retard : '.$p['retard'].' min':''),9);
  if(!$presences)$write('Aucune présence enregistrée à la date de génération.',9);
  $heading('3. Points présentés et observations');
  foreach($invitations as $n=>$i){$heading(($n+1).'. '.$i['nom']);$write($i['valide_le']?'Valeurs validées par le participant.':'Validation participant non enregistrée.',9);
   if(!$i['lignes'])$write('Aucune rubrique saisie pour ce participant.',9);
   foreach($i['lignes'] as $row){$write('Rubrique : '.($row['rubrique']??''),11,true);
    if(array_key_exists('origine_disponible',$row)){
     if($row['origine_disponible']){foreach(['valeur_participant'=>'Valeur / point présenté par le participant','observation_participant'=>'Observation initiale du participant'] as $key=>$label){$write($label,9,true);$write((string)($row[$key]??'')!==''?(string)$row[$key]:'Non renseigné.',10);}}
     else $write('Contribution initiale non conservée dans cette ancienne fiche : elle ne peut pas être reconstituée après les corrections AQ.',9);
     if($row['corrige']){foreach(['valeur'=>'Valeur après correction AQ/Admin','observation'=>'Observation après correction AQ/Admin'] as $key=>$label){$write($label,9,true);$write((string)($row[$key]??'')!==''?(string)$row[$key]:'Non renseigné.',10);}}
     $write('Additif AQ/Admin',9,true);$write((string)($row['additif']??'')!==''?(string)$row['additif']:'Non renseigné.',10);
    }else{foreach(['valeur'=>'Valeur / point présenté','observation'=>'Observation du participant','additif'=>'Additif AQ/Admin'] as $key=>$label){$write($label,9,true);$write((string)($row[$key]??'')!==''?(string)$row[$key]:'Non renseigné.',10);}}$pdf->Ln(2);
   }
  }
  if(!$invitations)$write('Aucune préparation de participant disponible.');
  $heading('4. Validation et diffusion');$write('Document généré à partir des rubriques, valeurs, observations et additifs enregistrés. Aucune décision, aucun responsable et aucune échéance ne sont déduits automatiquement. Relire ce document avant de le publier. Le PDF chargé manuellement est conservé séparément.',9);
  $write('Validation AQ/Admin : ____________________     Date : ____________________',9);
  if($pdf->getNumPages()>500)throw new \DomainException('Compte rendu supérieur à 500 pages.');$content=$pdf->Output('compte-rendu-genere.pdf','S');if(strlen($content)>15*1024*1024)throw new \DomainException('Compte rendu supérieur à 15 Mo.');return $content;
 }
}
