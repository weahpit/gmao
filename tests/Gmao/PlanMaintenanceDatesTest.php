<?php
namespace App\Tests\Gmao;
use App\Entity\Maintenance\PlanMaintenance;
use App\Services\PlanMaintenanceScheduler;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
final class PlanMaintenanceDatesTest extends TestCase
{
    private function dates(string $debut, string $fin, string $periodicite, int $intervalle=1): array
    {
        $plan=(new PlanMaintenance())->setDateDebut(new \DateTime($debut))->setPeriodicite($periodicite)->setIntervalle($intervalle);
        $scheduler=new PlanMaintenanceScheduler($this->createMock(EntityManagerInterface::class));
        return array_map(fn($d)=>$d->format('Y-m-d'),$scheduler->genererDates($plan,new \DateTime($fin)));
    }
    public function testFinDeMoisSansDerive(): void
    { self::assertSame(['2026-01-31','2026-02-28','2026-03-31','2026-04-30'],$this->dates('2026-01-31','2026-04-30','MENSUELLE')); }
    public function testAnneeBissextile(): void
    { self::assertSame(['2024-02-29','2025-02-28','2026-02-28'],$this->dates('2024-02-29','2026-02-28','ANNUELLE')); }
    public function testIntervalleHebdomadaire(): void
    { self::assertSame(['2026-11-02','2026-11-16','2026-11-30'],$this->dates('2026-11-02','2026-11-30','HEBDOMADAIRE',2)); }
}
