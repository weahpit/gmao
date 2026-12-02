<?php
/** php tests/Informatique/controle_v69.php : validations pures et gardes structurelles, sans écriture en BDD. */
require dirname(__DIR__,2).'/vendor/autoload.php';
use App\Service\Informatique\GestionParc;
$n=0;
function verifier(bool $ok,string $libelle): void { global $n; ++$n; if(!$ok)throw new RuntimeException($libelle); }
function refus(callable $f,string $libelle): void { try{$f();}catch(DomainException $e){verifier(true,$libelle);return;}verifier(false,$libelle); }
verifier(GestionParc::date('')===null,'Date facultative');
verifier(GestionParc::date('2024-02-29')->format('Y-m-d')==='2024-02-29','Année bissextile');
foreach(['2026-02-29','2026-13-01','02/12/2026','2026-12-32','today'] as $v)refus(fn()=>GestionParc::date($v),'Date invalide refusée');
verifier(GestionParc::entier('0',0,10)===0,'Zéro');verifier(GestionParc::entier('10',0,10)===10,'Borne haute');
foreach(['-1','1.2','1e3','11','999999999999999999999','x'] as $v)refus(fn()=>GestionParc::entier($v,0,10),'Entier invalide');
verifier(GestionParc::texte(['nom'=>'  Équipement réel  '],'nom',50,true)==='Équipement réel','Texte nettoyé');
refus(fn()=>GestionParc::texte([],'nom',10,true),'Champ obligatoire');refus(fn()=>GestionParc::texte(['nom'=>'trop long'],'nom',3),'Longueur');refus(fn()=>GestionParc::texte(['nom'=>['x']],'nom',20),'Tableau refusé');
$r=dirname(__DIR__,2);
$c=file_get_contents($r.'/src/Controller/References/EditionReferencesController.php');
verifier(str_contains($c,"#[IsGranted('ROLE_ADMIN')]"),'Administration des références');verifier(str_contains($c,"name:'references_edition_supprimer',methods:['POST']"),'Suppression POST seule');verifier(str_contains($c,"'ref_delete_'"),'CSRF suppression');
$s=file_get_contents($r.'/src/Service/References/SuppressionReference.php');verifier(str_contains($s,'pg_constraint')&&str_contains($s,'FOR UPDATE'),'FK physiques sous verrou');verifier(!str_contains($s,'->remove('),'Pas de cascade ORM');
$m=file_get_contents($r.'/src/Migrations/Version20261202140000.php');
foreach(['it_affectation_active','it_installation_active','it_journal_verrou','it_licence_quota','it_materiel_verrou','it_intervention_controle'] as $g)verifier(str_contains($m,$g),'Protection BDD '.$g);
echo $n." contrôles purs/structurels V69 OK. Ceci ne valide pas les routes Symfony, les transactions, le schéma ou les permissions HTTP : suivre la recette PostgreSQL de la notice.\n";
