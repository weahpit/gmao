<?php
/** Test réel à lancer localement : php tests/Logistique/controle_galerie_pdf.php
 * Nécessite vendor/autoload.php, FPDF et GD déjà utilisés par l'application.
 * Les fichiers temporaires sont supprimés à la fin.
 */
require dirname(__DIR__,2).'/vendor/autoload.php';
require_once dirname(__DIR__,2).'/src/Services/pdfService.php';
use App\Services\pdfService;
if(!function_exists('imagecreatetruecolor'))throw new RuntimeException('GD requis pour créer les images de test.');
$dir=dirname(__DIR__,2).'/var/test-galerie-'.bin2hex(random_bytes(4));
if(!is_dir($dir)&&!mkdir($dir,0775,true))throw new RuntimeException('Impossible de créer le dossier de recette.');
try {
    $photos=[];
    foreach([[1200,800],[1000,700],[900,900],[1600,900],[600,1000],[700,1200],[1200,800]] as $i=>$size){
        $img=imagecreatetruecolor($size[0],$size[1]);
        $c=imagecolorallocate($img,100+$i*15,130,150);imagefill($img,0,0,$c);
        $file=$dir.'/photo-'.($i+1).'.png';imagepng($img,$file);imagedestroy($img);
        $photos[]=['chemin'=>$file,'titre'=>'Photo de recette '.($i+1)];
    }
    $pdf=new pdfService(dirname(__DIR__,2));
    $tableaux=[['titre'=>'Données de recette','entetes'=>['Information'],'poids'=>[1],'lignes'=>[['Test galerie, aucune photo de production.']],'align'=>['L']]];
    $bytes=$pdf->genererRapport('Recette galerie','4 paysages + 2 portraits + 1 paysage',[],$tableaux,'P',$photos,4);
    if(!str_starts_with($bytes,'%PDF-'))throw new RuntimeException('PDF invalide.');
    if(!preg_match('/\/Count\s+4\b/',$bytes))throw new RuntimeException('Attendu : une page de données et trois pages de photos (4 + 2 + 1).');
    preg_match_all('/\/Subtype\s*\/Image\b/',$bytes,$images);
    if(count($images[0])<7)throw new RuntimeException('Toutes les photos doivent être intégrées.');
    $bytes2=$pdf->genererRapport('Recette galerie','Deux photos par page',[],$tableaux,'P',$photos,2);
    if(!preg_match('/\/Count\s+5\b/',$bytes2))throw new RuntimeException('Mode 2 : attendu une page de données et quatre pages de photos.');
    $bytes1=$pdf->genererRapport('Recette galerie','Mode historique',[],$tableaux,'P',$photos);
    if(!preg_match('/\/Count\s+8\b/',$bytes1))throw new RuntimeException('Le mode historique doit rester à une photo par page.');
    echo "Galerie FPDF : modes 4/2/1 et conservation des sept images OK.\n";
}finally{
    foreach(glob($dir.'/*')?:[] as $file)unlink($file);
    rmdir($dir);
}
