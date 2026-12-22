<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Interventions GMAO ciblant une machine du parc et/ou un composant (organe) et/ou une pièce PDR.
 *
 * Migration idempotente : ajoute uniquement des colonnes et contraintes
 * facultatives, sans toucher aux dossiers existants.
 */
final class Version20261222120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Cible d’intervention GMAO : machine du parc et composant / organe (idempotent).';
    }

    public function up(Schema $schema): void
    {
        foreach (['maintenance.gmao_dossier', 'maintenance.fiche_intervention'] as $table) {
            $this->addSql(sprintf('ALTER TABLE IF EXISTS %s ADD COLUMN IF NOT EXISTS machine_id UUID', $table));
            $this->addSql(sprintf('ALTER TABLE IF EXISTS %s ADD COLUMN IF NOT EXISTS organe_id UUID', $table));
        }

        $this->addSql("CREATE INDEX IF NOT EXISTS idx_gm_dossier_machine ON maintenance.gmao_dossier (machine_id)");
        $this->addSql("CREATE INDEX IF NOT EXISTS idx_gm_dossier_organe ON maintenance.gmao_dossier (organe_id)");
        $this->addSql("CREATE INDEX IF NOT EXISTS idx_fiche_intervention_machine ON maintenance.fiche_intervention (machine_id)");
        $this->addSql("CREATE INDEX IF NOT EXISTS idx_fiche_intervention_organe ON maintenance.fiche_intervention (organe_id)");

        $this->addSql(<<<'SQL'
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = 'maintenance' AND table_name = 'gmao_dossier')
       AND EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = 'public' AND table_name = 'equipement')
       AND NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_gm_dossier_machine') THEN
        ALTER TABLE maintenance.gmao_dossier
            ADD CONSTRAINT fk_gm_dossier_machine FOREIGN KEY (machine_id)
            REFERENCES public.equipement (id) ON DELETE SET NULL;
    END IF;
END $$;
SQL);
        $this->addSql(<<<'SQL'
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = 'maintenance' AND table_name = 'gmao_dossier')
       AND EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = 'maintenance' AND table_name = 'machine_organe')
       AND NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_gm_dossier_organe') THEN
        ALTER TABLE maintenance.gmao_dossier
            ADD CONSTRAINT fk_gm_dossier_organe FOREIGN KEY (organe_id)
            REFERENCES maintenance.machine_organe (id) ON DELETE SET NULL;
    END IF;
END $$;
SQL);
        $this->addSql(<<<'SQL'
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = 'maintenance' AND table_name = 'fiche_intervention')
       AND EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = 'public' AND table_name = 'equipement')
       AND NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_fiche_intervention_machine') THEN
        ALTER TABLE maintenance.fiche_intervention
            ADD CONSTRAINT fk_fiche_intervention_machine FOREIGN KEY (machine_id)
            REFERENCES public.equipement (id) ON DELETE SET NULL;
    END IF;
END $$;
SQL);
        $this->addSql(<<<'SQL'
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = 'maintenance' AND table_name = 'fiche_intervention')
       AND EXISTS (SELECT 1 FROM information_schema.tables WHERE table_schema = 'maintenance' AND table_name = 'machine_organe')
       AND NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_fiche_intervention_organe') THEN
        ALTER TABLE maintenance.fiche_intervention
            ADD CONSTRAINT fk_fiche_intervention_organe FOREIGN KEY (organe_id)
            REFERENCES maintenance.machine_organe (id) ON DELETE SET NULL;
    END IF;
END $$;
SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE IF EXISTS maintenance.gmao_dossier DROP CONSTRAINT IF EXISTS fk_gm_dossier_machine');
        $this->addSql('ALTER TABLE IF EXISTS maintenance.gmao_dossier DROP CONSTRAINT IF EXISTS fk_gm_dossier_organe');
        $this->addSql('ALTER TABLE IF EXISTS maintenance.fiche_intervention DROP CONSTRAINT IF EXISTS fk_fiche_intervention_machine');
        $this->addSql('ALTER TABLE IF EXISTS maintenance.fiche_intervention DROP CONSTRAINT IF EXISTS fk_fiche_intervention_organe');
        $this->addSql('ALTER TABLE IF EXISTS maintenance.gmao_dossier DROP COLUMN IF EXISTS machine_id');
        $this->addSql('ALTER TABLE IF EXISTS maintenance.gmao_dossier DROP COLUMN IF EXISTS organe_id');
        $this->addSql('ALTER TABLE IF EXISTS maintenance.fiche_intervention DROP COLUMN IF EXISTS machine_id');
        $this->addSql('ALTER TABLE IF EXISTS maintenance.fiche_intervention DROP COLUMN IF EXISTS organe_id');
    }
}
