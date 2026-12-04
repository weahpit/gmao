<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202140000 extends AbstractMigration
{
    public function getDescription(): string { return 'V69 : parc informatique lié aux équipements GMAO, affectations, licences et journal ; aucune donnée existante remplacée.'; }
    public function isTransactional(): bool { return true; }
    public function up(Schema $schema): void {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
        foreach (['public.equipement','public.services','public."user"','maintenance.gmao_dossier'] as $table) $this->abortIf($this->connection->fetchOne('SELECT to_regclass(?)::text',[$table])===null,'Table préalable absente : '.$table.'. Appliquer les migrations antérieures, dont maintenance V6.');
        $this->addSql(<<<'SQL'
CREATE TABLE IF NOT EXISTS maintenance.it_materiel (
 id UUID PRIMARY KEY, equipement_id UUID NOT NULL UNIQUE REFERENCES equipement(id) ON DELETE RESTRICT,
 service_id UUID REFERENCES services(id) ON DELETE RESTRICT,
 designation VARCHAR(255) NOT NULL, modele VARCHAR(100) NOT NULL, numero_inventaire VARCHAR(20) NOT NULL UNIQUE,
 categorie VARCHAR(30) NOT NULL CHECK(categorie IN ('ORDINATEUR','PORTABLE','SERVEUR','IMPRIMANTE','RESEAU','ONDULEUR','TELEPHONE','PERIPHERIQUE','AUTRE')),
 etat VARCHAR(20) NOT NULL CHECK(etat IN ('DISPONIBLE','AFFECTE','MAINTENANCE','REFORME')),
 numero_serie VARCHAR(100) UNIQUE, localisation VARCHAR(255) NOT NULL, specifications TEXT NOT NULL,
 date_achat DATE, fin_garantie DATE, cout_achat INT NOT NULL CHECK(cout_achat>=0 AND cout_achat<=1000000000),
 created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
 CHECK(fin_garantie IS NULL OR date_achat IS NULL OR fin_garantie>=date_achat)
)
SQL);
        $this->addSql('CREATE INDEX IF NOT EXISTS it_materiel_etat ON maintenance.it_materiel(etat,categorie)');
        $this->addSql(<<<'SQL'
CREATE TABLE IF NOT EXISTS maintenance.it_affectation (
 id UUID PRIMARY KEY, materiel_id UUID NOT NULL REFERENCES maintenance.it_materiel(id) ON DELETE RESTRICT,
 utilisateur_id UUID NOT NULL REFERENCES "user"(id) ON DELETE RESTRICT, service_id UUID REFERENCES services(id) ON DELETE RESTRICT,
 beneficiaire VARCHAR(255) NOT NULL, service_libelle VARCHAR(255) NOT NULL, localisation VARCHAR(255) NOT NULL,
 debut TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, fin TIMESTAMP(0) WITHOUT TIME ZONE,
 motif TEXT NOT NULL, retour TEXT NOT NULL, auteur VARCHAR(255) NOT NULL, CHECK(fin IS NULL OR fin>=debut)
)
SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS it_affectation_active ON maintenance.it_affectation(materiel_id) WHERE fin IS NULL');
        $this->addSql('CREATE INDEX IF NOT EXISTS it_affectation_utilisateur ON maintenance.it_affectation(utilisateur_id)');
        $this->addSql(<<<'SQL'
CREATE TABLE IF NOT EXISTS maintenance.it_licence (
 id UUID PRIMARY KEY, reference VARCHAR(100) NOT NULL UNIQUE, logiciel VARCHAR(150) NOT NULL, editeur VARCHAR(150) NOT NULL,
 places INT NOT NULL CHECK(places>0 AND places<=1000000), expiration DATE, notes TEXT NOT NULL,
 created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL
)
SQL);
        $this->addSql(<<<'SQL'
CREATE TABLE IF NOT EXISTS maintenance.it_installation (
 id UUID PRIMARY KEY, materiel_id UUID NOT NULL REFERENCES maintenance.it_materiel(id) ON DELETE RESTRICT,
 licence_id UUID NOT NULL REFERENCES maintenance.it_licence(id) ON DELETE RESTRICT,
 active BOOLEAN NOT NULL, installed_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
 removed_at TIMESTAMP(0) WITHOUT TIME ZONE, auteur VARCHAR(255) NOT NULL,
 CHECK((active AND removed_at IS NULL) OR (NOT active AND removed_at IS NOT NULL)),
 CHECK(removed_at IS NULL OR removed_at>=installed_at)
)
SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS it_installation_active ON maintenance.it_installation(materiel_id,licence_id) WHERE active');
        $this->addSql('CREATE INDEX IF NOT EXISTS it_installation_licence ON maintenance.it_installation(licence_id)');
        $this->addSql(<<<'SQL'
CREATE TABLE IF NOT EXISTS maintenance.it_journal (
 id UUID PRIMARY KEY, materiel_id UUID NOT NULL REFERENCES maintenance.it_materiel(id) ON DELETE RESTRICT,
 action VARCHAR(40) NOT NULL, donnees JSON NOT NULL, auteur VARCHAR(255) NOT NULL,
 created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL
)
SQL);
        $this->addSql('CREATE INDEX IF NOT EXISTS it_journal_materiel ON maintenance.it_journal(materiel_id,created_at)');
        $this->addSql(<<<'SQL'
CREATE OR REPLACE FUNCTION maintenance.it_controler_installation() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE quota INTEGER; utilise BIGINT; echeance DATE;
BEGIN
 IF TG_OP='DELETE' THEN RAISE EXCEPTION 'Conserver les installations ; utiliser la désinstallation'; END IF;
 IF TG_OP='UPDATE' AND (NEW.materiel_id<>OLD.materiel_id OR NEW.licence_id<>OLD.licence_id OR NOT OLD.active OR NEW.active) THEN RAISE EXCEPTION 'Seule la désinstallation est autorisée'; END IF;
 SELECT places,expiration INTO quota,echeance FROM maintenance.it_licence WHERE id=NEW.licence_id FOR UPDATE;
 IF NEW.active THEN
  IF echeance IS NOT NULL AND echeance<CURRENT_DATE THEN RAISE EXCEPTION 'Licence expirée'; END IF;
  SELECT COUNT(*) INTO utilise FROM maintenance.it_installation WHERE licence_id=NEW.licence_id AND active AND id<>NEW.id;
  IF utilise>=quota THEN RAISE EXCEPTION 'Quota de licence épuisé'; END IF;
 END IF;
 RETURN NEW;
END $$
SQL);
        $this->addSql(<<<'SQL'
DO $it_trigger$
DECLARE t record;
BEGIN
 SELECT * INTO t FROM pg_trigger WHERE tgrelid='maintenance.it_installation'::regclass AND tgname='it_installation_controle' AND NOT tgisinternal;
 IF FOUND THEN
  IF t.tgfoid<>'maintenance.it_controler_installation()'::regprocedure OR t.tgenabled NOT IN ('O','A') THEN RAISE EXCEPTION 'Déclencheur informatique incompatible : it_installation_controle'; END IF;
 ELSE
  CREATE TRIGGER it_installation_controle BEFORE INSERT OR UPDATE OR DELETE ON maintenance.it_installation FOR EACH ROW EXECUTE FUNCTION maintenance.it_controler_installation();
 END IF;
END;
$it_trigger$
SQL);

        $this->addSql(<<<'SQL'
CREATE OR REPLACE FUNCTION maintenance.it_controler_quota() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF NEW.places<(SELECT COUNT(*) FROM maintenance.it_installation WHERE licence_id=NEW.id AND active) THEN RAISE EXCEPTION 'Quota inférieur aux installations actives'; END IF;
 RETURN NEW;
END $$
SQL);
        $this->addSql(<<<'SQL'
DO $it_trigger$
DECLARE t record;
BEGIN
 SELECT * INTO t FROM pg_trigger WHERE tgrelid='maintenance.it_licence'::regclass AND tgname='it_licence_quota' AND NOT tgisinternal;
 IF FOUND THEN
  IF t.tgfoid<>'maintenance.it_controler_quota()'::regprocedure OR t.tgenabled NOT IN ('O','A') THEN RAISE EXCEPTION 'Déclencheur informatique incompatible : it_licence_quota'; END IF;
 ELSE
  CREATE TRIGGER it_licence_quota BEFORE UPDATE ON maintenance.it_licence FOR EACH ROW EXECUTE FUNCTION maintenance.it_controler_quota();
 END IF;
END;
$it_trigger$
SQL);

        $this->addSql(<<<'SQL'
CREATE OR REPLACE FUNCTION maintenance.it_journal_immuable() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN RAISE EXCEPTION 'Historique informatique conservé et immuable'; END $$
SQL);
        $this->addSql(<<<'SQL'
DO $it_trigger$
DECLARE t record;
BEGIN
 SELECT * INTO t FROM pg_trigger WHERE tgrelid='maintenance.it_journal'::regclass AND tgname='it_journal_verrou' AND NOT tgisinternal;
 IF FOUND THEN
  IF t.tgfoid<>'maintenance.it_journal_immuable()'::regprocedure OR t.tgenabled NOT IN ('O','A') THEN RAISE EXCEPTION 'Déclencheur informatique incompatible : it_journal_verrou'; END IF;
 ELSE
  CREATE TRIGGER it_journal_verrou BEFORE UPDATE OR DELETE ON maintenance.it_journal FOR EACH ROW EXECUTE FUNCTION maintenance.it_journal_immuable();
 END IF;
END;
$it_trigger$
SQL);

        $this->addSql(<<<'SQL'
CREATE OR REPLACE FUNCTION maintenance.it_affectation_protegee() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF TG_OP='DELETE' THEN RAISE EXCEPTION 'Affectation conservée pour traçabilité'; END IF;
 IF OLD.fin IS NOT NULL OR NEW.fin IS NULL OR NEW.materiel_id<>OLD.materiel_id OR NEW.utilisateur_id<>OLD.utilisateur_id OR NEW.debut<>OLD.debut THEN RAISE EXCEPTION 'Seule la restitution d’une affectation active est autorisée'; END IF;
 RETURN NEW;
END $$
SQL);
        $this->addSql(<<<'SQL'
DO $it_trigger$
DECLARE t record;
BEGIN
 SELECT * INTO t FROM pg_trigger WHERE tgrelid='maintenance.it_affectation'::regclass AND tgname='it_affectation_verrou' AND NOT tgisinternal;
 IF FOUND THEN
  IF t.tgfoid<>'maintenance.it_affectation_protegee()'::regprocedure OR t.tgenabled NOT IN ('O','A') THEN RAISE EXCEPTION 'Déclencheur informatique incompatible : it_affectation_verrou'; END IF;
 ELSE
  CREATE TRIGGER it_affectation_verrou BEFORE UPDATE OR DELETE ON maintenance.it_affectation FOR EACH ROW EXECUTE FUNCTION maintenance.it_affectation_protegee();
 END IF;
END;
$it_trigger$
SQL);

        $this->addSql(<<<'SQL'
CREATE OR REPLACE FUNCTION maintenance.it_materiel_protege() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF TG_OP='DELETE' THEN RAISE EXCEPTION 'Matériel informatique conservé : utiliser la réforme'; END IF;
 IF OLD.etat='REFORME' THEN RAISE EXCEPTION 'Matériel informatique réformé et verrouillé'; END IF;
 IF NEW.equipement_id<>OLD.equipement_id THEN RAISE EXCEPTION 'Lien avec équipement GMAO immuable'; END IF;
 IF NEW.etat='REFORME' AND (EXISTS(SELECT 1 FROM maintenance.it_affectation WHERE materiel_id=NEW.id AND fin IS NULL) OR EXISTS(SELECT 1 FROM maintenance.it_installation WHERE materiel_id=NEW.id AND active) OR EXISTS(SELECT 1 FROM maintenance.gmao_dossier WHERE equipement_id=NEW.equipement_id AND statut NOT IN ('CLOTUREE','REJETEE'))) THEN RAISE EXCEPTION 'Réforme interdite : affectation, licence ou intervention active'; END IF;
 RETURN NEW;
END $$
SQL);
        $this->addSql(<<<'SQL'
DO $it_trigger$
DECLARE t record;
BEGIN
 SELECT * INTO t FROM pg_trigger WHERE tgrelid='maintenance.it_materiel'::regclass AND tgname='it_materiel_verrou' AND NOT tgisinternal;
 IF FOUND THEN
  IF t.tgfoid<>'maintenance.it_materiel_protege()'::regprocedure OR t.tgenabled NOT IN ('O','A') THEN RAISE EXCEPTION 'Déclencheur informatique incompatible : it_materiel_verrou'; END IF;
 ELSE
  CREATE TRIGGER it_materiel_verrou BEFORE UPDATE OR DELETE ON maintenance.it_materiel FOR EACH ROW EXECUTE FUNCTION maintenance.it_materiel_protege();
 END IF;
END;
$it_trigger$
SQL);

        $this->addSql(<<<'SQL'
CREATE OR REPLACE FUNCTION maintenance.it_intervention_materiel() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE etat_it VARCHAR;
BEGIN
 IF TG_OP='UPDATE' AND NEW.equipement_id IS NOT DISTINCT FROM OLD.equipement_id THEN RETURN NEW; END IF;
 SELECT etat INTO etat_it FROM maintenance.it_materiel WHERE equipement_id=NEW.equipement_id FOR UPDATE;
 IF etat_it='REFORME' THEN RAISE EXCEPTION 'Aucune nouvelle intervention sur un matériel informatique réformé'; END IF;
 RETURN NEW;
END $$
SQL);
        $this->addSql(<<<'SQL'
DO $it_trigger$
DECLARE t record;
BEGIN
 SELECT * INTO t FROM pg_trigger WHERE tgrelid='maintenance.gmao_dossier'::regclass AND tgname='it_intervention_controle' AND NOT tgisinternal;
 IF FOUND THEN
  IF t.tgfoid<>'maintenance.it_intervention_materiel()'::regprocedure OR t.tgenabled NOT IN ('O','A') THEN RAISE EXCEPTION 'Déclencheur informatique incompatible : it_intervention_controle'; END IF;
 ELSE
  CREATE TRIGGER it_intervention_controle BEFORE INSERT OR UPDATE OF equipement_id ON maintenance.gmao_dossier FOR EACH ROW EXECUTE FUNCTION maintenance.it_intervention_materiel();
 END IF;
END;
$it_trigger$
SQL);

        foreach(['it_materiel'=>['id','equipement_id','service_id'],'it_affectation'=>['id','materiel_id','utilisateur_id','service_id'],'it_licence'=>['id'],'it_installation'=>['id','materiel_id','licence_id'],'it_journal'=>['id','materiel_id']] as $table=>$cols)foreach($cols as $col)$this->addSql("COMMENT ON COLUMN maintenance.$table.$col IS '(DC2Type:uuid)'");
        foreach(['it_materiel'=>['created_at','updated_at'],'it_affectation'=>['debut','fin'],'it_licence'=>['created_at'],'it_installation'=>['installed_at','removed_at'],'it_journal'=>['created_at']] as $table=>$cols)foreach($cols as $col)$this->addSql("COMMENT ON COLUMN maintenance.$table.$col IS '(DC2Type:datetime_immutable)'");
        foreach(['it_materiel'=>['date_achat','fin_garantie'],'it_licence'=>['expiration']] as $table=>$cols)foreach($cols as $col)$this->addSql("COMMENT ON COLUMN maintenance.$table.$col IS '(DC2Type:date_immutable)'");
    }
    public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Historique du parc à conserver : rollback destructif volontairement interdit. Restaurer une sauvegarde validée si nécessaire.'); }
}
