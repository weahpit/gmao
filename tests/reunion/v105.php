<?php
require dirname(__DIR__,2).'/src/Service/Reunion/OrdrePassageV105.php';
require dirname(__DIR__,2).'/src/Service/Production/PeriodeProductionV105.php';
use App\Service\Reunion\OrdrePassageV105 as O;
use App\Service\Production\PeriodeProductionV105 as P;
function controle105(bool $condition,string $message): void {if(!$condition)throw new RuntimeException($message);}
controle105(P::valider('2024-02-29','2024-02-29')['production_fin']==='2024-02-29','Date bissextile et bornes égales');
controle105(P::valider('','2026-12-11')['production_debut']==='','Borne ouverte');
foreach([['2026-02-29',''],['2026-12-12','2026-12-11'],[['x'],'']] as $v){try{P::valider(...$v);throw new RuntimeException('Période invalide acceptée');}catch(DomainException $e){}}
$invites=[['nom'=>'Alpha','email'=>' ALPHA@EXAMPLE.TEST '],['nom'=>'Zulu','email'=>'zulu@example.test'],['nom'=>'Beta','email'=>'beta@example.test']];
controle105(array_column(O::classement($invites,['zulu@example.test'=>1,'beta@example.test'=>1,'alpha@example.test'=>2]),'nom')===['Beta','Zulu','Alpha'],'Rangs, égalités et normalisation e-mail');
controle105(array_column(O::classement($invites,['zulu@example.test'=>1]),'nom')===['Zulu','Alpha','Beta'],'Sans rang après les rangs');
echo 'PASS V105 : dates, bornes ouvertes, entrées invalides, classement et égalités.'.PHP_EOL;
