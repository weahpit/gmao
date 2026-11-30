<?php

declare(strict_types=1);
namespace App\Tests\Logistique;

use App\Service\Logistique\ReglesCvs;
use PHPUnit\Framework\TestCase;

final class ReglesCvsV58Test extends TestCase
{
    public function testUneFormulePrendLePoidsDesConteneurs(): void
    {
        self::assertSame([['id'=>'FORMULE-A','volume'=>'123.456']], ReglesCvs::repartirPoids([['id'=>'FORMULE-A','volume'=>'999']], 123456));
    }
    public function testPlusieursFormulesRepartissentExactementLeTotal(): void
    {
        self::assertSame([['id'=>'A','volume'=>'12.345'],['id'=>'B','volume'=>'7.655']], ReglesCvs::repartirPoids([['id'=>'A','volume'=>'12,345'],['id'=>'B','volume'=>'7.655']], 20000));
    }
    public function testUneRepartitionPartielleEstRefusee(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ReglesCvs::repartirPoids([['id'=>'A','volume'=>'12'],['id'=>'B','volume'=>'7']], 20000);
    }
    public function testUneRepartitionExcessiveEstRefusee(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ReglesCvs::repartirPoids([['id'=>'A','volume'=>'12'],['id'=>'B','volume'=>'9']], 20000);
    }
    public function testSansPoidsAucuneConsommationArtificielle(): void
    {
        self::assertSame([['id'=>'A','volume'=>'0.000'],['id'=>'B','volume'=>'0.000']], ReglesCvs::repartirPoids([['id'=>'A','volume'=>'12'],['id'=>'B','volume'=>'7']], 0));
    }
    public function testSansFormuleLaPreparationDuDossierRestePermise(): void
    {
        self::assertSame([], ReglesCvs::repartirPoids([], 20000));
    }
    public function testPoidsNegatifInterdit(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ReglesCvs::repartirPoids([['id'=>'A']], -1);
    }
    public function testGrammesEtAccentsDuSeparateurFrancais(): void
    {
        self::assertSame(1234567, ReglesCvs::grammes('1 234,567'));
        self::assertSame('1234.567', ReglesCvs::kilos(1234567));
    }
}
