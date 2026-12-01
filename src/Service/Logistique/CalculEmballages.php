<?php

declare(strict_types=1);

namespace App\Service\Logistique;

/** Calcul theorique commun : poids net / poids net moyen d'un emballage. */
final class CalculEmballages
{
    public static function poidsUnitaire(\App\Entity\Production\Lot $lot): float
    {
        $net = (float) ($lot->getPnTh() ?? 0);
        $nb = (float) ($lot->getNbSacs() ?? 0);
        if ($net > 0 && $nb > 0) return $net / $nb;
        $produit = $lot->getCodeProduit();
        $netProduit = (float) ($produit?->getPoidsNetDefault() ?? 0);
        $nbProduit = (float) ($produit?->getNbDefault() ?? 0);
        return $netProduit > 0 && $nbProduit > 0 ? $netProduit / $nbProduit : 0.0;
    }

    public static function nombre(int $charge, int $netInitial, int $emballagesInitiaux, int $poidsRestant, int $emballagesRestants, ?float $poidsNetUnitaire = null): int
    {
        if ($charge <= 0) return 0;
        if ($netInitial <= 0 || $emballagesInitiaux <= 0) {
            throw new \InvalidArgumentException('Renseignez le poids net initial et le nombre d’emballages du lot avant le chargement (ou utilisez le mode vrac).');
        }
        if ($charge > $poidsRestant) {
            throw new \InvalidArgumentException('Le poids charge depasse le reliquat du lot.');
        }
        // Sur le dernier chargement, absorber les ecarts d'arrondi precedents.
        if ($charge === $poidsRestant) return max(0, $emballagesRestants);
        return min(max(0, $emballagesRestants), (int) round($poidsNetUnitaire !== null && $poidsNetUnitaire > 0 ? ($charge / 1000) / $poidsNetUnitaire : $charge * $emballagesInitiaux / $netInitial, 0, PHP_ROUND_HALF_UP));
    }
}
