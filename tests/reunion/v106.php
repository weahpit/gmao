<?php
require dirname(__DIR__,2).'/src/Service/Reunion/CreationReunionV106.php';
use App\Service\Reunion\CreationReunionV106 as C;
$date=C::date('2024-02-29T10:15');if($date->format('Y-m-d H:i')!=='2024-02-29 10:15'||$date->getTimezone()->getName()!=='Africa/Abidjan')throw new RuntimeException('Date valide ou fuseau incorrect.');
foreach(['2026-02-29T10:00','2026-12-11garbage','next Monday','2026-13-01T08:00'] as $value){try{C::date($value);throw new RuntimeException('Date invalide acceptée.');}catch(DomainException $e){}}
echo 'PASS V106 : date réelle, année bissextile et fuseau Abidjan.'.PHP_EOL;
