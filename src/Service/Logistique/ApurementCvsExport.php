<?php

declare(strict_types=1);
namespace App\Service\Logistique;

use App\Services\pdfService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** XLSX natif OOXML : ZipArchive uniquement, sans dépendance supplémentaire. */
final class ApurementCvsExport
{
    public const ENTETES=['N° CV DEBLOCAGE','N° CV EXECUTION','N° FORMULE','Tonnage Formule (kg)','Poids Fève (kg)','Solde CV EXECUTION','N° OT','Solde CV DEBLOCAGE'];
    public function __construct(private pdfService $pdf, #[Autowire('%kernel.project_dir%')] private string $projectDir) {}
    public function pdf(array $data): string
    {
        $tables=[];
        $kg=static fn($v)=>number_format($v/1000,3,',',' ');
        foreach($data['groupes'] as $g) {
            $rows=[];
            foreach($g['executions'] as $e)foreach($e['lignes'] as $l)$rows[]=[(string)$g['numero'].' ('.$kg($g['volume']).' kg)',(string)$e['numero'].' ('.$kg($e['volume']).' kg)',(string)$l['formule'],$kg($l['kg']),$kg($l['kgFeve']),$kg($l['resteExe']),(string)$l['ot'],$kg($l['resteDeb'])];
            if(!$rows)$rows[]=[(string)$g['numero'],'Aucune exécution','—','0,000','0,000','—','—',$kg($g['volume'])];
            $tables[]=['titre'=>'CV '.$g['numero'].' — consommé '.$kg($g['consomme']).' kg ; solde '.$kg($g['restant']).' kg ; à octroyer '.$kg($g['aOctroyer']).' kg','entetes'=>self::ENTETES,'poids'=>[15,15,14,12,12,17,12,15],'lignes'=>$rows,'align'=>['L','L','L','R','R','R','L','R']];
        }
        if(!$tables)$tables[]=['titre'=>'Aucun CV enregistré','entetes'=>self::ENTETES,'poids'=>[1,1,1,1,1,1,1,1],'lignes'=>[],'align'=>[]];
        if($data['alertes'])$tables[]=['titre'=>'Anomalies à vérifier (ensemble de la base)','entetes'=>['Avertissement'],'poids'=>[1],'lignes'=>array_map(static fn($a)=>[$a],$data['alertes']),'align'=>['L']];
        return $this->pdf->genererRapport('État des formules et apurement des CV','Édité le '.$data['editeLe']->format('d/m/Y H:i'),[['Unités','kg — précision 0,001 kg'],['Lecture',$data['note']]],$tables,'L');
    }
    private static function xml(string $s): string { return htmlspecialchars($s,ENT_XML1|ENT_QUOTES,'UTF-8'); }
    public function xlsx(array $data): string
    {
        if(!class_exists(\ZipArchive::class))throw new \RuntimeException('Extension PHP zip requise pour XLSX.');
        $rows=[];$merges=[];$r=1;
        $text=static fn(string $ref,string $v,int $style=0)=>'<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.self::xml(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/','',$v)).'</t></is></c>';
        $num=static fn(string $ref,int $g,int $style=3)=>'<c r="'.$ref.'" s="'.$style.'"><v>'.number_format($g/1000,3,'.','').'</v></c>';
        $formula=static fn(string $ref,string $f,int $g)=>'<c r="'.$ref.'" s="3"><f>'.self::xml($f).'</f><v>'.number_format($g/1000,3,'.','').'</v></c>';
        $add=function(string $cells,int $height=22)use(&$rows,&$r):int { $n=$r++;$rows[]='<row r="'.$n.'" ht="'.$height.'" customHeight="1">'.$cells.'</row>';return $n; };
        $logo=$this->projectDir.'/public/images/CITRAC.png';$hasLogo=is_file($logo);
        $add($text('D1','CITRAC — Compagnie Ivoirienne de Transformation du Cacao',1),35);$merges[]='D1:I1';
        $add($text('D2','État des formules et apurement des CV',1),30);$merges[]='D2:I2';
        $add($text('D3','Édité le '.$data['editeLe']->format('d/m/Y H:i').' | Source : base CITRAC | Unités : kg | Produits finis : poids fève = 1,25 × poids formule',4),22);$merges[]='D3:I3';
        $add($text('B4',$data['note'],4),48);$merges[]='B4:I4';
        $add($text('B5','',2),5);$merges[]='B5:I5';
        $add($text('B6','Détail des apurements',2),28);$merges[]='B6:I6';
        $cells='';foreach(self::ENTETES as $i=>$h)$cells.=$text(chr(66+$i).'7',$h,2);$add($cells,42);
        foreach($data['groupes'] as $g) {
            $startDeb=$r;
            foreach($g['executions'] as $e) {
                $startExe=$r;
                foreach($e['lignes'] as $l) {
                    $cells=$text('B'.$r,$r===$startDeb?$g['numero'].' ('.number_format($g['volume']/1000,3,',',' ').' kg)':'',5)
                        .$text('C'.$r,$r===$startExe?$e['numero'].' ('.number_format($e['volume']/1000,3,',',' ').' kg)':'',5)
                        .$text('D'.$r,(string)$l['formule']).$num('E'.$r,$l['kg']).$num('F'.$r,$l['kgFeve'])
                        .$formula('G'.$r,'K'.$r.'-SUM(F'.$startExe.':F'.$r.')',$l['resteExe'])
                        .$text('H'.$r,(string)$l['ot']).$formula('I'.$r,'J'.$r.'-SUM(F'.$startDeb.':F'.$r.')',$l['resteDeb'])
                        .$num('J'.$r,$g['volume']).$num('K'.$r,$e['volume']);
                    $add($cells,36);
                }
                if($r-1>$startExe)$merges[]='C'.$startExe.':C'.($r-1);
            }
            if($r===$startDeb)$add($text('B'.$r,$g['numero'],5).$text('C'.$r,'Aucune exécution').$num('E'.$r,0).$num('F'.$r,0).$formula('I'.$r,'J'.$r.'-F'.$r,$g['volume']).$num('J'.$r,$g['volume']),36);
            if($r-1>$startDeb)$merges[]='B'.$startDeb.':B'.($r-1);
            $end=$r-1;
            $add($text('B'.$r,'Total consommé / solde CV '.$g['numero'],2).$formula('E'.$r,'SUM(E'.$startDeb.':E'.$end.')',$g['consommeFormule']).$formula('F'.$r,'SUM(F'.$startDeb.':F'.$end.')',$g['consomme']).$formula('I'.$r,'J'.$startDeb.'-F'.$r,$g['restant']),28);$merges[]='B'.($r-1).':D'.($r-1);
            $add($text('B'.$r,'Solde disponible à octroyer aux exécutions (distinct de l’apurement)',4).$num('J'.$r,$g['octroye']).$formula('I'.$r,'J'.$startDeb.'-J'.$r,$g['aOctroyer']),30);$merges[]='B'.($r-1).':H'.($r-1);
        }
        if(!$data['groupes']) { $add($text('B'.$r,'Aucun CV enregistré.'),24);$merges[]='B'.($r-1).':I'.($r-1); }
        if($data['alertes']) {
            $add($text('B'.$r,'Anomalies à vérifier (ensemble de la base)',2),28);$merges[]='B'.($r-1).':I'.($r-1);
            foreach($data['alertes'] as $a) { $add($text('B'.$r,$a,4),36);$merges[]='B'.($r-1).':I'.($r-1); }
        }
        $sheet='<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><sheetViews><sheetView workbookViewId="0" showGridLines="0"><pane ySplit="7" topLeftCell="B8" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols><col min="1" max="1" width="3" customWidth="1"/><col min="2" max="3" width="25" customWidth="1"/><col min="4" max="4" width="27" customWidth="1"/><col min="5" max="6" width="24" customWidth="1"/><col min="7" max="7" width="24" customWidth="1"/><col min="8" max="8" width="24" customWidth="1"/><col min="9" max="9" width="25" customWidth="1"/><col min="10" max="11" width="15" hidden="1" customWidth="1"/></cols><sheetData>'.implode('',$rows).'</sheetData><mergeCells count="'.count($merges).'">'.implode('',array_map(static fn($m)=>'<mergeCell ref="'.$m.'"/>',$merges)).'</mergeCells><conditionalFormatting sqref="G8:G'.($r-1).' I8:I'.($r-1).'"><cfRule type="cellIs" dxfId="0" priority="1" operator="lessThan"><formula>0</formula></cfRule></conditionalFormatting><printOptions horizontalCentered="1"/><pageMargins left="0.25" right="0.25" top="0.5" bottom="0.5" header="0.2" footer="0.2"/><pageSetup orientation="landscape" paperSize="9" fitToWidth="1" fitToHeight="0"/><headerFooter><oddFooter>'.self::xml('CITRAC — &P / &N').'</oddFooter></headerFooter>'.($hasLogo?'<drawing r:id="rId1"/>':'').'</worksheet>';
        $types='<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'.($hasLogo?'<Default Extension="png" ContentType="image/png"/><Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>':'').'</Types>';
        $styles='<?xml version="1.0"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.000"/></numFmts><fonts count="4"><font><sz val="11"/><name val="Arial"/></font><font><b/><sz val="16"/><color rgb="FF5A371E"/><name val="Georgia"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Arial"/></font><font><i/><sz val="10"/><color rgb="FF666666"/><name val="Arial"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF5A371E"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="2"><border/><border><left style="thin"><color rgb="FFE0D6CE"/></left><right style="thin"><color rgb="FFE0D6CE"/></right><top style="thin"><color rgb="FFE0D6CE"/></top><bottom style="thin"><color rgb="FFE0D6CE"/></bottom></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="6"><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf><xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles><dxfs count="1"><dxf><font><color rgb="FFC62828"/></font></dxf></dxfs></styleSheet>';
        $files=['[Content_Types].xml'=>$types,'_rels/.rels'=>'<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml'=>'<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Apurement CV" sheetId="1" r:id="rId1"/></sheets><definedNames><definedName name="_xlnm.Print_Titles" localSheetId="0">\'Apurement CV\'!$1:$7</definedName><definedName name="_xlnm.Print_Area" localSheetId="0">\'Apurement CV\'!$B$1:$I$'.($r-1).'</definedName></definedNames><calcPr calcId="191029" fullCalcOnLoad="1"/></workbook>',
        'xl/_rels/workbook.xml.rels'=>'<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>', 'xl/styles.xml'=>$styles,'xl/worksheets/sheet1.xml'=>$sheet];
        if($hasLogo) {
            $size=getimagesize($logo);$cx=1300000;$cy=$size?(int)round($cx*$size[1]/$size[0]):650000;
            if($cy>900000) { $cx=(int)round($cx*900000/$cy);$cy=900000; }
            $files['xl/worksheets/_rels/sheet1.xml.rels']='<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/></Relationships>';
            $files['xl/drawings/_rels/drawing1.xml.rels']='<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/logo.png"/></Relationships>';
            $files['xl/drawings/drawing1.xml']='<?xml version="1.0"?><xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><xdr:oneCellAnchor><xdr:from><xdr:col>1</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from><xdr:ext cx="'.$cx.'" cy="'.$cy.'"/><xdr:pic><xdr:nvPicPr><xdr:cNvPr id="1" name="Logo CITRAC"/><xdr:cNvPicPr/></xdr:nvPicPr><xdr:blipFill><a:blip xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:embed="rId1"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill><xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$cx.'" cy="'.$cy.'"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:oneCellAnchor></xdr:wsDr>';
            $files['xl/media/logo.png']=file_get_contents($logo);
        }
        $path=tempnam(sys_get_temp_dir(),'citrac-cv-');if($path===false)throw new \RuntimeException('Fichier temporaire indisponible.');
        try {
            $zip=new \ZipArchive();if($zip->open($path,\ZipArchive::OVERWRITE)!==true)throw new \RuntimeException('Création XLSX impossible.');
            foreach($files as $name=>$content)if(!$zip->addFromString($name,$content))throw new \RuntimeException('Écriture XLSX impossible.');
            if(!$zip->close())throw new \RuntimeException('Finalisation XLSX impossible.');
            $bytes=file_get_contents($path);if($bytes===false)throw new \RuntimeException('Lecture XLSX impossible.');return $bytes;
        } finally { if(is_file($path))unlink($path); }
    }
}
