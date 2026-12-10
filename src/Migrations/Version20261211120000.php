<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261211120000 extends AbstractMigration {
 public function getDescription(): string {return 'V101 : rubriques personnelles, invitations privées, valeurs par réunion, relecture et documents.';}
 public function up(Schema $schema): void {
  $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
  $this->addSql("ALTER TABLE public.reunion ADD COLUMN IF NOT EXISTS rubriques_workflow boolean NOT NULL DEFAULT false, ADD COLUMN IF NOT EXISTS rubriques_verrouillees boolean NOT NULL DEFAULT false");
  $this->addSql("CREATE TABLE public.reunion_profil_rubriques (email varchar(180) PRIMARY KEY, rubriques jsonb NOT NULL DEFAULT '[]', defini_le timestamp without time zone, CHECK(jsonb_typeof(rubriques)='array'))");
  $this->addSql("CREATE TABLE public.reunion_invitation_rubriques (id uuid PRIMARY KEY, reunion_id uuid NOT NULL REFERENCES public.reunion(id) ON DELETE CASCADE, email varchar(180) NOT NULL, nom varchar(180) NOT NULL, token_hash varchar(64) NOT NULL UNIQUE, expire_le timestamp without time zone NOT NULL, lignes jsonb NOT NULL DEFAULT '[]', valide_le timestamp without time zone, corrige_le timestamp without time zone, corrige_par varchar(180), revision integer NOT NULL DEFAULT 0, cree_le timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE(reunion_id,email), CHECK(jsonb_typeof(lignes)='array'))");
  $this->addSql("CREATE TABLE public.reunion_document_v101 (id uuid PRIMARY KEY,reunion_id uuid NOT NULL REFERENCES public.reunion(id) ON DELETE CASCADE, nom varchar(180) NOT NULL,fichier varchar(80) NOT NULL UNIQUE,mime varchar(100) NOT NULL,est_logo boolean NOT NULL DEFAULT false,ajoute_le timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,ajoute_par varchar(180))");
  $this->addSql("CREATE INDEX idx_reunion_invitation_v101 ON public.reunion_invitation_rubriques(reunion_id)");
  $this->addSql(<<<'SQL'
DO $audit$ DECLARE t text; BEGIN
 IF to_regprocedure('public.citrac_audit_v99()') IS NOT NULL THEN
 FOREACH t IN ARRAY ARRAY['reunion_profil_rubriques','reunion_invitation_rubriques','reunion_document_v101'] LOOP
 EXECUTE format('CREATE TRIGGER citrac_audit_v99 AFTER INSERT OR UPDATE OR DELETE ON public.%I FOR EACH ROW EXECUTE FUNCTION public.citrac_audit_v99()',t);
 END LOOP; END IF; END; $audit$
SQL);
 }
 public function down(Schema $schema): void {
  $this->addSql('DROP TABLE public.reunion_document_v101');$this->addSql('DROP TABLE public.reunion_invitation_rubriques');$this->addSql('DROP TABLE public.reunion_profil_rubriques');$this->addSql('ALTER TABLE public.reunion DROP COLUMN rubriques_workflow,DROP COLUMN rubriques_verrouillees');
 }
}
