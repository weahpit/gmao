<?php
namespace App\Tests\V86;
use App\Service\Logistique\PhotosEmpotage;
use App\Service\Reclamation\NotificationsMessages;
use App\Entity\Informatique\Materiel;
use App\Entity\Logistique\SuiviEmbarquement;
use PHPUnit\Framework\TestCase;
final class RegressionsV86Test extends TestCase {
 public function testDeuxCentsPhotosEnPlusieursEnvois(): void {PhotosEmpotage::verifierLimites(20,180);$this->addToAssertionCount(1);}
 public function testVingtEtUnePhotosRefusees(): void {$this->expectException(\InvalidArgumentException::class);PhotosEmpotage::verifierLimites(21,0);}
 public function testDeuxCentUnePhotosRefusees(): void {$this->expectException(\InvalidArgumentException::class);PhotosEmpotage::verifierLimites(1,200);}
 public function testPasDeNotificationAuteurEtPasDeDoublon(): void {$this->assertSame(['autre@example.test'],NotificationsMessages::destinataires([' AUTEUR@example.test ','autre@example.test','AUTRE@example.test','invalide'],'auteur@example.test'));}
 public function testChampsTechniquesConserves(): void {$m=new Materiel();$m->setCpu('i7')->setRam('16 Go')->setOs('Linux')->setDomaine('CITRAC')->setDisqueDur('512 Go SSD');$this->assertSame(['i7','16 Go','Linux','CITRAC','512 Go SSD'],[$m->getCpu(),$m->getRam(),$m->getOs(),$m->getDomaine(),$m->getDisqueDur()]);}
 public function testRapportHistoriqueToujoursDisponible(): void {$s=new SuiviEmbarquement();$s->setFichierRapport('ancien.pdf')->setNomRapport('Ancien');$this->assertSame([['fichier'=>'ancien.pdf','nom'=>'Ancien']],$s->getRapportsFichiers());}
 public function testCinquanteRapportsAutorises(): void {$s=new SuiviEmbarquement();$r=array_fill(0,50,['fichier'=>'test.pdf','nom'=>'Test']);$s->setRapportsFichiers($r);$this->assertCount(50,$s->getRapportsFichiers());}
 public function testCinquanteEtUnRapportsRefuses(): void {$this->expectException(\InvalidArgumentException::class);(new SuiviEmbarquement())->setRapportsFichiers(array_fill(0,51,['fichier'=>'test.pdf','nom'=>'Test']));}
}
