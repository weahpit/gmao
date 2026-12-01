<?php
/** À exécuter dans le projet Symfony : php tests/Stock/controle_exports_v68.php */
require dirname(__DIR__,2).'/vendor/autoload.php';
use App\Controller\Stock\StocksEmballagesController;
$csv=new ReflectionMethod(StocksEmballagesController::class,'csvValeur');
$nombre=new ReflectionMethod(StocksEmballagesController::class,'nombreExport');
$date=new ReflectionMethod(StocksEmballagesController::class,'dateExport');
$n=0;
function controler(bool $ok,string $message): void {global $n;++$n;if(!$ok)throw new RuntimeException($message);}
foreach(['=SUM(A1:A2)','+1','-1','@TEST',"  =SUM(A1:A2)","\t=1"] as $texte)controler($csv->invoke(null,$texte)==="'".$texte,'Neutralisation formule CSV');
foreach(['CITRAC','SHAZA','100','0','motif; référence','échantillon'] as $texte)controler($csv->invoke(null,$texte)===$texte,'Texte CSV conservé');
controler($csv->invoke(null,null)==='','Null CSV vide');
controler($nombre->invoke(null,null)==='Non renseigné','Cellule non inventoriée');
controler($nombre->invoke(null,0)==='0','Zéro explicitement conservé');
controler($nombre->invoke(null,469980)==='469 980','Nombre entier unités');
controler($date->invoke(null,'2026-12-01')==='01/12/2026','Date française');
controler($date->invoke(null,null)==='—','Date absente');
// Contrôles de non-régression structurels ; ne remplacent pas un test HTTP authentifié.
$controleur=file_get_contents(dirname(__DIR__,2).'/src/Controller/Logistique/OperationsLogistiquesController.php');
controler(str_contains($controleur,"!$"."this->isGranted('ROLE_ADMIN')&&!$"."this->isGranted('ROLE_DG')"),'Garde serveur ADMIN/DG');
controler(str_contains($controleur,"'peut_supprimer'=>$"."this->isGranted('ROLE_ADMIN')||$"."this->isGranted('ROLE_DG')"),'Droits transmis à la vue');
$vue=file_get_contents(dirname(__DIR__,2).'/templates/logistique/gestion/cvs_formules.html.twig');
controler(substr_count($vue,'{% if peut_supprimer %}<td><form method="post" class="cv-delete-form">')===3,'Trois cellules de suppression protégées');
echo $n." contrôles helpers exports et gardes structurelles OK. Vérifier séparément les filtres, transactions, fichiers PDF et CSV sur PostgreSQL.\n";
