<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261210180000 extends AbstractMigration
{
 public function getDescription(): string { return 'V99 : journal transversal transactionnel INSERT/UPDATE/DELETE, tables métier public et maintenance, données sensibles masquées.'; }
 public function up(Schema $schema): void {
  $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
  $this->abortIf(!$this->connection->fetchOne("SELECT to_regclass('public.citrac_activite')::text"),'Appliquer la migration V95 du journal avant V99.');
  $this->addSql(<<<'SQL'
CREATE OR REPLACE FUNCTION public.citrac_audit_v99() RETURNS trigger LANGUAGE plpgsql AS $fn$
DECLARE
 a jsonb := '{}'::jsonb; b jsonb := '{}'::jsonb; d jsonb := '{}'::jsonb;
 k text; before_value jsonb; after_value jsonb; permitted boolean; sensitive boolean;
 module_name text; actor_name text; reference_value text;
 allowed text[] := ARRAY['code','numero','reference','numero_ot','numero_cv','numero_cv_execution','numero_inventaire','numeroInventaire','designation','nom','libelle','titre','modele','categorie','statut','etat','active','bloque','roles','quantite','qte','value','type_mvt','stock_avant','stock_apres','poids','tonnage','volume','utilise','pn_th','date_operation','date_sortie','dateSortie','dateInventaire','date_debut','dateDebut','date_fin','dateFin','date_production','date_achat','fin_garantie','cout_achat','places','expiration','code_equipement_id','code_service_id','code_dossier_id','campagne_id','sous_campagne_id','equipement_id','service_id','zone_plan_id','plan_id','materiel_id','licence_id','execution_id','en_cours','archive','x','y','largeur','hauteur','secteur','domaine','cpu','ram','os','disque_dur'];
BEGIN
 IF TG_OP='UPDATE' AND to_jsonb(OLD)=to_jsonb(NEW) THEN RETURN NEW; END IF;
 IF TG_OP<>'INSERT' THEN a:=to_jsonb(OLD); END IF;
 IF TG_OP<>'DELETE' THEN b:=to_jsonb(NEW); END IF;
 sensitive := TG_TABLE_NAME ~ '^(rh_|reclamation_message|message_chat|chat_|presence_|reunion_participant|user$)';
 FOR k IN SELECT jsonb_object_keys(a || b) LOOP
  IF TG_OP='UPDATE' AND a->k IS NOT DISTINCT FROM b->k THEN CONTINUE; END IF;
  IF k IN ('created_at','updated_at','cree_le','modifie_le') THEN CONTINUE; END IF;
  permitted := k=ANY(allowed) AND k !~* '(password|token|secret|cle|mot_de_passe|pin|email|phone|telephone|adresse|salaire|medical|diagnostic|sante|compte_rendu|contenu|message)';
  IF sensitive THEN permitted := k IN ('id','statut','etat','active','bloque','roles','service_id','code_service_id'); END IF;
  IF permitted THEN before_value:=COALESCE(a->k,'null'::jsonb); after_value:=COALESCE(b->k,'null'::jsonb);
  ELSE before_value:=CASE WHEN a ? k THEN to_jsonb('[masqué]'::text) ELSE 'null'::jsonb END; after_value:=CASE WHEN b ? k THEN to_jsonb('[masqué]'::text) ELSE 'null'::jsonb END; END IF;
  d:=d || jsonb_build_object(k,jsonb_build_object('avant',before_value,'apres',after_value));
 END LOOP;
 module_name := CASE
  WHEN TG_TABLE_SCHEMA='maintenance' AND TG_TABLE_NAME LIKE 'it_%' THEN 'Parc informatique'
  WHEN TG_TABLE_SCHEMA='maintenance' THEN 'Maintenance'
  WHEN TG_TABLE_NAME LIKE 'rh_%' THEN 'Ressources humaines (données sensibles masquées)'
  WHEN TG_TABLE_NAME LIKE '%cacao%' OR TG_TABLE_NAME LIKE '%stock%' OR TG_TABLE_NAME LIKE '%mouvement%' THEN 'Stocks et cacao'
  WHEN TG_TABLE_NAME ~ '(cv_|formule|dossier|booking|campagne|logistique)' THEN 'Logistique et embarquements'
  WHEN TG_TABLE_NAME LIKE '%production%' OR TG_TABLE_NAME='lot' THEN 'Production'
  WHEN TG_TABLE_NAME LIKE '%courrier%' THEN 'Courriers'
  WHEN TG_TABLE_NAME LIKE 'reunion%' THEN 'Réunions'
  WHEN TG_TABLE_NAME LIKE 'reclamation%' THEN 'Réclamations'
  WHEN TG_TABLE_NAME LIKE '%visite%' THEN 'Visites'
  WHEN TG_TABLE_NAME IN ('equipement','demande_achat','bon_sortie') THEN 'Achats et PDR'
  ELSE 'Administration et référentiels' END;
 actor_name:=COALESCE(NULLIF(current_setting('citrac.acteur',true),''),'Automatisation / SQL');
 reference_value:=COALESCE(b->>'id',a->>'id',b->>'code',a->>'code',b->>'reference',a->>'reference','Sans identifiant');
 INSERT INTO public.citrac_activite(id,cree_le,module,entite,reference_id,action,acteur,details)
 VALUES (md5(random()::text || clock_timestamp()::text || reference_value)::uuid,timezone('UTC',clock_timestamp()),left(module_name,80),left(TG_TABLE_SCHEMA || '.' || TG_TABLE_NAME,100),left(reference_value,80),CASE TG_OP WHEN 'INSERT' THEN 'CREATION' WHEN 'UPDATE' THEN 'MODIFICATION' ELSE 'SUPPRESSION' END,left(actor_name,180),d::json);
 IF TG_OP='DELETE' THEN RETURN OLD; ELSE RETURN NEW; END IF;
END;
$fn$
SQL);
  // Pas de données historiques fabriquées. Installation sur les tables existantes seulement.
  $this->addSql(<<<'SQL'
DO $install$
DECLARE r record;
BEGIN
 FOR r IN SELECT n.nspname AS schema_name,c.relname AS table_name FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace
 WHERE n.nspname IN ('public','maintenance') AND c.relkind IN ('r','p') AND NOT c.relispartition
 AND c.relname NOT IN ('citrac_activite','citrac_alerte_interne','doctrine_migration_versions','migration_versions','messenger_messages','sessions','session','remember_me_token','device_token','chat_lecture','reunion_acces_tentative','login_attempt','reclamation_traduction','it_journal','it_journal_plan','journal_mouvement')
 AND (c.relname NOT LIKE 'notification%' OR c.relname='notification_regle') AND c.relname NOT LIKE '%_journal%' AND c.relname NOT LIKE 'citrac_audit%'
 LOOP
  EXECUTE format('DROP TRIGGER IF EXISTS citrac_audit_v99 ON %I.%I',r.schema_name,r.table_name);
  EXECUTE format('CREATE TRIGGER citrac_audit_v99 AFTER INSERT OR UPDATE OR DELETE ON %I.%I FOR EACH ROW EXECUTE FUNCTION public.citrac_audit_v99()',r.schema_name,r.table_name);
 END LOOP;
END;
$install$
SQL);
  $this->addSql('CREATE INDEX IF NOT EXISTS idx_activite_module_date_v99 ON public.citrac_activite(module,cree_le DESC)');
 }
 public function down(Schema $schema): void {
  $this->addSql(<<<'SQL'
DO $uninstall$
DECLARE r record;
BEGIN
 FOR r IN SELECT n.nspname AS schema_name,c.relname AS table_name FROM pg_trigger t JOIN pg_class c ON c.oid=t.tgrelid JOIN pg_namespace n ON n.oid=c.relnamespace WHERE t.tgname='citrac_audit_v99' AND NOT t.tgisinternal
 LOOP EXECUTE format('DROP TRIGGER citrac_audit_v99 ON %I.%I',r.schema_name,r.table_name); END LOOP;
END;
$uninstall$
SQL);
  $this->addSql('DROP FUNCTION IF EXISTS public.citrac_audit_v99()');
  $this->addSql('DROP INDEX IF EXISTS public.idx_activite_module_date_v99');
 }
}
