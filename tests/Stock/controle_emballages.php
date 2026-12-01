<?php
/** Contrôles unitaires sans base : php tests/Stock/controle_emballages.php */
require_once dirname(__DIR__,2).'/src/Service/Stock/StockEmballagesService.php';
use App\Service\Stock\StockEmballagesService as Stock;
$tests=0;
function verifier(bool $ok,string $message): void {global $tests;++$tests;if(!$ok)throw new RuntimeException($message);}
function rejeter(callable $f,string $message): void {try{$f();}catch(InvalidArgumentException $e){verifier(true,$message);return;}verifier(false,$message);}
foreach(['0'=>0,'1'=>1,'4980'=>4980,'300000'=>300000,'2147483647'=>2147483647] as $v=>$expected)verifier(Stock::quantite((string)$v)===$expected,'Entier valide');
foreach(['-1','1.5','1e3','15 000','abc','2147483648','', '01'] as $v)rejeter(fn()=>Stock::quantite($v),'Entier invalide : '.$v);
verifier(Stock::date('2024-02-29')==='2024-02-29','Année bissextile');
foreach(['2025-02-29','2026-13-01','01/12/2026','2999-01-01'] as $v)rejeter(fn()=>Stock::date($v),'Date invalide : '.$v);
$source=json_decode(file_get_contents(dirname(__DIR__,2).'/docs/stocks-emballages-source.json'),true,512,JSON_THROW_ON_ERROR);
verifier(count($source['lignes'])===17,'17 lignes du référentiel');
$known=0;$blank=0;$totals=['SACHERIE'=>0,'PALETTES'=>0];$cells=[];
foreach($source['lignes'] as $l){$cells[$l['cellule']]=$l;verifier(isset(Stock::CATEGORIES[$l['famille']][$l['categorie']]),'Catégorie connue');if($l['quantite']===null){++$blank;continue;}++$known;$totals[$l['famille']]+=$l['quantite'];}
verifier($known===9 && $blank===8,'9 valeurs et 8 cellules vides');
verifier($totals['SACHERIE']===469980 && $totals['PALETTES']===308,'Totaux source');
verifier($cells['E5']['quantite']===0 && $cells['C13']['quantite']===null,'Zéro explicite distinct de cellule vide');
verifier($cells['C5']['observation']!=='' && $cells['E6']['observation']==='','Mention estimée uniquement CITRAC sacherie');
// V67 : six catégories actives ; la septième reste lisible pour les archives.
verifier(array_keys(Stock::CATEGORIES_ACTIVES['PALETTES'])===['ABIMEE','NEUVE','USAGEE'],'Trois catégories Palette');
verifier(array_keys(Stock::CATEGORIES_ACTIVES['SACHERIE'])===['BROUSSE','EXPORT','HS'],'Trois catégories Sacherie');
verifier(!isset(Stock::CATEGORIES_ACTIVES['SACHERIE']['NAVETTE'])&&isset(Stock::CATEGORIES['SACHERIE']['NAVETTE']),'NAVETTE historique conservée');
verifier(Stock::PROPRIETAIRES_DEFAUT===['CITRAC','IVCAO','SHAZA'],'Propriétaires demandés');
verifier(Stock::normaliserProprietaire('  citrac  ')==='CITRAC','Normalisation majuscules');
verifier(Stock::normaliserProprietaire('  nouveau   proprietaire  ')==='NOUVEAU PROPRIETAIRE','Normalisation espaces');
foreach(['','   ',str_repeat('X',101),"TEST\0"] as $nom)rejeter(fn()=>Stock::normaliserProprietaire($nom),'Propriétaire invalide');
echo $tests." contrôles unitaires OK. Les transactions PostgreSQL et les routes Symfony restent à tester séparément.\n";
