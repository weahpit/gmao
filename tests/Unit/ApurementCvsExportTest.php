<?php

declare(strict_types=1);
namespace App\Tests\Unit;
use App\Service\Logistique\{ApurementCvs,ApurementCvsExport};
use PHPUnit\Framework\TestCase;

final class ApurementCvsExportTest extends TestCase
{
    public function testXlsxNatifFormulesEtValeursCachees(): void
    {
        if(!class_exists(\ZipArchive::class)||!class_exists(\DOMDocument::class))self::markTestSkipped('Extensions zip et dom requises.');
        // XLSX indépendant du moteur PDF ; initialiser uniquement son dossier projet.
        $reflection=new \ReflectionClass(ApurementCvsExport::class);
        $service=$reflection->newInstanceWithoutConstructor();
        $reflection->getProperty('projectDir')->setValue($service,dirname(__DIR__,2));
        $g=ApurementCvs::calculer([['id'=>'d1','numero'=>'013-2003','volume'=>1500000000,'executions'=>[
            ['id'=>'e1','numero'=>'013-2024','volume'=>500000000,'lignes'=>[
                ['formule'=>'22-5420','kg'=>60000000,'ot'=>'25ME002','nature'=>'Formule'],
                ['formule'=>'=1+1','kg'=>40000000,'ot'=>'25ME003','nature'=>'Formule'],
            ]],
        ]]]);
        $bytes=$service->xlsx(['groupes'=>$g,'alertes'=>[],'note'=>ApurementCvs::NOTE,'editeLe'=>new \DateTimeImmutable('2026-12-09 15:00:00')]);
        $path=tempnam(sys_get_temp_dir(),'test-cv-');self::assertNotFalse($path);
        try {
            file_put_contents($path,$bytes);$zip=new \ZipArchive();self::assertTrue($zip->open($path));
            for($i=0;$i<$zip->numFiles;++$i) {
                $name=$zip->getNameIndex($i);if(!str_ends_with($name,'.xml')&&!str_ends_with($name,'.rels'))continue;
                $dom=new \DOMDocument();self::assertTrue($dom->loadXML($zip->getFromIndex($i)),'XML valide : '.$name);
            }
            $dom=new \DOMDocument();$dom->loadXML($zip->getFromName('xl/worksheets/sheet1.xml'));
            $x=new \DOMXPath($dom);$x->registerNamespace('s','http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            self::assertSame('J8-SUM(E8:E8)',$x->evaluate('string(//s:c[@r="F8"]/s:f)'));
            self::assertSame('440000.000',$x->evaluate('string(//s:c[@r="F8"]/s:v)'));
            self::assertSame('1400000.000',$x->evaluate('string(//s:c[@r="H9"]/s:v)'));
            self::assertSame('I8-E10',$x->evaluate('string(//s:c[@r="H10"]/s:f)'));
            self::assertSame('inlineStr',$x->evaluate('string(//s:c[@r="D9"]/@t)'));
            self::assertSame('=1+1',$x->evaluate('string(//s:c[@r="D9"]/s:is/s:t)'));
            self::assertSame('0',$x->evaluate('string(//s:sheetView/@showGridLines)'));
            self::assertGreaterThan(0,$x->query('//s:mergeCell[@ref="B8:B9"]')->length);
            $zip->close();
        } finally {if(is_file($path))unlink($path);}
    }
}
