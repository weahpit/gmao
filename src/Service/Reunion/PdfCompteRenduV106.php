<?php
namespace App\Service\Reunion;
use App\Entity\Reunion\Reunion;
/** Présentation CITRAC identique aux rapports de stock (FPDF) : aucun HTML participant, aucune interprétation de ses textes. */
final class PdfCompteRenduV106 {
 public function __construct(#[\Symfony\Component\DependencyInjection\Attribute\Autowire('%kernel.project_dir%')] private string $projectDir=''){}
 public function produire(Reunion $r,array $invitations,array $presences,?string $logo,string $auteur,int $revision): string {
  if(!class_exists(\FPDF::class))throw new \DomainException('Génération PDF : le moteur FPDF utilisé par les stocks est absent. Vérifiez les dépendances de votre application.');
  // CitracPdf est défini dans le service historique des rapports de stock.
  class_exists(\App\Services\pdfService::class);
  $pdf=new class('P','mm','A4') extends \App\Services\CitracPdf {
   public function Error($msg){throw new \RuntimeException('FPDF : '.(string)$msg);}
   public function AddPage($orientation='', $size='', $rotation=0){if($this->PageNo()>=500)throw new \DomainException('Compte rendu supérieur à 500 pages.');parent::AddPage($orientation,$size,$rotation);}
   // Les textes participants sont du texte brut, pas des balises à supprimer.
   public function txt(?string $texte): string {
    $texte=preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u','',(string)$texte);
    $result=iconv('UTF-8','Windows-1252//TRANSLIT',$texte);
    if($result===false)throw new \DomainException('Texte du compte rendu non convertible par le moteur de stock.');return $result;
   }
  };
  $pdf->titreDocument='COMPTE RENDU DE RÉUNION';$pdf->sousTitre='';
  $stockLogo=$this->projectDir.'/public/images/CITRAC.png';if($this->projectDir!==''&&is_file($stockLogo))$logo=$stockLogo;
  if($logo!==null){$image=is_file($logo)?@getimagesize($logo):false;if($image&&in_array($image[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG],true))$pdf->logoPath=$logo;}
  $pdf->AliasNbPages();$pdf->SetAuthor($auteur,true);$pdf->SetTitle('Compte rendu — '.$r->getTitre(),true);
  $pdf->SetMargins(10,58,10);$pdf->SetAutoPageBreak(true,20);$pdf->SetFont('Arial','',10);$pdf->AddPage();
  $write=static function(string $text,int $size=10,bool $bold=false)use($pdf){$pdf->SetFont('Arial',$bold?'B':'',$size);$pdf->SetTextColor(49,43,38);$pdf->MultiCell(190,6,$pdf->txt($text),0,'L',false);};
  $heading=static function(string $text)use($pdf){if($pdf->GetY()>248)$pdf->AddPage();$pdf->Ln(3);$pdf->SetFillColor(242,232,221);$pdf->SetTextColor(91,55,33);$pdf->SetFont('Arial','B',11);$pdf->MultiCell(190,8,$pdf->txt($text),0,'L',true);$pdf->Ln(2);};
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
  if($pdf->PageNo()>500)throw new \DomainException('Compte rendu supérieur à 500 pages.');$content=$pdf->Output('S','compte-rendu-genere.pdf');if(strlen($content)>15*1024*1024)throw new \DomainException('Compte rendu supérieur à 15 Mo.');return $content;
 }
}
