<?php
namespace App\Tests\Informatique;
use App\Entity\Informatique\ZonePlan;
use App\Service\Informatique\GestionPlans;
use PHPUnit\Framework\TestCase;
final class PositionLocalTest extends TestCase {
 private function service(): GestionPlans {return (new \ReflectionClass(GestionPlans::class))->newInstanceWithoutConstructor();}
 public function testCoordonneeTableauRefusee(): void {$this->expectException(\DomainException::class);$this->service()->deplacerRectangle(new ZonePlan(),['x'=>['1'],'y'=>'0','rectangle_attendu'=>'0,0,1000,1000']);}
 public function testCoordonneeNegativeRefusee(): void {$this->expectException(\DomainException::class);$this->service()->deplacerRectangle(new ZonePlan(),['x'=>'-1','y'=>'0','rectangle_attendu'=>'0,0,1000,1000']);}
 public function testCoordonneeExcessiveRefusee(): void {$this->expectException(\DomainException::class);$this->service()->deplacerRectangle(new ZonePlan(),['x'=>'100.01','y'=>'0','rectangle_attendu'=>'0,0,1000,1000']);}
 public function testPrecisionExcessiveRefusee(): void {$this->expectException(\DomainException::class);$this->service()->deplacerRectangle(new ZonePlan(),['x'=>'0','y'=>'1.234','rectangle_attendu'=>'0,0,1000,1000']);}
 public function testRectangleAttenduObligatoire(): void {$this->expectException(\DomainException::class);$this->service()->deplacerRectangle(new ZonePlan(),['x'=>'1','y'=>'2']);}
 public function testRectangleAttenduTableauRefuse(): void {$this->expectException(\DomainException::class);$this->service()->deplacerRectangle(new ZonePlan(),['x'=>'1','y'=>'2','rectangle_attendu'=>['0,0,1000,1000']]);}
}
