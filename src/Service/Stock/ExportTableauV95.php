<?php
namespace App\Service\Stock;
use App\Services\pdfService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
final class ExportTableauV95
{
 public function __construct(private pdfService $pdf,#[Autowire('%kernel.project_dir%')] private string $dir) {}
 public function pdf(string $title,string $subtitle,array $headers,array $rows): string
 {
  $n=count($headers);$pdfRows=[];
  foreach($rows as $row){$cells=[];$segments=1;
   foreach(array_values($row) as $i=>$v){
    if(is_string($v)){$v=preg_replace('/\s+/u',' ',$v)??$v;$cells[$i]=[];for($o=0;$o<max(1,mb_strlen($v));$o+=100)$cells[$i][]=mb_substr($v,$o,100);}
    else $cells[$i]=[$v];
    $segments=max($segments,count($cells[$i]));
   }
   for($part=0;$part<$segments;$part++){$line=[];for($i=0;$i<$n;$i++)$line[]=$cells[$i][$part]??'';if($part>0&&$line[0]==='')$line[0]='Suite de la ligne précédente';$pdfRows[]=$line;}
  }
  return $this->pdf->genererTableau($title,$headers,array_fill(0,$n,277/$n),$pdfRows,'L',$subtitle);
 }
 private static function xml(string $s): string {return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/','',$s),ENT_XML1|ENT_QUOTES,'UTF-8');}
 private static function col(int $n): string {$s='';do{$s=chr(65+$n%26).$s;$n=intdiv($n,26)-1;}while($n>=0);return $s;}
 public function xlsx(string $title,string $subtitle,array $headers,array $rows): string
 {
  if(!class_exists(\ZipArchive::class))throw new \RuntimeException('Extension PHP zip requise.');
  $count=count($headers);$last=self::col($count-1);$xml='';$r=1;
  $text=static fn($ref,$v,$s)=>'<c r="'.$ref.'" s="'.$s.'" t="inlineStr"><is><t xml:space="preserve">'.self::xml((string)$v).'</t></is></c>';
  foreach(['CITRAC — Compagnie Ivoirienne de Transformation du Cacao',$title,$subtitle] as $v){$xml.='<row r="'.$r.'" ht="30" customHeight="1">'.$text('A'.$r,$v,1).'</row>';$r++;}
  $cells='';foreach($headers as $i=>$h)$cells.=$text(self::col($i).'4',$h,2);$xml.='<row r="4" ht="35" customHeight="1">'.$cells.'</row>';$r=5;
  foreach($rows as $row){$cells='';foreach(array_values($row) as $i=>$v){$ref=self::col($i).$r;$cells.=is_int($v)||is_float($v)?'<c r="'.$ref.'" s="3"><v>'.(is_finite((float)$v)?(string)$v:'0').'</v></c>':$text($ref,$v??'',0);}$xml.='<row r="'.$r.'" ht="34" customHeight="1">'.$cells.'</row>';$r++;}
  // Values use inlineStr, never formulas: imported labels cannot execute Excel formulas.
  $sheet='<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols><col min="1" max="'.$count.'" width="24" customWidth="1"/></cols><sheetData>'.$xml.'</sheetData><autoFilter ref="A4:'.$last.max(4,$r-1).'"/><mergeCells count="3"><mergeCell ref="A1:'.$last.'1"/><mergeCell ref="A2:'.$last.'2"/><mergeCell ref="A3:'.$last.'3"/></mergeCells><pageMargins left="0.3" right="0.3" top="0.4" bottom="0.4" header="0.2" footer="0.2"/><pageSetup orientation="landscape" paperSize="9" fitToWidth="1" fitToHeight="0"/><headerFooter><oddFooter>CITRAC — &amp;P / &amp;N</oddFooter></headerFooter></worksheet>';
  $styles='<?xml version="1.0"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.000000"/></numFmts><fonts count="3"><font><sz val="10"/><name val="Arial"/></font><font><b/><sz val="14"/><name val="Arial"/><color rgb="FF513222"/></font><font><b/><sz val="10"/><name val="Arial"/><color rgb="FFFFFFFF"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF513222"/></patternFill></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" applyAlignment="1"><alignment wrapText="1" vertical="center"/></xf><xf numFmtId="0" fontId="1" fillId="0" borderId="0"/><xf numFmtId="0" fontId="2" fillId="2" borderId="0" applyAlignment="1"><alignment wrapText="1"/></xf><xf numFmtId="164" fontId="0" fillId="0" borderId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
  $files=['[Content_Types].xml'=>'<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
  '_rels/.rels'=>'<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
  'xl/workbook.xml'=>'<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="CITRAC" sheetId="1" r:id="rId1"/></sheets><definedNames><definedName name="_xlnm.Print_Titles" localSheetId="0">CITRAC!$1:$4</definedName></definedNames></workbook>',
  'xl/_rels/workbook.xml.rels'=>'<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>', 'xl/worksheets/sheet1.xml'=>$sheet,'xl/styles.xml'=>$styles];
  $dir=$this->dir.'/var/cache/citrac-exports';if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))throw new \RuntimeException('Dossier export indisponible.');
  $path=tempnam($dir,'pdr-');if(!$path)throw new \RuntimeException('Fichier temporaire indisponible.');
  try{$z=new \ZipArchive();if($z->open($path,\ZipArchive::OVERWRITE)!==true)throw new \RuntimeException('XLSX impossible.');foreach($files as $name=>$bytes)$z->addFromString($name,$bytes);if(!$z->close())throw new \RuntimeException('XLSX incomplet.');return file_get_contents($path)?:throw new \RuntimeException('Lecture XLSX impossible.');}finally{if(is_file($path))unlink($path);}
 }
}
