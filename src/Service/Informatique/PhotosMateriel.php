<?php
namespace App\Service\Informatique;
use App\Service\Logistique\StockageDocumentsExport;
use Symfony\Component\HttpFoundation\File\UploadedFile;
final class PhotosMateriel {
 public const MAX_OCTETS=5*1024*1024;
 public function __construct(private StockageDocumentsExport $stockage) {}
 public function enregistrer(mixed $photo): ?string {
  if($photo===null)return null;
  if(!$photo instanceof UploadedFile || !$photo->isValid())throw new \DomainException('Photo non reçue ou transfert interrompu. Choisissez à nouveau le fichier.');
  $ext=strtolower(pathinfo($photo->getClientOriginalName(),PATHINFO_EXTENSION));$mime=$photo->getMimeType();
  $types=['png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','webp'=>'image/webp'];
  if(!isset($types[$ext]) || $types[$ext]!==$mime || $photo->getSize()<=0 || $photo->getSize()>self::MAX_OCTETS)throw new \DomainException('Photo : PNG, JPEG ou WEBP valide, 5 Mo maximum. Les SVG et fichiers exécutables sont interdits.');
  $d=@getimagesize($photo->getPathname());if(!$d || $d[0]<1 || $d[1]<1 || $d[0]*$d[1]>30000000)throw new \DomainException('Photo invalide ou supérieure à 30 millions de pixels.');
  try{return $this->stockage->enregistrer($photo)['fichier'];}catch(\InvalidArgumentException $e){throw new \DomainException($e->getMessage(),0,$e);}
 }
 public function chemin(?string $nom): ?string {if(!$nom || !preg_match('/^[a-f0-9]{32}\.(jpe?g|png|webp)$/D',$nom))return null;return $this->stockage->chemin($nom);}
 public function supprimer(?string $nom): void {if($this->chemin($nom))$this->stockage->supprimer($nom);}
}
