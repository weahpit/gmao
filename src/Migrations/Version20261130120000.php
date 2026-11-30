<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261130120000 extends AbstractMigration
{
    public function getDescription(): string { return 'V6 maintenance : dossiers, tâches/journal/documents, profils, réservations PDR, achats liés et plans par équipement ; protections PostgreSQL.'; }
    public function up(Schema $schema): void
    {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform), 'Migration prévue pour PostgreSQL.');
        $sm=$this->connection->createSchemaManager();
        $this->abortIf(!$sm->tablesExist(['maintenance.fiche_intervention','maintenance.plan_maintenance','maintenance.plan_maintenance_occurrence','equipement','equipement_type','alerte_anomalie','demande_achat','mouvement_equipement']), 'Installer d’abord les migrations existantes du projet (maintenance/stock/achats).');
        $this->addSql(<<<'SQL'
CREATE TABLE maintenance.gmao_dossier (
 id UUID PRIMARY KEY, fiche_id UUID UNIQUE REFERENCES maintenance.fiche_intervention(id) ON DELETE RESTRICT,
 equipement_id UUID REFERENCES equipement(id) ON DELETE RESTRICT, alerte_id UUID UNIQUE REFERENCES alerte_anomalie(id) ON DELETE RESTRICT,
 reference VARCHAR(50) NOT NULL UNIQUE, sujet VARCHAR(255) NOT NULL, description TEXT NOT NULL,
 statut VARCHAR(24) NOT NULL, priorite VARCHAR(20) NOT NULL, type VARCHAR(20) NOT NULL,
 demandeur VARCHAR(255) NOT NULL, service VARCHAR(255) NOT NULL, techniciens JSON NOT NULL,
 debut_prevu TIMESTAMP(0) WITHOUT TIME ZONE, fin_prevue TIMESTAMP(0) WITHOUT TIME ZONE,
 debut_reel TIMESTAMP(0) WITHOUT TIME ZONE, fin_reelle TIMESTAMP(0) WITHOUT TIME ZONE,
 arret_minutes INT NOT NULL CHECK (arret_minutes>=0), cause TEXT NOT NULL, compte_rendu TEXT NOT NULL,
 validation_par VARCHAR(255), validation_at TIMESTAMP(0) WITHOUT TIME ZONE, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
 CHECK(statut IN ('DEMANDE','ACCEPTEE','PLANIFIEE','EN_COURS','SUSPENDUE','A_VALIDER','CLOTUREE','REJETEE')),
 CHECK(priorite IN ('BASSE','NORMALE','HAUTE','CRITIQUE')), CHECK(type IN ('CORRECTIF','PREVENTIF','AMELIORATIF')),
 CHECK(fin_prevue IS NULL OR debut_prevu IS NULL OR fin_prevue>debut_prevu)
)
SQL);
        $this->addSql('CREATE INDEX gm_dossier_statut_date ON maintenance.gmao_dossier(statut, fin_prevue)');
        $this->addSql('CREATE INDEX gm_dossier_equipement ON maintenance.gmao_dossier(equipement_id)');
        $this->addSql('CREATE INDEX gm_dossier_demandeur ON maintenance.gmao_dossier(demandeur, created_at)');
        $this->addSql(<<<'SQL'
CREATE TABLE maintenance.gmao_ligne (
 id UUID PRIMARY KEY, dossier_id UUID NOT NULL REFERENCES maintenance.gmao_dossier(id) ON DELETE RESTRICT,
 type VARCHAR(20) NOT NULL, libelle VARCHAR(255) NOT NULL, donnees JSON NOT NULL, auteur VARCHAR(255) NOT NULL,
 created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
 CHECK(type IN ('HISTORIQUE','TACHE','TEMPS','COUT','DOCUMENT'))
)
SQL);
        $this->addSql('CREATE INDEX gm_ligne_dossier_type ON maintenance.gmao_ligne(dossier_id, type, created_at)');
        $this->addSql(<<<'SQL'
CREATE TABLE maintenance.gmao_reservation (
 id UUID PRIMARY KEY, dossier_id UUID NOT NULL REFERENCES maintenance.gmao_dossier(id) ON DELETE RESTRICT,
 article_id UUID NOT NULL REFERENCES equipement(id) ON DELETE RESTRICT,
 quantite INT NOT NULL, consommee INT NOT NULL, retournee INT NOT NULL, liberee INT NOT NULL, prix_unitaire INT NOT NULL,
 auteur VARCHAR(255) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
 CHECK(quantite>0 AND consommee>=0 AND retournee>=0 AND liberee>=0 AND prix_unitaire>=0),
 CHECK(consommee+liberee<=quantite AND retournee<=consommee)
)
SQL);
        $this->addSql('CREATE INDEX gm_reservation_article ON maintenance.gmao_reservation(article_id)');
        $this->addSql('CREATE INDEX gm_reservation_dossier ON maintenance.gmao_reservation(dossier_id)');
        $this->addSql(<<<'SQL'
CREATE TABLE maintenance.gmao_profil_equipement (
 id UUID PRIMARY KEY, equipement_id UUID NOT NULL UNIQUE REFERENCES equipement(id) ON DELETE RESTRICT,
 localisation VARCHAR(255) NOT NULL, criticite VARCHAR(20) NOT NULL, etat VARCHAR(20) NOT NULL,
 compteur INT NOT NULL CHECK(compteur>=0), unite_compteur VARCHAR(20) NOT NULL,
 created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL
)
SQL);
        $this->addSql(<<<'SQL'
CREATE TABLE maintenance.gmao_achat_lie (
 id UUID PRIMARY KEY, dossier_id UUID NOT NULL REFERENCES maintenance.gmao_dossier(id) ON DELETE RESTRICT,
 achat_id UUID NOT NULL REFERENCES demande_achat(id) ON DELETE RESTRICT,
 created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL
)
SQL);
        $this->addSql('CREATE INDEX gm_achat_dossier ON maintenance.gmao_achat_lie(dossier_id)');
        $this->addSql(<<<'SQL'
CREATE TABLE maintenance.gmao_plan_equipement (
 id UUID PRIMARY KEY, plan_id UUID NOT NULL UNIQUE REFERENCES maintenance.plan_maintenance(id) ON DELETE RESTRICT,
 equipement_id UUID NOT NULL REFERENCES equipement(id) ON DELETE RESTRICT
)
SQL);
        // Retain Symfony UUID and immutable datetime type hints on DBAL 3.
        foreach (['gmao_dossier'=>['id','fiche_id','equipement_id','alerte_id'], 'gmao_ligne'=>['id','dossier_id'], 'gmao_reservation'=>['id','dossier_id','article_id'], 'gmao_profil_equipement'=>['id','equipement_id'], 'gmao_achat_lie'=>['id','dossier_id','achat_id'], 'gmao_plan_equipement'=>['id','plan_id','equipement_id']] as $table=>$columns) {
            foreach ($columns as $column) $this->addSql("COMMENT ON COLUMN maintenance.$table.$column IS '(DC2Type:uuid)'");
        }
        foreach (['gmao_dossier'=>['debut_prevu','fin_prevue','debut_reel','fin_reelle','validation_at','created_at'], 'gmao_ligne'=>['created_at'], 'gmao_reservation'=>['created_at'], 'gmao_profil_equipement'=>['created_at'], 'gmao_achat_lie'=>['created_at']] as $table=>$columns) {
            foreach ($columns as $column) $this->addSql("COMMENT ON COLUMN maintenance.$table.$column IS '(DC2Type:datetime_immutable)'");
        }
        // Triggers apply also to pre-existing APIs. New ORM classes do not replace stock.
        $this->addSql(<<<'SQL'
CREATE FUNCTION maintenance.gm_verifier_stock() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE retenu BIGINT;
BEGIN
 IF NEW.qte IS DISTINCT FROM OLD.qte AND COALESCE(NEW.qte,0)<COALESCE(OLD.qte,0) THEN
  SELECT COALESCE(SUM(quantite-consommee-liberee),0) INTO retenu FROM maintenance.gmao_reservation WHERE article_id=NEW.id;
  IF COALESCE(NEW.qte,0)<retenu THEN RAISE EXCEPTION 'Stock réservé GMAO : conserver au moins % pièces ou libérer les réservations', retenu; END IF;
 END IF;
 RETURN NEW;
END $$
SQL);
        $this->addSql('CREATE TRIGGER gm_stock_reserve BEFORE UPDATE OF qte ON equipement FOR EACH ROW EXECUTE FUNCTION maintenance.gm_verifier_stock()');
        $this->addSql(<<<'SQL'
CREATE FUNCTION maintenance.gm_verifier_reservation() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE disponible BIGINT; retenu BIGINT; etat VARCHAR;
BEGIN
 IF TG_OP='DELETE' THEN RAISE EXCEPTION 'Réservation GMAO : utiliser la libération, pas la suppression'; END IF;
 SELECT statut INTO etat FROM maintenance.gmao_dossier WHERE id=NEW.dossier_id FOR UPDATE;
 IF etat IN ('CLOTUREE','REJETEE','DEMANDE') THEN RAISE EXCEPTION 'Dossier GMAO non accepté ou verrouillé'; END IF;
 SELECT COALESCE(qte,0) INTO disponible FROM equipement WHERE id=NEW.article_id FOR UPDATE;
 SELECT COALESCE(SUM(quantite-consommee-liberee),0) INTO retenu FROM maintenance.gmao_reservation WHERE article_id=NEW.article_id AND id<>NEW.id;
 IF retenu+NEW.quantite-NEW.consommee-NEW.liberee>disponible THEN RAISE EXCEPTION 'Stock disponible après réservations : %', disponible-retenu; END IF;
 IF TG_OP='UPDATE' AND (NEW.dossier_id<>OLD.dossier_id OR NEW.article_id<>OLD.article_id OR NEW.prix_unitaire<>OLD.prix_unitaire OR NEW.quantite<>OLD.quantite) THEN RAISE EXCEPTION 'Les paramètres initiaux de réservation ne sont pas modifiables'; END IF;
 RETURN NEW;
END $$
SQL);
        $this->addSql('CREATE TRIGGER gm_reservation_controle BEFORE INSERT OR UPDATE OR DELETE ON maintenance.gmao_reservation FOR EACH ROW EXECUTE FUNCTION maintenance.gm_verifier_reservation()');
        $this->addSql(<<<'SQL'
CREATE FUNCTION maintenance.gm_verifier_dossier() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF TG_OP='DELETE' THEN RAISE EXCEPTION 'Dossiers GMAO conservés pour traçabilité'; END IF;
 IF OLD.statut IN ('CLOTUREE','REJETEE') THEN RAISE EXCEPTION 'Dossier GMAO verrouillé'; END IF;
 RETURN NEW;
END $$
SQL);
        $this->addSql('CREATE TRIGGER gm_dossier_verrou BEFORE UPDATE OR DELETE ON maintenance.gmao_dossier FOR EACH ROW EXECUTE FUNCTION maintenance.gm_verifier_dossier()');
        $this->addSql(<<<'SQL'
CREATE FUNCTION maintenance.gm_verifier_ligne() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE etat VARCHAR;
BEGIN
 IF TG_OP='DELETE' THEN RAISE EXCEPTION 'Les lignes GMAO ne peuvent pas être supprimées'; END IF;
 IF TG_OP='UPDATE' AND OLD.type<>'TACHE' THEN RAISE EXCEPTION 'Historique, documents, temps et coûts GMAO immuables'; END IF;
 SELECT statut INTO etat FROM maintenance.gmao_dossier WHERE id=NEW.dossier_id;
 IF etat IN ('CLOTUREE','REJETEE') AND NOT (TG_OP='INSERT' AND NEW.type='HISTORIQUE' AND COALESCE(current_setting('citrac.gmao_interne',true),'')='1') THEN RAISE EXCEPTION 'Dossier GMAO verrouillé'; END IF;
 IF TG_OP='UPDATE' AND (NEW.dossier_id<>OLD.dossier_id OR NEW.type<>OLD.type) THEN RAISE EXCEPTION 'Type et dossier de ligne immuables'; END IF;
 RETURN NEW;
END $$
SQL);
        $this->addSql('CREATE TRIGGER gm_ligne_verrou BEFORE INSERT OR UPDATE OR DELETE ON maintenance.gmao_ligne FOR EACH ROW EXECUTE FUNCTION maintenance.gm_verifier_ligne()');
        $this->addSql(<<<'SQL'
CREATE FUNCTION maintenance.gm_verifier_fiche_ancienne() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF COALESCE(current_setting('citrac.gmao_interne',true),'')='1' THEN RETURN NEW; END IF;
 IF EXISTS(SELECT 1 FROM maintenance.gmao_dossier WHERE fiche_id=OLD.id) THEN RAISE EXCEPTION 'Fiche reprise dans le module GMAO V6 : utiliser le dossier maintenance'; END IF;
 IF TG_OP='DELETE' THEN RETURN OLD; END IF;
 RETURN NEW;
END $$
SQL);
        $this->addSql('CREATE TRIGGER gm_fiche_ancienne_verrou BEFORE UPDATE OR DELETE ON maintenance.fiche_intervention FOR EACH ROW EXECUTE FUNCTION maintenance.gm_verifier_fiche_ancienne()');
        $this->addSql(<<<'SQL'
CREATE FUNCTION maintenance.gm_verifier_mouvement() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF COALESCE(OLD.observation,'') LIKE 'GMAO %' THEN RAISE EXCEPTION 'Mouvement GMAO immuable : utiliser un retour dans le dossier'; END IF;
 IF TG_OP='DELETE' THEN RETURN OLD; END IF;
 RETURN NEW;
END $$
SQL);
        $this->addSql('CREATE TRIGGER gm_mouvement_verrou BEFORE UPDATE OR DELETE ON mouvement_equipement FOR EACH ROW EXECUTE FUNCTION maintenance.gm_verifier_mouvement()');
        $this->addSql(<<<'SQL'
CREATE FUNCTION maintenance.gm_verifier_stock_famille() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE retenu BIGINT;
BEGIN
 IF NEW.qte IS DISTINCT FROM OLD.qte AND COALESCE(NEW.qte,0)<COALESCE(OLD.qte,0) THEN
  SELECT COALESCE(SUM(r.quantite-r.consommee-r.liberee),0) INTO retenu FROM maintenance.gmao_reservation r JOIN equipement e ON e.id=r.article_id WHERE e.code_equipement_type_id=NEW.id;
  IF COALESCE(NEW.qte,0)<retenu THEN RAISE EXCEPTION 'Stock famille réservé GMAO : minimum %', retenu; END IF;
 END IF;
 RETURN NEW;
END $$
SQL);
        $this->addSql('CREATE TRIGGER gm_stock_famille_reserve BEFORE UPDATE OF qte ON equipement_type FOR EACH ROW EXECUTE FUNCTION maintenance.gm_verifier_stock_famille()');
    }
    public function down(Schema $schema): void
    { $this->throwIrreversibleMigrationException('Les dossiers et traces de stock doivent être conservés. Restaurer une sauvegarde cohérente de la base et des documents privés pour revenir en arrière.'); }
}
