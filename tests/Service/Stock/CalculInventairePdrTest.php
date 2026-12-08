<?php
namespace App\Tests\Service\Stock;

use App\Entity\MouvementEquipement;
use App\Service\Stock\CalculInventairePdr;
use PHPUnit\Framework\TestCase;

final class CalculInventairePdrTest extends TestCase
{
    private function mouvement(string $type, ?float $qte, float $value, string $date = '2026-12-08'): MouvementEquipement
    {
        return (new MouvementEquipement())->setTypeMvt($type)->setQte($qte)->setValue($value)
            ->setCreatedAt(new \DateTimeImmutable('2026-12-10'))
            ->setDateOperation(new \DateTime($date));
    }
    public function testQuantitePrioritaireSurMontantFinancier(): void
    {
        self::assertSame(3.0, (new CalculInventairePdr())->quantite($this->mouvement('1', 3, 30000)));
    }
    public function testAncienneValeurSansQuantite(): void
    {
        self::assertSame(4.0, (new CalculInventairePdr())->quantite($this->mouvement('1', null, 4)));
    }
    public function testDeltaStockAvantApresPrioritaireSurValeur(): void
    {
        $m = $this->mouvement('2', null, 90000)->setStockAvant(12)->setStockApres(9);
        self::assertSame(3.0, (new CalculInventairePdr())->quantite($m));
    }
    public function testQuantiteZeroNeRevientPasAuMontant(): void
    {
        self::assertSame(0.0, (new CalculInventairePdr())->quantite($this->mouvement('1', 0, 50000)));
    }
    public function testEntreesMoinsSortiesEtDateOperation(): void
    {
        $c = new CalculInventairePdr();
        $r = $c->calculer([$this->mouvement('1', 10, 100000), $this->mouvement('2', 3, 30000)], new \DateTimeImmutable('2026-12-08'));
        self::assertSame(10.0, $r['entree']); self::assertSame(3.0, $r['sortie']); self::assertSame(7.0, $r['actuel']);
    }
    public function testMouvementsFutursExclus(): void
    {
        $r = (new CalculInventairePdr())->calculer([$this->mouvement('1', 7, 7, '2026-12-09')], new \DateTimeImmutable('2026-12-08'));
        self::assertSame(0.0, $r['actuel']);
    }
    public function testDateCreationSeulementSansDateOperation(): void
    {
        $m = $this->mouvement('1', 7, 7)->setDateOperation(null)->setCreatedAt(new \DateTimeImmutable('2026-12-07'));
        $r = (new CalculInventairePdr())->calculer([$m], new \DateTimeImmutable('2026-12-08'));
        self::assertSame(7.0, $r['actuel']);
    }
    public function testStockNegatifSignaleNonMasque(): void
    {
        $c = new CalculInventairePdr();
        $r = $c->calculer([$this->mouvement('2', 5, 5)], new \DateTimeImmutable('2026-12-08'));
        self::assertSame(-5.0, $r['actuel']); self::assertSame('ANOMALIE', $c->statut($r['actuel'], 3));
    }
    public function testQuantiteInvalideIgnoreeEtSignalee(): void
    {
        $r = (new CalculInventairePdr())->calculer([$this->mouvement('1', -3, 3)], new \DateTimeImmutable('2026-12-08'));
        self::assertSame(1, $r['anomalies']); self::assertSame(0.0, $r['actuel']);
    }
    public function testTypeInconnuPasTraiteCommeSortie(): void
    {
        $r = (new CalculInventairePdr())->calculer([$this->mouvement('INCONNU', 3, 3)], new \DateTimeImmutable('2026-12-08'));
        self::assertSame(1, $r['anomalies']); self::assertSame(0.0, $r['actuel']);
    }
    public function testValeurHistoriqueSignalee(): void
    {
        $r = (new CalculInventairePdr())->calculer([$this->mouvement('1', null, 3)], new \DateTimeImmutable('2026-12-08'));
        self::assertSame(1, $r['anciens']); self::assertSame(3.0, $r['actuel']);
    }
    public function testBornesAlertes(): void
    {
        $c = new CalculInventairePdr();
        self::assertSame('RUPTURE', $c->statut(0, 5));
        self::assertSame('ALERTE', $c->statut(1, 5));
        self::assertSame('ALERTE', $c->statut(5, 5));
        self::assertSame('DISPONIBLE', $c->statut(6, 5));
        self::assertSame('DISPONIBLE', $c->statut(1, 0));
    }
}
