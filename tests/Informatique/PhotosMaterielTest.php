<?php
namespace App\Tests\Informatique;
use PHPUnit\Framework\TestCase;
use App\Entity\Informatique\Materiel;
use App\Service\Informatique\PhotosMateriel;
use Symfony\Component\HttpFoundation\File\UploadedFile;
final class PhotosMaterielTest extends TestCase {
 private function service(): PhotosMateriel {return (new \ReflectionClass(PhotosMateriel::class))->newInstanceWithoutConstructor();}
 public function testPhotoAbsenteResteFacultative(): void {self::assertNull($this->service()->enregistrer(null));}
 public function testTableauRefuse(): void {$this->expectException(\DomainException::class);$this->service()->enregistrer(['photo'=>'x']);}
 public function testNomDeFichierSeulRefuse(): void {$this->expectException(\DomainException::class);$this->service()->enregistrer('photo.jpg');}
 public function testEchecDuTransfertRefuse(): void {$this->expectException(\DomainException::class);$this->service()->enregistrer(new UploadedFile('', 'photo.jpg',null,UPLOAD_ERR_INI_SIZE,true));}
 public function testCheminTraverseRefuse(): void {self::assertNull($this->service()->chemin('../photo.png'));}
 public function testSvgRefuseALaLecture(): void {self::assertNull($this->service()->chemin(str_repeat('a',32).'.svg'));}
 public function testReferenceInitialementNulle(): void {self::assertNull((new Materiel())->getPhotoFichier());self::assertSame(5242880,PhotosMateriel::MAX_OCTETS);}
 public function testReferencePhotoNeChangePasEtatOuLocalisation(): void {$m=(new Materiel())->setEtat('AFFECTE')->setLocalisation('Bureau RH');$m->setPhotoFichier(str_repeat('a',32).'.jpg');self::assertSame('AFFECTE',$m->getEtat());self::assertSame('Bureau RH',$m->getLocalisation());$m->setPhotoFichier(null);self::assertNull($m->getPhotoFichier());}
}
