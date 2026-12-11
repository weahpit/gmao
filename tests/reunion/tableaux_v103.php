<?php
use App\Service\Reunion\TableauParticipantsV103 as T;
require dirname(__DIR__,2).'/src/Service/Reunion/TableauParticipantsV103.php';
function ok(bool $condition,string $message): void {if(!$condition)throw new RuntimeException($message);}
$rows=[];for($i=0;$i<30;$i++)$rows[]=['rubrique'=>'Rubrique '.($i+1),'valeur'=>'Valeur '.$i,'observation'=>'Observation '.$i,'additif'=>'AQ '.$i];
$input=[['nom'=>'Participant complet','lignes'=>$rows],['nom'=>'Texte long & accents','valide_le'=>'x','lignes'=>[['rubrique'=>'Suivi cacao','valeur'=>str_repeat("Production 25 tonnes — fèves conformes.\n",35),'observation'=>str_repeat('Observation détaillée avec contrôle qualité et suivi. ',40),'additif'=>"AQ : à confirmer <contrôle> & suite."]]]];
$pages=T::pages($input);ok(count($pages)>3,'continuation expected');
foreach($input as $index=>$invite){$out=array_values(array_filter($pages,fn($p)=>$p['participant']===$index));ok(count($out)>1,'multiple participant pages');foreach($out as $n=>$p){ok($p['suite']===$n+1&&$p['total']===count($out),'continuation labels');ok(array_sum(array_column($p['lignes'],'hauteur'))<=T::CORPS,'table stays inside body');}
foreach($invite['lignes'] as $i=>$row){$fragments=[];foreach($out as $p)foreach($p['lignes'] as $fragment)if($fragment['rubrique_index']===$i)$fragments[]=$fragment;foreach(['valeur','observation','additif'] as $key)ok(implode('',array_column($fragments,$key))===($row[$key]??''),'exact preservation '.$key);}}
try{T::pages([]);throw new RuntimeException('empty accepted');}catch(DomainException $e){}
try{T::pages(array_fill(0,501,['nom'=>'Cap','lignes'=>[]]));throw new RuntimeException('cap accepted');}catch(DomainException $e){}
echo 'PASS V103 pagination, preservation, bounds and guards'.PHP_EOL;
