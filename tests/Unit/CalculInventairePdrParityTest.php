<?php
// Exécution sans PHPUnit : vérifie les règles critiques du service d'inventaire.
// php tests/Unit/CalculInventairePdrParityTest.php
require __DIR__ . '/../../src/Entity/MouvementEquipement.php';
require __DIR__ . '/../../src/Service/Stock/CalculInventairePdr.php';

use App\Entity\MouvementEquipement;
use App\Service\Stock\CalculInventairePdr;

$echecs = 0;
function verifier(string $nom, mixed $attendu, mixed $obtenu): void
{
    global $echecs;
    if ($attendu === $obtenu) { echo "OK  $nom\n"; return; }
    $echecs++;
    echo "ECHEC $nom : attendu " . var_export($attendu, true) . ', obtenu ' . var_export($obtenu, true) . "\n";
}
function mvt(string $type, ?float $qte, float $value, string $date = '2026-12-08'): MouvementEquipement
{
    return (new MouvementEquipement())->setTypeMvt($type)->setQte($qte)->setValue($value)
        ->setCreatedAt(new \DateTimeImmutable('2026-12-10'))->setDateOperation(new \DateTime($date));
}
$c = new CalculInventairePdr();
verifier('qte prioritaire sur le montant', 3.0, $c->quantite(mvt('1', 3, 30000)));
verifier('ancienne valeur conservée', 4.0, $c->quantite(mvt('1', null, 4)));
verifier('delta stock avant/après', 3.0, $c->quantite(mvt('2', null, 90000)->setStockAvant(12)->setStockApres(9)));
verifier('quantité nulle non remplacée', 0.0, $c->quantite(mvt('1', 0, 50000)));
$r = $c->calculer([mvt('1', 10, 100000), mvt('2', 3, 30000)], new \DateTimeImmutable('2026-12-08'));
verifier('entrées', 10.0, $r['entree']); verifier('sorties', 3.0, $r['sortie']); verifier('solde', 7.0, $r['actuel']);
verifier('futur exclu', 0.0, $c->calculer([mvt('1', 7, 7, '2026-12-09')], new \DateTimeImmutable('2026-12-08'))['actuel']);
verifier('date de création de secours', 7.0, $c->calculer([mvt('1', 7, 7)->setDateOperation(null)->setCreatedAt(new \DateTimeImmutable('2026-12-07'))], new \DateTimeImmutable('2026-12-08'))['actuel']);
verifier('négatif non masqué', -5.0, $c->calculer([mvt('2', 5, 5)], new \DateTimeImmutable('2026-12-08'))['actuel']);
verifier('anomalie négative', 1, $c->calculer([mvt('1', -3, 3)], new \DateTimeImmutable('2026-12-08'))['anomalies']);
verifier('type inconnu non compté', 1, $c->calculer([mvt('X', 3, 3)], new \DateTimeImmutable('2026-12-08'))['anomalies']);
verifier('ancienne valeur signalée', 1, $c->calculer([mvt('1', null, 3)], new \DateTimeImmutable('2026-12-08'))['anciens']);
verifier('rupture à zéro', 'RUPTURE', $c->statut(0, 5));
verifier('alerte à 1', 'ALERTE', $c->statut(1, 5));
verifier('alerte égale au seuil', 'ALERTE', $c->statut(5, 5));
verifier('disponible au-dessus', 'DISPONIBLE', $c->statut(6, 5));
verifier('seuil nul : 1 disponible', 'DISPONIBLE', $c->statut(1, 0));
verifier('négatif anomalie', 'ANOMALIE', $c->statut(-1, 5));
echo $echecs === 0 ? "TOUT OK\n" : "$echecs échec(s)\n";
exit($echecs === 0 ? 0 : 1);
