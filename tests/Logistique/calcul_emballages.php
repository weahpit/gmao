<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/Service/Logistique/CalculEmballages.php';

use App\Service\Logistique\CalculEmballages;

function verifier(int $attendu, int $obtenu, string $cas): void
{
    if ($attendu !== $obtenu) throw new RuntimeException($cas . ' : attendu ' . $attendu . ', obtenu ' . $obtenu);
    echo 'OK : ' . $cas . PHP_EOL;
}

// Toutes les masses sont en grammes, comme dans le service d'enregistrement.
verifier(154, CalculEmballages::nombre(10010000, 25025000, 385, 25025000, 385), 'Feves IVCAO : premier conteneur');
verifier(154, CalculEmballages::nombre(10010000, 25025000, 385, 15015000, 231), 'Feves IVCAO : deuxieme conteneur');
verifier(77, CalculEmballages::nombre(5005000, 25025000, 385, 5005000, 77), 'Feves IVCAO : dernier conteneur');
verifier(160, CalculEmballages::nombre(10010000, 25025000, 400, 25025000, 400), 'Feves CITRAC : reference propre au lot');
verifier(400, CalculEmballages::nombre(10000000, 20000000, 800, 20000000, 800), 'Masse : cartons');
verifier(10, CalculEmballages::nombre(10000000, 20000000, 20, 20000000, 20), 'Tourteau : big bags');
verifier(400, CalculEmballages::nombre(10000000, 20000000, 800, 20000000, 800), 'Beurre : cartons');
verifier(154, CalculEmballages::nombre(10000000, 25025000, 385, 25025000, 385), 'Arrondi a l’entier le plus proche');
verifier(2, CalculEmballages::nombre(500, 1000, 3, 1000, 3), 'Demi-unite arrondie vers le haut');
verifier(1, CalculEmballages::nombre(500, 1000, 3, 500, 1), 'Solde final apres arrondi');
verifier(0, CalculEmballages::nombre(0, 1000, 3, 1000, 3), 'Poids nul');
verifier(1, CalculEmballages::nombre(500, 1000, 3, 700, 1), 'Ne pas depasser les emballages restants');
foreach ([['reference absente', [1000, 0, 10, 1000, 10]], ['nombre absent', [1000, 1000, 0, 1000, 0]], ['depassement', [2000, 1000, 10, 1000, 10]]] as [$cas, $arguments]) {
    $refuse = false;
    try { CalculEmballages::nombre(...$arguments); } catch (InvalidArgumentException) { $refuse = true; }
    if (!$refuse) throw new RuntimeException('Le cas ' . $cas . ' doit etre refuse.');
    echo 'OK : rejet ' . $cas . PHP_EOL;
}
echo 'Tous les tests de calcul sont passes.' . PHP_EOL;

verifier(154, CalculEmballages::nombre(10010000, 25025000, 385, 25025000, 385, 65.0), 'Poids net charge / poids net sac explicite');
verifier(160, CalculEmballages::nombre(10010000, 25025000, 400, 25025000, 400, 62.5625), 'Poids net unitaire feves CITRAC');
