<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261215180000 extends AbstractMigration {
 public function getDescription():string{return 'V117 : sessions de présence et extension du journal aux accès et à la sécurité.';}
 public function up(Schema $schema):void {
  $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
  $this->abortIf(!$this->connection->fetchOne("SELECT to_regprocedure('public.citrac_audit_v99()')::text"),'Installer le journal V95/V99 avant V117.');
  $this->addSql("CREATE TABLE public.citrac_presence_v117 (session_hash varchar(64) PRIMARY KEY, user_id uuid NOT NULL REFERENCES public.\"user\"(id) ON DELETE CASCADE, connexion_le timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP, signal_le timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP, activite_le timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP, deconnexion_le timestamptz, CHECK(signal_le >= connexion_le))");
  $this->addSql('CREATE INDEX idx_presence_utilisateur_v117 ON public.citrac_presence_v117(user_id,signal_le DESC)');
  $this->addSql('CREATE INDEX IF NOT EXISTS idx_activite_action_date_v117 ON public.citrac_activite(action,cree_le DESC)');
  // Installer aussi sur les nouvelles tables métier, sans auditer les signaux de présence.
  $this->addSql(<<<'SQL'
DO $install$ DECLARE r record; BEGIN
 FOR r IN SELECT n.nspname s,c.relname t FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace
 WHERE n.nspname IN ('public','maintenance') AND c.relkind IN ('r','p') AND NOT c.relispartition
 AND c.relname NOT IN ('citrac_activite','citrac_alerte_interne','citrac_presence_v117','doctrine_migration_versions','migration_versions','messenger_messages','sessions','session','remember_me_token','device_token','chat_lecture','reunion_acces_tentative','login_attempt','reclamation_traduction','it_journal','it_journal_plan','journal_mouvement')
 AND (c.relname NOT LIKE 'notification%' OR c.relname='notification_regle') AND c.relname NOT LIKE '%_journal%' AND c.relname NOT LIKE 'citrac_audit%'
 LOOP
 IF NOT EXISTS(SELECT 1 FROM pg_trigger tg JOIN pg_class tc ON tc.oid=tg.tgrelid JOIN pg_namespace tn ON tn.oid=tc.relnamespace WHERE tg.tgname='citrac_audit_v99' AND tc.relname=r.t AND tn.nspname=r.s) THEN
 EXECUTE format('CREATE TRIGGER citrac_audit_v99 AFTER INSERT OR UPDATE OR DELETE ON %I.%I FOR EACH ROW EXECUTE FUNCTION public.citrac_audit_v99()',r.s,r.t);
 END IF; END LOOP;
END; $install$
SQL);
 }
 public function down(Schema $schema):void {
  $this->abortIf((bool)$this->connection->fetchOne('SELECT 1 FROM public.citrac_presence_v117 LIMIT 1'),'Historique de présence existant : retour arrière destructif refusé.');
  $this->addSql('DROP TABLE public.citrac_presence_v117');$this->addSql('DROP INDEX IF EXISTS public.idx_activite_action_date_v117');
 }
}
