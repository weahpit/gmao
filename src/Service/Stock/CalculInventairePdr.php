<?php
namespace App\Service\Stock;

use App\Entity\MouvementEquipement;

/** Calcul de lecture seulement : ne modifie ni les mouvements ni le stock. */
final class CalculInventairePdr
{
    public function quantite(MouvementEquipement $m): float
    {
        // qte est physique ; value peut avoir été remplacé par un montant financier.
        if ($m->getQte() !== null) {
            $q = (float) $m->getQte();
        } elseif ($m->getStockAvant() !== null && $m->getStockApres() !== null) {
            $q = abs((float) $m->getStockApres() - (float) $m->getStockAvant());
        } else {
            // Compatibilité avec les mouvements historiques ne renseignant que value.
            $q = (float) ($m->getValue() ?? 0);
        }
        if (!is_finite($q) || $q < 0) {
            throw new \DomainException('Quantité de mouvement invalide : ' . (string) $m->getId());
        }
        return $q;
    }

    public function date(MouvementEquipement $m): ?\DateTimeInterface
    {
        return $m->getDateOperation() ?? $m->getCreatedAt();
    }

    public function statut(float $qte, float $seuil): string
    {
        if ($qte < 0) return 'ANOMALIE';
        if ($qte == 0.0) return 'RUPTURE';
        return $qte <= $seuil ? 'ALERTE' : 'DISPONIBLE';
    }

    /** @param iterable<MouvementEquipement> $mouvements */
    public function calculer(iterable $mouvements, \DateTimeInterface $date): array
    {
        $entree = 0.0; $sortie = 0.0; $anomalies = 0; $anciens = 0;
        foreach ($mouvements as $m) {
            $operation = $this->date($m);
            if (!$operation) { $anomalies++; continue; }
            if ($operation->format('Y-m-d') > $date->format('Y-m-d')) continue;
            if (!in_array($m->getTypeMvt(), ['1', '2'], true)) { $anomalies++; continue; }
            try { $qte = $this->quantite($m); } catch (\DomainException) { $anomalies++; continue; }
            if ($m->getQte() === null && ($m->getStockAvant() === null || $m->getStockApres() === null)) $anciens++;
            if ($m->getTypeMvt() === '1') $entree += $qte; else $sortie += $qte;
        }
        return ['entree' => round($entree, 6), 'sortie' => round($sortie, 6),
            'actuel' => round($entree - $sortie, 6), 'anomalies' => $anomalies, 'anciens' => $anciens];
    }
}
