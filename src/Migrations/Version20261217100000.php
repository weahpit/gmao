<?php

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * V123 : valeurs par défaut des casiers, arrondi des coins et fiches de
 * transfert de lots (stockage en casier ou empotage sur ordre de transport),
 * avec préparation par le magasinier et validation Direction Logistique / DG.
 */
final class Version20261217100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'V123 : défauts de casier (largeur, hauteur, arrondi) et fiches de transfert de lots validées.';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform), 'PostgreSQL requis.');

        $this->addSql('ALTER TABLE production.magasin_plan ADD COLUMN largeur_defaut integer NOT NULL DEFAULT 1000');
        $this->addSql('ALTER TABLE production.magasin_plan ADD COLUMN hauteur_defaut integer NOT NULL DEFAULT 800');
        $this->addSql('ALTER TABLE production.magasin_plan ADD COLUMN rayon_defaut integer NOT NULL DEFAULT 8');
        $this->addSql('ALTER TABLE production.magasin_plan ADD CONSTRAINT CHK_MAGASIN_PLAN_DEFAUT_TAILLE CHECK (largeur_defaut BETWEEN 300 AND 10000 AND hauteur_defaut BETWEEN 300 AND 10000)');
        $this->addSql('ALTER TABLE production.magasin_plan ADD CONSTRAINT CHK_MAGASIN_PLAN_DEFAUT_RAYON CHECK (rayon_defaut BETWEEN 0 AND 50)');

        $this->addSql('ALTER TABLE production.magasin_casier ADD COLUMN rayon integer NOT NULL DEFAULT 8');
        $this->addSql('ALTER TABLE production.magasin_casier ADD CONSTRAINT CHK_MAGASIN_CASIER_RAYON CHECK (rayon BETWEEN 0 AND 50)');

        $this->addSql(<<<'SQL'
            CREATE TABLE production.transfert_lot (
                id uuid NOT NULL,
                numero varchar(40) NOT NULL,
                type varchar(20) NOT NULL,
                statut varchar(20) NOT NULL DEFAULT 'BROUILLON',
                magasin_source_id uuid NOT NULL,
                commentaire text DEFAULT NULL,
                destination_casier_id uuid DEFAULT NULL,
                destination_dossier_id uuid DEFAULT NULL,
                cree_par varchar(180) NOT NULL,
                cree_le timestamp(0) without time zone NOT NULL,
                soumis_par varchar(180) DEFAULT NULL,
                soumis_le timestamp(0) without time zone DEFAULT NULL,
                valide_par varchar(180) DEFAULT NULL,
                valide_le timestamp(0) without time zone DEFAULT NULL,
                commentaire_validation text DEFAULT NULL,
                execute_par varchar(180) DEFAULT NULL,
                execute_le timestamp(0) without time zone DEFAULT NULL,
                PRIMARY KEY(id)
            )
            SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_TRANSFERT_LOT_NUMERO ON production.transfert_lot (numero)');
        $this->addSql('CREATE INDEX IDX_TRANSFERT_LOT_MAGASIN ON production.transfert_lot (magasin_source_id)');
        $this->addSql('CREATE INDEX IDX_TRANSFERT_LOT_STATUT ON production.transfert_lot (statut, cree_le)');
        $this->addSql('ALTER TABLE production.transfert_lot ADD CONSTRAINT FK_TRANSFERT_LOT_MAGASIN FOREIGN KEY (magasin_source_id) REFERENCES logistique.magasin (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE production.transfert_lot ADD CONSTRAINT FK_TRANSFERT_LOT_CASIER FOREIGN KEY (destination_casier_id) REFERENCES production.magasin_casier (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE production.transfert_lot ADD CONSTRAINT FK_TRANSFERT_LOT_DOSSIER FOREIGN KEY (destination_dossier_id) REFERENCES logistique.dossier (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql("ALTER TABLE production.transfert_lot ADD CONSTRAINT CHK_TRANSFERT_LOT_TYPE CHECK (type IN ('STOCKAGE','EMPOTAGE'))");
        $this->addSql("ALTER TABLE production.transfert_lot ADD CONSTRAINT CHK_TRANSFERT_LOT_STATUT CHECK (statut IN ('BROUILLON','EN_ATTENTE','VALIDE','REFUSE','EXECUTE'))");

        $this->addSql(<<<'SQL'
            CREATE TABLE production.transfert_lot_ligne (
                id uuid NOT NULL,
                transfert_id uuid NOT NULL,
                lot_id uuid NOT NULL,
                lot_numero varchar(40) NOT NULL,
                produit varchar(150) DEFAULT NULL,
                poids_kg double precision NOT NULL,
                execute_le timestamp(0) without time zone DEFAULT NULL,
                detail jsonb DEFAULT NULL,
                PRIMARY KEY(id)
            )
            SQL);
        $this->addSql('CREATE INDEX IDX_TRANSFERT_LOT_LIGNE_TRANSFERT ON production.transfert_lot_ligne (transfert_id)');
        $this->addSql('CREATE INDEX IDX_TRANSFERT_LOT_LIGNE_LOT ON production.transfert_lot_ligne (lot_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_TRANSFERT_LOT_LIGNE ON production.transfert_lot_ligne (transfert_id, lot_id)');
        $this->addSql('ALTER TABLE production.transfert_lot_ligne ADD CONSTRAINT FK_TRANSFERT_LOT_LIGNE_TRANSFERT FOREIGN KEY (transfert_id) REFERENCES production.transfert_lot (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE production.transfert_lot_ligne ADD CONSTRAINT FK_TRANSFERT_LOT_LIGNE_LOT FOREIGN KEY (lot_id) REFERENCES production.lot (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE production.transfert_lot_ligne ADD CONSTRAINT CHK_TRANSFERT_LOT_LIGNE_POIDS CHECK (poids_kg > 0)');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform), 'PostgreSQL requis.');
        $this->addSql('DROP TABLE production.transfert_lot_ligne');
        $this->addSql('DROP TABLE production.transfert_lot');
        $this->addSql('ALTER TABLE production.magasin_casier DROP CONSTRAINT CHK_MAGASIN_CASIER_RAYON');
        $this->addSql('ALTER TABLE production.magasin_casier DROP COLUMN rayon');
        $this->addSql('ALTER TABLE production.magasin_plan DROP CONSTRAINT CHK_MAGASIN_PLAN_DEFAUT_TAILLE');
        $this->addSql('ALTER TABLE production.magasin_plan DROP CONSTRAINT CHK_MAGASIN_PLAN_DEFAUT_RAYON');
        $this->addSql('ALTER TABLE production.magasin_plan DROP COLUMN rayon_defaut');
        $this->addSql('ALTER TABLE production.magasin_plan DROP COLUMN hauteur_defaut');
        $this->addSql('ALTER TABLE production.magasin_plan DROP COLUMN largeur_defaut');
    }
}
