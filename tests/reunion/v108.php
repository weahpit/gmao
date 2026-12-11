<?php
require dirname(__DIR__,2).'/src/Service/Reunion/ContributionsCrV108.php';
use App\Service\Reunion\ContributionsCrV108 as C;
$fiche=['nom'=>'Test','lignes'=>[['valeur'=>'Corrigé','observation'=>'Avis AQ','valeur_participant'=>'Initial','observation_participant'=>'Avis participant','additif'=>'Suivi AQ']],'corrige_le'=>'2026-12-11'];
$rows=C::preparer([$fiche,['nom'=>'Historique','corrige_le'=>'2026-12-10','lignes'=>[['valeur'=>'Historique corrigé']]],['nom'=>'Non corrigée','corrige_le'=>null,'lignes'=>[['valeur'=>'Initial ancien','observation'=>'Observation ancienne']]]]);
if(!$rows[0]['lignes'][0]['origine_disponible']||$rows[0]['lignes'][0]['valeur_participant']!=='Initial'||!$rows[0]['lignes'][0]['corrige'])throw new RuntimeException('Versions confondues.');
if($rows[1]['lignes'][0]['origine_disponible'])throw new RuntimeException('Original historique inventé.');
if($rows[2]['lignes'][0]['valeur_participant']!=='Initial ancien')throw new RuntimeException('Ancienne contribution non corrigée perdue.');
echo "PASS V108 : versions séparées et limites historiques explicites.\n";
