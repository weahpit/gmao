<?php

namespace App\Service\Production;

use App\Entity\Logistique\Dossier;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\Exception as DbalException;

/**
 * Option d'administration des fiches de transfert.
 *
 * Lorsqu'elle est active, le chargement d'un ordre de transport ne propose
 * que les lots déjà réservés sur cet OT et ceux présents dans une fiche
 * d'empotage validée (ou exécutée) pour ce même OT.
 */
final class TransfertLotOption
{
    private const TABLE = 'production.transfert_option';

    public function __construct(private readonly Connection $db)
    {
    }

    public function tableDisponible(): bool
    {
        try {
            return $this->db->fetchOne('SELECT to_regclass(?)::text', [self::TABLE]) !== null;
        } catch (DbalException) {
            return false;
        }
    }

    public function restrictionOtActive(): bool
    {
        if (!$this->tableDisponible()) {
            return false;
        }

        try {
            return (bool) $this->db->fetchOne('SELECT restriction_ot FROM ' . self::TABLE . ' WHERE id = 1');
        } catch (DbalException) {
            return false;
        }
    }

    /**
     * Lots explicitement rattachés à cet OT par une fiche d'empotage validée
     * ou déjà exécutée.
     *
     * @return list<string>
     */
    public function idsLotsFichesValidees(Dossier $dossier): array
    {
        try {
            $rows = $this->db->fetchFirstColumn(
                "SELECT DISTINCT tl.lot_id::text FROM production.transfert_lot_ligne tl "
                . 'INNER JOIN production.transfert_lot t ON t.id = tl.transfert_id '
                . "WHERE t.type = 'EMPOTAGE' AND t.destination_dossier_id = :dossier AND t.statut IN ('VALIDE', 'EXECUTE')",
                ['dossier' => (string) $dossier->getId()]
            );
        } catch (DbalException) {
            return [];
        }

        return array_values(array_unique(array_map('strval', $rows)));
    }

    public function enregistrer(bool $active, string $auteur): void
    {
        if (!$this->tableDisponible()) {
            throw new \DomainException('L’option n’est pas installée : appliquez la mise à jour de la base avant de l’activer.');
        }

        $maintenant = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $this->db->executeStatement(
            'INSERT INTO ' . self::TABLE . ' (id, restriction_ot, updated_at, updated_by) VALUES (1, :actif, :le, :par) '
            . 'ON CONFLICT (id) DO UPDATE SET restriction_ot = EXCLUDED.restriction_ot, updated_at = EXCLUDED.updated_at, updated_by = EXCLUDED.updated_by',
            ['actif' => $active, 'le' => $maintenant, 'par' => mb_substr($auteur, 0, 180)]
        );
    }
}
