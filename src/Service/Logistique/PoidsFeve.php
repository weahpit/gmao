<?php

declare(strict_types=1);
namespace App\Service\Logistique;

use App\Entity\Production\Produit;

/**
 * Conversion des produits finis en poids fève.
 *
 * Les CV de déblocage et d’exécution sont exprimés en poids fève. Pour la
 * masse, le beurre et les tourteaux, le poids fève d’une formule est égal à
 * 1,25 × son tonnage. Les fèves et les autres produits restent à 1 pour 1.
 */
final class PoidsFeve
{
    public const RATIO = 1.25;

    /** Libellés (normalisés) des produits finis soumis à la conversion. */
    private const PRODUITS_FINIS = ['MASSE', 'BEURRE', 'TOURTEAU'];

    public static function estFini(?Produit $produit): bool
    {
        return self::estFiniLibelle($produit?->getLibelle());
    }

    public static function estFiniLibelle(?string $libelle): bool
    {
        $nom = self::normaliser($libelle);
        foreach (self::PRODUITS_FINIS as $motif) {
            if (str_contains($nom, $motif)) {
                return true;
            }
        }

        return false;
    }

    /** Poids fève en grammes. */
    public static function grammes(int $grammes, ?Produit $produit): int
    {
        return self::grammesLibelle($grammes, $produit?->getLibelle());
    }

    /** Poids fève en grammes, à partir du libellé du produit. */
    public static function grammesLibelle(int $grammes, ?string $libelle): int
    {
        return self::estFiniLibelle($libelle)
            ? (int) round($grammes * self::RATIO)
            : $grammes;
    }

    private static function normaliser(?string $libelle): string
    {
        $texte = strtr(mb_strtoupper(trim((string) $libelle)), [
            'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A',
            'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',
            'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O',
            'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U',
            'Ç' => 'C', 'Œ' => 'OE', 'Æ' => 'AE',
        ]);

        return (string) preg_replace('/[^A-Z0-9]+/', '', $texte);
    }
}
