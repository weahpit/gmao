<?php
namespace App\Tests\Gmao;
use App\Entity\Gmao\{Dossier,Reservation};
use App\Entity\Equipement;
use App\Service\Gmao\ReglesWorkflow;
use PHPUnit\Framework\TestCase;
final class ReglesWorkflowTest extends TestCase
{
    public function testDemandeAcceptee(): void
    { $d=new Dossier(); ReglesWorkflow::verifierTransition($d,'ACCEPTEE',''); self::assertTrue(true); }
    public function testRejetExigeMotif(): void
    { $this->expectException(\DomainException::class); ReglesWorkflow::verifierTransition(new Dossier(),'REJETEE',''); }
    public function testClotureDirecteInterdite(): void
    { $this->expectException(\DomainException::class); ReglesWorkflow::verifierTransition(new Dossier(),'CLOTUREE',''); }
    public function testDossierClosImmuable(): void
    { $d=(new Dossier())->setStatut('CLOTUREE'); self::assertFalse($d->getEditable()); $this->expectException(\DomainException::class); ReglesWorkflow::verifierTransition($d,'EN_COURS',''); }
    public function testPlanificationIncomplete(): void
    { $this->expectException(\DomainException::class); ReglesWorkflow::verifierTransition((new Dossier())->setStatut('ACCEPTEE'),'PLANIFIEE',''); }
    public function testPlanificationComplete(): void
    { $d=(new Dossier())->setStatut('ACCEPTEE')->setEquipement(new Equipement())->setDebutPrevu(new \DateTimeImmutable('2026-11-30 08:00'))->setFinPrevue(new \DateTimeImmutable('2026-11-30 10:00'))->setTechniciens(['tech@example.test']); ReglesWorkflow::verifierTransition($d,'PLANIFIEE',''); self::assertTrue(true); }
    public function testCompteRenduObligatoire(): void
    { $this->expectException(\DomainException::class); ReglesWorkflow::verifierTransition((new Dossier())->setStatut('EN_COURS'),'A_VALIDER',''); }
    public function testRetourValidationMotive(): void
    { $d=(new Dossier())->setStatut('A_VALIDER')->setCompteRendu('Travail réalisé'); ReglesWorkflow::verifierTransition($d,'EN_COURS','Contrôle complémentaire requis'); self::assertTrue(true); }
    public function testQuantiteFractionnaireRefusee(): void
    { $this->expectException(\DomainException::class); ReglesWorkflow::entier('1.5',1); }
    public function testQuantiteNegativeRefusee(): void
    { $this->expectException(\DomainException::class); ReglesWorkflow::entier('-1',1); }
    public function testEntierValide(): void { self::assertSame(12,ReglesWorkflow::entier('12',1)); }
    public function testDateInvalide(): void
    { $this->expectException(\DomainException::class); ReglesWorkflow::date('2026-02-30T08:00'); }
    public function testDateValide(): void
    { self::assertSame('2026-11-30 08:30',ReglesWorkflow::date('2026-11-30T08:30')->format('Y-m-d H:i')); }
    public function testCoutNetEtReservationRestante(): void
    { $r=(new Reservation())->setQuantite(10)->setConsommee(6)->setRetournee(2)->setLiberee(1)->setPrixUnitaire(1500); self::assertSame(3,$r->getRestante()); self::assertSame(6000,$r->getCout()); }
}
