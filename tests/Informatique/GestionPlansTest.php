<?php
namespace App\Tests\Informatique;
use PHPUnit\Framework\TestCase;
use App\Service\Informatique\GestionPlans;
use App\Entity\Informatique\{PlanLocalisation,ZonePlan,Affectation};
use App\Entity\Rh\Employe;
final class GestionPlansTest extends TestCase {
 public function testPourcentageDecimalEtVirgule(): void {self::assertSame(2371,GestionPlans::position(['x'=>'23.71'],'x'));self::assertSame(2371,GestionPlans::position(['x'=>'23,71'],'x'));}
 public function testOrigineZeroAutorisee(): void {self::assertSame(0,GestionPlans::position(['x'=>'0'],'x'));}
 public function testTailleNulleRefusee(): void {$this->expectException(\DomainException::class);GestionPlans::position(['largeur'=>'0'],'largeur',true);}
 public function testPourcentageExcessifRefuse(): void {$this->expectException(\DomainException::class);GestionPlans::position(['x'=>'100.01'],'x');}
 public function testTroisDecimalesRefusees(): void {$this->expectException(\DomainException::class);GestionPlans::position(['x'=>'1.123'],'x');}
 public function testTableauRefuse(): void {$this->expectException(\DomainException::class);GestionPlans::position(['x'=>['1']],'x');}
 public function testLocalisationDisambiguisee(): void {$p=(new PlanLocalisation())->setTitre('CITRAC');$z=(new ZonePlan())->setPlan($p)->setLibelle('RH')->setSecteur('1er étage');self::assertSame('CITRAC / 1er étage / RH',$z->getLocalisationComplete());}
 public function testEmployeSansCompteUtilisateur(): void {$e=(new Employe())->setNom('Test')->setPrenoms('Employé');$a=(new Affectation())->setEmploye($e)->setBeneficiaire('Employé Test');self::assertSame($e,$a->getEmploye());self::assertNull($a->getUtilisateur());}
 public function testPlanNeufSansImage(): void {$p=new PlanLocalisation();self::assertFalse($p->isArchive());self::assertNull($p->getFondFichier());self::assertSame('',$p->getContours());}
}
