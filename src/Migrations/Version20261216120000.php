<?php

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * V122 : magasinage des lots — plans de magasins, casiers dessinés et journal
 * des entrées / sorties / déplacements (historique et disponibilité à une date).
 */
final class Version20261216120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'V122 : plans de magasins, casiers de stockage et journal du magasinage des lots.';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform), 'PostgreSQL requis.');

        $this->addSql(<<<'SQL'
            CREATE TABLE production.magasin_plan (
                id uuid NOT NULL,
                magasin_id uuid NOT NULL,
                type_magasin varchar(20) NOT NULL DEFAULT 'FEVES',
                titre varchar(120) NOT NULL,
                largeur integer NOT NULL DEFAULT 1600,
                hauteur integer NOT NULL DEFAULT 1000,
                cree_le timestamp(0) without time zone NOT NULL,
                maj_le timestamp(0) without time zone NOT NULL,
                PRIMARY KEY(id)
            )
            SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_MAGASIN_PLAN_MAGASIN ON production.magasin_plan (magasin_id)');
        $this->addSql('ALTER TABLE production.magasin_plan ADD CONSTRAINT FK_MAGASIN_PLAN_MAGASIN FOREIGN KEY (magasin_id) REFERENCES logistique.magasin (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql("ALTER TABLE production.magasin_plan ADD CONSTRAINT CHK_MAGASIN_PLAN_TAILLE CHECK (largeur BETWEEN 200 AND 6000 AND hauteur BETWEEN 200 AND 6000)");
        $this->addSql("ALTER TABLE production.magasin_plan ADD CONSTRAINT CHK_MAGASIN_PLAN_TYPE CHECK (type_magasin IN ('FEVES','MASSE','BEURRE','TOURTEAU','AUTRE'))");

        $this->addSql(<<<'SQL'
            CREATE TABLE production.magasin_casier (
                id uuid NOT NULL,
                plan_id uuid NOT NULL,
                nom varchar(40) NOT NULL,
                x integer NOT NULL DEFAULT 0,
                y integer NOT NULL DEFAULT 0,
                largeur integer NOT NULL DEFAULT 1000,
                hauteur integer NOT NULL DEFAULT 800,
                lot_id uuid DEFAULT NULL,
                place_le timestamp(0) without time zone DEFAULT NULL,
                cree_le timestamp(0) without time zone NOT NULL,
                maj_le timestamp(0) without time zone NOT NULL,
                PRIMARY KEY(id)
            )
            SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_MAGASIN_CASIER_NOM ON production.magasin_casier (plan_id, nom)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_MAGASIN_CASIER_LOT ON production.magasin_casier (lot_id) WHERE lot_id IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_MAGASIN_CASIER_PLAN ON production.magasin_casier (plan_id)');
        $this->addSql('ALTER TABLE production.magasin_casier ADD CONSTRAINT FK_MAGASIN_CASIER_PLAN FOREIGN KEY (plan_id) REFERENCES production.magasin_plan (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE production.magasin_casier ADD CONSTRAINT FK_MAGASIN_CASIER_LOT FOREIGN KEY (lot_id) REFERENCES production.lot (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE production.magasin_casier ADD CONSTRAINT CHK_MAGASIN_CASIER_POS CHECK (x BETWEEN 0 AND 10000 AND y BETWEEN 0 AND 10000)');
        $this->addSql('ALTER TABLE production.magasin_casier ADD CONSTRAINT CHK_MAGASIN_CASIER_TAILLE CHECK (largeur BETWEEN 200 AND 10000 AND hauteur BETWEEN 200 AND 10000)');

        $this->addSql(<<<'SQL'
            CREATE TABLE production.magasin_casier_journal (
                id uuid NOT NULL,
                casier_id uuid DEFAULT NULL,
                casier_nom varchar(40) NOT NULL,
                lot_id uuid DEFAULT NULL,
                lot_numero varchar(40) DEFAULT NULL,
                action varchar(20) NOT NULL,
                poids_kg double precision DEFAULT NULL,
                detail jsonb DEFAULT NULL,
                auteur varchar(180) DEFAULT NULL,
                cree_le timestamp(0) without time zone NOT NULL,
                PRIMARY KEY(id)
            )
            SQL);
        $this->addSql('CREATE INDEX IDX_MAG_CASIER_JOURNAL_DATE ON production.magasin_casier_journal (cree_le)');
        $this->addSql('CREATE INDEX IDX_MAG_CASIER_JOURNAL_LOT ON production.magasin_casier_journal (lot_id)');
        $this->addSql('CREATE INDEX IDX_MAG_CASIER_JOURNAL_CASIER ON production.magasin_casier_journal (casier_id)');
        $this->addSql('ALTER TABLE production.magasin_casier_journal ADD CONSTRAINT FK_MAG_CASIER_JOURNAL_CASIER FOREIGN KEY (casier_id) REFERENCES production.magasin_casier (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE production.magasin_casier_journal ADD CONSTRAINT FK_MAG_CASIER_JOURNAL_LOT FOREIGN KEY (lot_id) REFERENCES production.lot (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql("ALTER TABLE production.magasin_casier_journal ADD CONSTRAINT CHK_MAG_CASIER_JOURNAL_ACTION CHECK (action IN ('ENTREE','SORTIE','DEPLACEMENT'))");
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform), 'PostgreSQL requis.');
        $this->addSql('DROP TABLE production.magasin_casier_journal');
        $this->addSql('DROP TABLE production.magasin_casier');
        $this->addSql('DROP TABLE production.magasin_plan');
    }
}
