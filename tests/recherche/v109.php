<?php
require dirname(__DIR__,2).'/src/Service/Reclamation/GestionReclamations.php';
require dirname(__DIR__,2).'/src/Service/Recherche/RechercheGlobaleV109.php';
use App\Service\Recherche\RechercheGlobaleV109 as R;
if(R::normaliser('Été à Noël')!=='ete a noel')throw new RuntimeException('Normalisation des accents incorrecte.');
$c=R::catalogue();if(count($c)!==13)throw new RuntimeException('Catalogue incomplet.');
foreach($c as $key=>$source){if(!preg_match('/^[a-z_]+\.[a-z_]+$/D',$source['table']))throw new RuntimeException('Table non sûre.');foreach($source['champs'] as $f)if(!preg_match('/^[a-z_]+$/D',$f)||in_array($f,['password','token','signature','pdf_base64','token_hash'],true))throw new RuntimeException('Champ non autorisé.');}
if($c['courriers']['roles']!==['ROLE_ADMIN','ROLE_COURRIER'])throw new RuntimeException('Portée courrier incorrecte.');
echo "PASS V109 : catalogue fermé, champs métier, accents et rôles courrier.\n";
