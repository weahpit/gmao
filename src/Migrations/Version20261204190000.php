<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261204190000 extends AbstractMigration
{
    public function getDescription(): string { return 'V79 : conformité UE des déchargements (EURD / NON EURD), historiques non renseignés conservés.'; }
    public function isTransactional(): bool { return true; }
    public function up(Schema $schema): void
    {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
        $this->abortIf($this->connection->fetchOne('SELECT to_regclass(?)::text',['public.stock_dechargement_cacao'])===null,'Installer les déchargements existants avant V79.');
        $this->addSql(<<<'SQL'
ALTER TABLE public.stock_dechargement_cacao ADD COLUMN IF NOT EXISTS conformite_ue VARCHAR(20) DEFAULT NULL
SQL);
        $this->addSql(<<<'SQL'
DO $ue$
DECLARE t text;
BEGIN
 SELECT format_type(a.atttypid,a.atttypmod) INTO t FROM pg_attribute a WHERE a.attrelid='public.stock_dechargement_cacao'::regclass AND a.attname='conformite_ue' AND NOT a.attisdropped;
 IF t <> 'character varying(20)' THEN RAISE EXCEPTION 'Type incompatible pour conformite_ue : %',t; END IF;
 IF EXISTS(SELECT 1 FROM public.stock_dechargement_cacao WHERE conformite_ue IS NOT NULL AND conformite_ue NOT IN ('EURD','NON EURD')) THEN RAISE EXCEPTION 'Valeurs UE existantes incompatibles : aucune conversion automatique'; END IF;
 IF NOT EXISTS(SELECT 1 FROM pg_constraint WHERE conrelid='public.stock_dechargement_cacao'::regclass AND conname='citrac_v79_conformite_ue') THEN
  ALTER TABLE public.stock_dechargement_cacao ADD CONSTRAINT citrac_v79_conformite_ue CHECK (conformite_ue IS NULL OR conformite_ue IN ('EURD','NON EURD'));
 END IF;
END
$ue$
SQL);
    }
    public function down(Schema $schema): void { throw new \Doctrine\Migrations\Exception\IrreversibleMigration('Conserver les déclarations UE ; retour arrière par restauration planifiée de sauvegarde.'); }
}
