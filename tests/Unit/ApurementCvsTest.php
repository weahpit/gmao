<?php

declare(strict_types=1);
namespace App\Tests\Unit;

use App\Service\Logistique\ApurementCvs;
use PHPUnit\Framework\TestCase;

/** Calcul pur : aucune base requise. */
final class ApurementCvsTest extends TestCase
{
    private static function groupe(): array
    {
        return [['id'=>'d1','numero'=>'013-2003','volume'=>1500000,'executions'=>[
            'e1'=>['id'=>'e1','numero'=>'013-2024','volume'=>500000,'lignes'=>[
                ['formule'=>'22-5420','kg'=>60000,'ot'=>'25ME002','nature'=>'Formule'],
                ['formule'=>'22-7622','kg'=>40000,'ot'=>'25ME003','nature'=>'Formule'],
            ]],
            'e2'=>['id'=>'e2','numero'=>'013-2022','volume'=>400000,'lignes'=>[]],
        ]]];
    }
    public function testSoldesCumulesSansDoubleComptage(): void
    {
        $g=ApurementCvs::calculer(self::groupe())[0];
        self::assertSame(100000,$g['consomme']);
        self::assertSame(1400000,$g['restant']);
        self::assertSame(600000,$g['aOctroyer']);
        self::assertSame(440000,$g['executions']['e1']['lignes'][0]['resteExe']);
        self::assertSame(400000,$g['executions']['e1']['lignes'][1]['resteExe']);
        self::assertSame(1440000,$g['executions']['e1']['lignes'][0]['resteDeb']);
        // Exécution sans mouvement : une ligne neutre, aucun impact sur les soldes.
        self::assertCount(1,$g['executions']['e2']['lignes']);
        self::assertSame(0,$g['executions']['e2']['lignes'][0]['kg']);
        self::assertSame(400000,$g['executions']['e2']['restant']);
    }
    public function testSoldeNegatifSignale(): void
    {
        $g=self::groupe();$g[0]['executions']['e1']['lignes'][0]['kg']=600000;
        $r=ApurementCvs::calculer($g)[0];
        self::assertLessThan(0,$r['executions']['e1']['restant']);
        self::assertSame(1500000-640000,$r['restant']);
    }
    public function testEntetesEtOrdreDesColonnesFixes(): void
    {
        self::assertSame(['N° CV DEBLOCAGE','N° CV EXECUTION','N° FORMULE','Tonnage Formule (kg)','Consommation CV Exécution','N° OT','Solde CV DEBLOCAGE'],\App\Service\Logistique\ApurementCvsExport::ENTETES);
    }
}
