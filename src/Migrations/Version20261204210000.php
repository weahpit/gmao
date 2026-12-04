<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204210000 extends AbstractMigration
{
    public function getDescription(): string { return 'V80 : fichier Instructions facultatif sur les dossiers, stockage privé.'; }
    public function isTransactional(): bool { return true; }
    public function up(Schema $schema): void
    {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
        $this->abortIf($this->connection->fetchOne('SELECT to_regclass(?)::text',['logistique.dossier'])===null,'La table dossier doit exister avant V80.');
        $this->addSql(<<<'SQL'
ALTER TABLE logistique.dossier ADD COLUMN IF NOT EXISTS instructions_fichier VARCHAR(255) DEFAULT NULL, ADD COLUMN IF NOT EXISTS instructions_nom VARCHAR(255) DEFAULT NULL
SQL);
        $this->addSql(<<<'SQL'
DO $instructions$
DECLARE col text; typ text; obligatoire boolean;
BEGIN
 FOREACH col IN ARRAY ARRAY['instructions_fichier','instructions_nom'] LOOP
  SELECT format_type(a.atttypid,a.atttypmod),a.attnotnull INTO typ,obligatoire FROM pg_attribute a WHERE a.attrelid='logistique.dossier'::regclass AND a.attname=col AND NOT a.attisdropped;
  IF typ IS DISTINCT FROM 'character varying(255)' OR obligatoire THEN RAISE EXCEPTION 'Colonne Instructions incompatible : %',col; END IF;
 END LOOP;
END
$instructions$
SQL);
    }
    public function down(Schema $schema): void { throw new \Doctrine\Migrations\Exception\IrreversibleMigration('Conserver les fichiers Instructions ; retour arrière par sauvegarde planifiée.'); }
}
