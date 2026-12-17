<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Fiches de transfert : destination par lot et option admin de restriction des lots d’un OT.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE production.transfert_lot_ligne ADD COLUMN IF NOT EXISTS destination_magasin_id UUID DEFAULT NULL');
        $this->addSql('ALTER TABLE production.transfert_lot_ligne ADD COLUMN IF NOT EXISTS destination_casier_id UUID DEFAULT NULL');

        $this->addSql(<<<'SQL'
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_transfert_lot_ligne_dest_magasin') THEN
        ALTER TABLE production.transfert_lot_ligne
            ADD CONSTRAINT fk_transfert_lot_ligne_dest_magasin
            FOREIGN KEY (destination_magasin_id) REFERENCES logistique.magasin (id) ON DELETE RESTRICT;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_transfert_lot_ligne_dest_casier') THEN
        ALTER TABLE production.transfert_lot_ligne
            ADD CONSTRAINT fk_transfert_lot_ligne_dest_casier
            FOREIGN KEY (destination_casier_id) REFERENCES production.magasin_casier (id) ON DELETE RESTRICT;
    END IF;
END $$;
SQL);

        $this->addSql('CREATE INDEX IF NOT EXISTS idx_transfert_lot_ligne_lot ON production.transfert_lot_ligne (lot_id)');

        $this->addSql(<<<'SQL'
CREATE TABLE IF NOT EXISTS production.transfert_option (
    id SMALLINT NOT NULL,
    restriction_ot BOOLEAN NOT NULL DEFAULT FALSE,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
    updated_by VARCHAR(180) NOT NULL,
    PRIMARY KEY (id)
)
SQL);
        $this->addSql("INSERT INTO production.transfert_option (id, restriction_ot, updated_at, updated_by) VALUES (1, FALSE, NOW(), 'installation') ON CONFLICT (id) DO NOTHING");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS production.transfert_option');
        $this->addSql('ALTER TABLE production.transfert_lot_ligne DROP CONSTRAINT IF EXISTS fk_transfert_lot_ligne_dest_casier');
        $this->addSql('ALTER TABLE production.transfert_lot_ligne DROP CONSTRAINT IF EXISTS fk_transfert_lot_ligne_dest_magasin');
        $this->addSql('ALTER TABLE production.transfert_lot_ligne DROP COLUMN IF EXISTS destination_casier_id');
        $this->addSql('ALTER TABLE production.transfert_lot_ligne DROP COLUMN IF EXISTS destination_magasin_id');
    }
}
