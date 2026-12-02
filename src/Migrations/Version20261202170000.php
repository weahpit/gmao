<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261202170000 extends AbstractMigration {
    public function getDescription(): string { return 'V70 : codes réunions, limitation des essais, journal lots et liens OT, parent de scission.'; }
    public function up(Schema $schema): void {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
        $this->addSql('ALTER TABLE reunion ADD code_acces VARCHAR(4)');
        $this->addSql(<<<'SQL'
DO $$ DECLARE r RECORD; code TEXT; alphabet TEXT := 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'; BEGIN
 FOR r IN SELECT id FROM reunion ORDER BY id LOOP
  LOOP
   code := ''; FOR i IN 1..4 LOOP code := code || substr(alphabet,1+floor(random()*36)::int,1); END LOOP;
   EXIT WHEN NOT EXISTS(SELECT 1 FROM reunion WHERE code_acces=code);
  END LOOP;
  UPDATE reunion SET code_acces=code WHERE id=r.id;
 END LOOP;
END $$
SQL);
        $this->addSql('ALTER TABLE reunion ALTER code_acces SET NOT NULL');
        $this->addSql("ALTER TABLE reunion ADD CONSTRAINT reunion_code_format CHECK (code_acces ~ '^[A-Z0-9]{4}$')");
        $this->addSql('CREATE UNIQUE INDEX reunion_code_acces_unique ON reunion(code_acces)');
        $this->addSql('CREATE TABLE reunion_acces_tentative (cle VARCHAR(64) PRIMARY KEY, fenetre TIMESTAMPTZ NOT NULL, nombre INTEGER NOT NULL)');
        $this->addSql('ALTER TABLE production.lot ADD scission_parent_id UUID REFERENCES production.lot(id) ON DELETE RESTRICT');
        $this->addSql('CREATE INDEX lot_scission_parent ON production.lot(scission_parent_id)');
        $this->addSql('CREATE TABLE production.lot_historique (id BIGSERIAL PRIMARY KEY, lot_id UUID NOT NULL, action VARCHAR(40) NOT NULL, cree_le TIMESTAMPTZ NOT NULL DEFAULT clock_timestamp(), avant JSONB, apres JSONB)');
        $this->addSql('CREATE INDEX lot_historique_lot ON production.lot_historique(lot_id,cree_le,id)');
        $this->addSql("INSERT INTO production.lot_historique(lot_id,action,apres) SELECT id,'INITIALISATION',to_jsonb(l) FROM production.lot l");
        $this->addSql(<<<'SQL'
CREATE FUNCTION production.journaliser_lot_v70() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF TG_OP='INSERT' THEN INSERT INTO production.lot_historique(lot_id,action,apres) VALUES(NEW.id,'CREATION',to_jsonb(NEW)); RETURN NEW;
 ELSIF TG_OP='DELETE' THEN INSERT INTO production.lot_historique(lot_id,action,avant) VALUES(OLD.id,'SUPPRESSION',to_jsonb(OLD)); RETURN OLD;
 ELSIF to_jsonb(NEW) IS DISTINCT FROM to_jsonb(OLD) THEN INSERT INTO production.lot_historique(lot_id,action,avant,apres) VALUES(NEW.id,'MODIFICATION',to_jsonb(OLD),to_jsonb(NEW));
 END IF; RETURN NEW;
END $$
SQL);
        $this->addSql('CREATE TRIGGER lot_journal_v70 AFTER INSERT OR UPDATE OR DELETE ON production.lot FOR EACH ROW EXECUTE FUNCTION production.journaliser_lot_v70()');
        $this->addSql(<<<'SQL'
CREATE FUNCTION production.journaliser_ot_lot_v70() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE ligne JSONB; lot UUID; dossier UUID; numero TEXT;
BEGIN
 IF TG_OP='UPDATE' THEN
  IF to_jsonb(NEW) IS NOT DISTINCT FROM to_jsonb(OLD) THEN RETURN NEW; END IF;
  ligne:=to_jsonb(OLD); lot:=(ligne->>TG_ARGV[0])::uuid; dossier:=(ligne->>TG_ARGV[1])::uuid;
  SELECT numero_ot INTO numero FROM logistique.dossier WHERE id=dossier;
  INSERT INTO production.lot_historique(lot_id,action,avant) VALUES(lot,'OT_RETIRE',jsonb_build_object('dossier_id',dossier,'numero_ot',numero));
 END IF;
 IF TG_OP='DELETE' THEN ligne:=to_jsonb(OLD); ELSE ligne:=to_jsonb(NEW); END IF;
 lot:=(ligne->>TG_ARGV[0])::uuid; dossier:=(ligne->>TG_ARGV[1])::uuid;
 SELECT numero_ot INTO numero FROM logistique.dossier WHERE id=dossier;
 IF TG_OP='DELETE' THEN INSERT INTO production.lot_historique(lot_id,action,avant) VALUES(lot,'OT_RETIRE',jsonb_build_object('dossier_id',dossier,'numero_ot',numero)); RETURN OLD;
 ELSE INSERT INTO production.lot_historique(lot_id,action,apres) VALUES(lot,'OT_AJOUTE',jsonb_build_object('dossier_id',dossier,'numero_ot',numero)); RETURN NEW; END IF;
END $$
SQL);
        // Détecte la table de jointure réelle, sans supposer le naming_strategy.
        $this->addSql(<<<'SQL'
DO $$ DECLARE r RECORD; trouve BOOLEAN:=false; BEGIN
 FOR r IN
 SELECT n.nspname AS ns,t.relname AS tbl,a.attname AS lot_col,b.attname AS dossier_col
 FROM pg_constraint l JOIN pg_constraint d ON d.conrelid=l.conrelid
 JOIN pg_class t ON t.oid=l.conrelid JOIN pg_namespace n ON n.oid=t.relnamespace
 JOIN pg_attribute a ON a.attrelid=t.oid AND a.attnum=l.conkey[1]
 JOIN pg_attribute b ON b.attrelid=t.oid AND b.attnum=d.conkey[1]
 WHERE l.contype='f' AND d.contype='f' AND l.confrelid='production.lot'::regclass AND d.confrelid='logistique.dossier'::regclass
 LOOP
  trouve:=true;
  EXECUTE format('CREATE TRIGGER lot_ot_journal_v70 AFTER INSERT OR UPDATE OR DELETE ON %I.%I FOR EACH ROW EXECUTE FUNCTION production.journaliser_ot_lot_v70(%L,%L)',r.ns,r.tbl,r.lot_col,r.dossier_col);
 END LOOP;
 IF NOT trouve THEN RAISE EXCEPTION 'Table de jointure Lot/OT introuvable : vérifier les FK avant la migration V70'; END IF;
END $$
SQL);
    }
    public function down(Schema $schema): void {
        $this->throwIrreversibleMigrationException('Conserver les codes et le journal ; restauration par sauvegarde uniquement.');
    }
}
