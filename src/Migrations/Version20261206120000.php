<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261206120000 extends AbstractMigration {
 public function getDescription(): string { return 'V83 : bénéficiaires employés RH, nouveau plan CITRAC et gestion des plans/locaux.'; }
 public function isTransactional(): bool { return true; }
 public function up(Schema $schema): void {
  $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
  foreach(['maintenance.it_affectation','maintenance.it_plan_localisation','maintenance.it_zone_plan','public.rh_employe'] as $t)$this->abortIf($this->connection->fetchOne('SELECT to_regclass(?)::text',[$t])===null,'Table préalable absente : '.$t);
        $this->addSql("ALTER TABLE maintenance.it_plan_localisation ADD COLUMN fond_fichier VARCHAR(255) DEFAULT NULL");
        $this->addSql(<<<'SQL'
ALTER TABLE maintenance.it_affectation ALTER COLUMN utilisateur_id DROP NOT NULL
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE maintenance.it_affectation ADD COLUMN employe_id UUID DEFAULT NULL REFERENCES public.rh_employe(id) ON DELETE RESTRICT
SQL);
        $this->addSql(<<<'SQL'
CREATE INDEX idx_it_affectation_employe ON maintenance.it_affectation(employe_id)
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE maintenance.it_affectation ADD CONSTRAINT it_affectation_beneficiaire_reference CHECK(employe_id IS NOT NULL OR utilisateur_id IS NOT NULL)
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE maintenance.it_plan_localisation ADD COLUMN archive BOOLEAN NOT NULL DEFAULT FALSE
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE maintenance.it_zone_plan ADD COLUMN secteur VARCHAR(255) NOT NULL DEFAULT ''
SQL);
        $this->addSql(<<<'SQL'
CREATE TABLE maintenance.it_journal_plan (
 id UUID NOT NULL PRIMARY KEY, action VARCHAR(40) NOT NULL, reference VARCHAR(80) NOT NULL,
 donnees JSON NOT NULL, auteur VARCHAR(255) NOT NULL, cree_le TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL)
SQL);
        $this->addSql(<<<'SQL'
CREATE INDEX idx_it_journal_plan_date ON maintenance.it_journal_plan(cree_le)
SQL);
        $this->addSql(<<<'SQL'
CREATE TRIGGER it_journal_plan_immuable BEFORE UPDATE OR DELETE ON maintenance.it_journal_plan FOR EACH ROW EXECUTE FUNCTION maintenance.it_journal_immuable()
SQL);
        $this->addSql(<<<'SQL'
CREATE OR REPLACE FUNCTION maintenance.it_affectation_protegee() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF TG_OP='DELETE' THEN RAISE EXCEPTION 'Affectation conservée pour traçabilité'; END IF;
 IF OLD.fin IS NOT NULL OR NEW.fin IS NULL OR
 ROW(NEW.id,NEW.materiel_id,NEW.utilisateur_id,NEW.employe_id,NEW.debut,NEW.beneficiaire,NEW.service_id,NEW.service_libelle,NEW.localisation,NEW.motif,NEW.auteur)
 IS DISTINCT FROM ROW(OLD.id,OLD.materiel_id,OLD.utilisateur_id,OLD.employe_id,OLD.debut,OLD.beneficiaire,OLD.service_id,OLD.service_libelle,OLD.localisation,OLD.motif,OLD.auteur)
 THEN RAISE EXCEPTION 'Seule la restitution d’une affectation active est autorisée'; END IF;
 RETURN NEW;
END $$
SQL);
        $this->addSql(<<<'SQL'
CREATE FUNCTION maintenance.it_affectation_employe_valide() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE s TEXT; sortie DATE;
BEGIN
 IF NEW.employe_id IS NULL OR NEW.utilisateur_id IS NOT NULL THEN RAISE EXCEPTION 'Nouvelle affectation : employé RH obligatoire, pas utilisateur'; END IF;
 SELECT statut,date_sortie INTO s,sortie FROM public.rh_employe WHERE id=NEW.employe_id FOR SHARE;
 IF NOT FOUND OR s<>'actif' OR (sortie IS NOT NULL AND sortie<=CURRENT_DATE) THEN RAISE EXCEPTION 'Employé RH inactif ou sorti'; END IF;
 RETURN NEW;
END $$
SQL);
        $this->addSql(<<<'SQL'
CREATE TRIGGER it_affectation_employe_insert BEFORE INSERT ON maintenance.it_affectation FOR EACH ROW EXECUTE FUNCTION maintenance.it_affectation_employe_valide()
SQL);
        $this->addSql(<<<'SQL'
UPDATE maintenance.it_plan_localisation SET archive=TRUE WHERE code='CITRAC_PARTIEL_01'
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_plan_localisation(id,code,titre,source,contours,largeur,hauteur,archive) VALUES ('3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC_COMPLET_20261206','CITRAC — plan du 6 décembre 2026','Plan_CITRAC.xlsx · Feuil1 · B6:AK53','plan-citrac-v83-contours.svg',2501,1007,FALSE)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('7bc53242-c241-54f5-8a25-5859e5b0e2b0','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-K8','Cuisine','K8:K12','REZ DE CHAUSSEE - ADMINISTRATION',2371,298,300,983)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('8add9a18-f915-58a3-8e71-9d4694305270','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-L8','Shipping','L8:M10','REZ DE CHAUSSEE - ADMINISTRATION',2671,298,600,576)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('544ce073-a86f-5dcc-904b-d471a38d1f03','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-N8','INFORMATIQUE','N8:O10','REZ DE CHAUSSEE - ADMINISTRATION',3271,298,600,576)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('3394f08b-8120-5000-8368-6010765cbf84','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-R8','BUREAU ACHATS FEVES','R8:T10','REZ DE CHAUSSEE - ADMINISTRATION',4374,298,980,576)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('ae663e8f-ad3a-55c2-b44b-d740307fe316','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-AB8','Bureau Maintenance','AB8:AD15','REZ DE CHAUSSEE - MAINTENANCE',7225,298,900,2006)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('d1340015-ccbe-5e23-97ea-a07c4793edd7','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-AE8','Atelier Maintenance','AE8:AI15','REZ DE CHAUSSEE - MAINTENANCE',8125,298,1276,2006)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('8346360f-00e5-5a49-8ce3-7dbec964f43e','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-B10','Bureau A4','B10:B11','1er Etage - Conditionnement',0,665,300,407)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('6d4c7775-e4de-5ab4-98d2-67cc83a849d1','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-D10','bureau A1','D10:D11','1er Etage - Conditionnement',388,665,300,407)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('55df65fb-567e-572b-b972-7111f55392d9','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-B12','Labo A1','B12:B13','1er Etage - Conditionnement',0,1072,300,616)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('999236b8-e56f-5221-8d44-95d16dd107ad','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-D12','bureau A2','D12:D13','1er Etage - Conditionnement',388,1072,300,616)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('b83f2cc6-d995-5b29-9bb2-72959438eed8','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-R12','reception','R12:R16','REZ DE CHAUSSEE - ADMINISTRATION',4374,1072,352,1440)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('072c3f94-e91b-596f-82d7-f1c5c6496e37','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-K13','Toilettes RC','K13:K17','REZ DE CHAUSSEE - ADMINISTRATION',2371,1281,300,1440)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('e74b3851-8ddb-52b5-a050-8e74853543fd','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-B14','Labo A2','B14:B15','1er Etage - Conditionnement',0,1688,300,616)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('2bbaabc5-47f9-5245-ab91-7fdc15a91c89','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-D14','Bureau A3','D14:D15','1er Etage - Conditionnement',388,1688,300,616)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('b9e89047-45d3-500a-bfd1-e6ecb2fd1626','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-G15','Pont Bascule','G15:G18','',1363,1897,300,993)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('2dbdd663-1458-5576-8041-0fed174f0b43','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-U15','Assurance Qualite','U15:U20','REZ DE CHAUSSEE - ADMINISTRATION',5354,1897,300,1410)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('8df9a39f-95b0-502d-bf14-f399c53d4614','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-K18','Salle serveur','K18:L20','REZ DE CHAUSSEE - ADMINISTRATION',2371,2721,600,586)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('438f219a-9f56-5c62-9b35-174a9839fad8','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-M18','salle electrique','M18:N20','REZ DE CHAUSSEE - ADMINISTRATION',2971,2721,600,586)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('dc35b001-9b84-5682-a493-d4aadef8a019','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-R18','Caisse','R18:R20','REZ DE CHAUSSEE - ADMINISTRATION',4374,2721,352,586)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('dac8a17b-0b25-5572-b13d-5dd0a9db858b','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-T18','RH','T18:T20','REZ DE CHAUSSEE - ADMINISTRATION',5054,2721,300,586)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('0567452b-2e3f-58a8-bf44-7f6c4cfda617','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-Y19','CHEF MAGASIN PDR','Y19:AA23','1er Etage - MAINTENANCE',6325,2890,900,1033)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('8e5a185b-07d5-5065-9794-5be5eac24e18','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-AB19','HSE & TECHNICIENS','AB19:AD23','1er Etage - MAINTENANCE',7225,2890,900,1033)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('1c5643f2-4a9a-5f11-b2b2-d93659fc299e','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-AE19','Chef Maintenance','AE19:AH23','1er Etage - MAINTENANCE',8125,2890,1200,1033)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('559a8660-16bf-5b2b-bb8f-96ef269764ae','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-B20','Bureau A4','B20:B21','2e Etage - Conditionnement',0,3098,300,417)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('fc7ecafb-fc92-5742-be3b-80ad5511ed84','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-D20','bureau A1','D20:D21','2e Etage - Conditionnement',388,3098,300,417)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('0a8aa716-12bd-5dc8-9277-7ac616c2a62e','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-B22','Labo A1','B22:B23','2e Etage - Conditionnement',0,3515,300,407)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('1f21f458-3ada-50ca-aedc-aac352010b6b','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-D22','bureau A2','D22:D23','2e Etage - Conditionnement',388,3515,300,407)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('749b8d6d-7386-5c4c-8760-b50ddd76853c','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-B24','Labo A2','B24:B25','2e Etage - Conditionnement',0,3923,300,407)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('5c45c9a0-c008-5d7c-933e-f9445c985238','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-D24','Bureau A3','D24:D25','2e Etage - Conditionnement',388,3923,300,407)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('a6476436-2562-5039-afa5-d3efb1587043','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-G24','Labo Microbi','G24:G27','',1363,3923,300,814)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('e5c62d53-d589-572b-804e-e62bfb491aaa','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-K24','PDG','K24:K39','1ER ETAGE - ADMINISTRATION',2371,3923,300,3237)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('976b413b-f793-526d-961c-a5b7a75398be','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-L24','Direction Générale','L24:M26','1ER ETAGE - ADMINISTRATION',2671,3923,600,616)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('4357d708-bb2e-5c44-9ea6-3d22b2d7cee3','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-N24','Direction Logistique','N24:O26','1ER ETAGE - ADMINISTRATION',3271,3923,600,616)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('35455227-9498-5ced-8feb-87bcc30deaab','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-U30','Chef Comptable','U30:U34','1ER ETAGE - ADMINISTRATION',5354,5144,300,1003)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('6b2cc5e4-7720-5af1-be03-669f8f543d90','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-T35','Comptabilité','T35:U38','1ER ETAGE - ADMINISTRATION',5054,6147,600,804)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('4bbc7505-0523-564e-b163-f62544e0ba59','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-AG41','Magasin Stockage Pdts Finis (1)','AG41:AH53','',8724,7368,600,2632)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('518109fc-50d6-5422-a49b-3f8499ad245e','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-AJ41','Magasin Stockage Pdts Finis (2)','AJ41:AK53','',9400,7368,600,2632)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('24fde95a-b451-50e6-bd24-a2418590e46f','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-B42','Magasin Fèves','B42:F53','',0,7577,1363,2423)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('b66a9568-6c4c-5bee-8c5b-327e07cd750d','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-G42','Engagement','G42:I53','',1363,7577,708,2423)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('93f1f441-dba4-579f-8aec-29a6252504d7','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-K42','Zone Roge','K42:O53','',2371,7577,1499,2423)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('fc696905-10a1-5d2d-bf29-86501305c156','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-Q43','Resp, Labo','Q43:Q45','',4034,7786,340,606)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('7d3a9957-db6e-56fd-be69-b21dbb870156','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-P46','Centre de contrôle Broyage','P46:U53','',3870,8391,1783,1609)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('5f898fab-ab6d-5305-984b-dd718c33288c','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-W46','Zone Presse','W46:Z53','',5725,8391,1200,1609)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('0cb6f108-7f59-5732-96bd-a97ea4c5767e','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-AA46','Moulage','AA46:AB49','',6925,8391,600,804)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('5bbfc4ef-9288-5d49-a923-294630de362e','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-AC46','Salle Critalisation 1','AC46:AD49','',7525,8391,600,804)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,secteur,x,y,largeur,hauteur) VALUES ('7005580f-e52e-548d-821a-2c436261ca9e','3edf7b21-7029-5834-a5fe-7b12288e4b9a','CITRAC-2026-AE46','Salle Critalisation 2','AE46:AF49','',8125,8391,600,804)
SQL);
        $this->addSql(<<<'SQL'
COMMENT ON COLUMN maintenance.it_affectation.employe_id IS '(DC2Type:uuid)'
SQL);
        $this->addSql(<<<'SQL'
COMMENT ON COLUMN maintenance.it_journal_plan.id IS '(DC2Type:uuid)'
SQL);
        $this->addSql(<<<'SQL'
COMMENT ON COLUMN maintenance.it_journal_plan.cree_le IS '(DC2Type:datetime_immutable)'
SQL);
 }
 public function down(Schema $schema): void { throw new \Doctrine\Migrations\Exception\IrreversibleMigration('Préserver les affectations et localisations ; restauration par sauvegarde planifiée.'); }
}
