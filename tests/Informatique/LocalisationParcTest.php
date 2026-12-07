<?php
namespace App\Tests\Informatique;
use App\Entity\Informatique\{Materiel,ZonePlan,PlanLocalisation};
use App\Service\Informatique\LocalisationParc;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
final class LocalisationParcTest extends TestCase {
    private function zone(): ZonePlan {
        $plan=new PlanLocalisation();foreach(['id'=>Uuid::v4(),'titre'=>'CITRAC — plan partiel fourni'] as $k=>$v)(new \ReflectionProperty(PlanLocalisation::class,$k))->setValue($plan,$v);
        $z=new ZonePlan();foreach(['id'=>Uuid::v4(),'plan'=>$plan,'libelle'=>'Salle serveur'] as $k=>$v)(new \ReflectionProperty(ZonePlan::class,$k))->setValue($z,$v);return $z;
    }
    private function service(EntityManagerInterface $em): LocalisationParc {
        $db=$this->createMock(\Doctrine\DBAL\Connection::class);$db->method('isTransactionActive')->willReturn(false);$em->method('getConnection')->willReturn($db);
        $s=(new \ReflectionClass(LocalisationParc::class))->newInstanceWithoutConstructor();(new \ReflectionProperty(LocalisationParc::class,'em'))->setValue($s,$em);return $s;
    }
    public function testZoneExistanteConstruitLaLocalisationSansTexteImpose(): void {
        $z=$this->zone();$em=$this->createMock(EntityManagerInterface::class);$em->expects(self::once())->method('find')->with(ZonePlan::class,self::callback(fn($id)=>(string)$id===(string)$z->getId()))->willReturn($z);
        [$zone,$local]=$this->service($em)->resoudre(['zone_plan'=>(string)$z->getId(),'localisation'=>'Texte imposé à ignorer'],true);self::assertSame($z,$zone);self::assertSame('CITRAC — plan partiel fourni / Salle serveur',$local);
    }
    public function testLocalisationLibreConserveeSansZone(): void {
        $em=$this->createMock(EntityManagerInterface::class);$em->expects(self::never())->method('find');[$z,$local]=$this->service($em)->resoudre(['zone_plan'=>'','localisation'=>'Ancien bureau hors plan'],true);self::assertNull($z);self::assertSame('Ancien bureau hors plan',$local);
    }
    public function testLocalisationVideRefuseeSiRequise(): void { $em=$this->createMock(EntityManagerInterface::class);$this->expectException(\DomainException::class);$this->service($em)->resoudre(['zone_plan'=>'','localisation'=>''],true); }
    public function testZoneInexistanteRefusee(): void { $em=$this->createMock(EntityManagerInterface::class);$em->method('find')->willReturn(null);$this->expectException(\DomainException::class);$this->service($em)->resoudre(['zone_plan'=>(string)Uuid::v4()],true); }
    public function testZoneMalformeeRefusee(): void { $em=$this->createMock(EntityManagerInterface::class);$em->expects(self::never())->method('find');$this->expectException(\DomainException::class);$this->service($em)->resoudre(['zone_plan'=>'pas-un-uuid'],true); }
    public function testZoneSousFormeDeTableauRefusee(): void { $em=$this->createMock(EntityManagerInterface::class);$this->expectException(\DomainException::class);$this->service($em)->resoudre(['zone_plan'=>['valeur']],true); }
    public function testReferenceDeZoneNeChangePasEtatDuMateriel(): void { $m=(new Materiel())->setEtat('AFFECTE')->setLocalisation('Ancien emplacement');$z=$this->zone();$m->setZonePlan($z)->setLocalisation($z->getLocalisationComplete());self::assertSame('AFFECTE',$m->getEtat());self::assertSame($z,$m->getZonePlan());$m->setZonePlan(null);self::assertNull($m->getZonePlan()); }
    public function testPlanArchiveRefusePourNouvelleLocalisation(): void {
        $z=$this->zone();$z->getPlan()->setArchive(true);$em=$this->createMock(EntityManagerInterface::class);$em->method('find')->willReturn($z);$this->expectException(\DomainException::class);$this->service($em)->resoudre(['zone_plan'=>(string)$z->getId()],true);
    }
    public function testPlanArchiveAutorisePourConserverReferenceExistante(): void {
        $z=$this->zone();$z->getPlan()->setArchive(true);$em=$this->createMock(EntityManagerInterface::class);$em->method('find')->willReturn($z);[$result,$local]=$this->service($em)->resoudre(['zone_plan'=>(string)$z->getId()],false,$z);self::assertSame($z,$result);
    }
}
