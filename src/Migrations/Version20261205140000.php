<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205140000 extends AbstractMigration {
    public function getDescription(): string { return 'V82 : localisation du parc informatique sur le plan CITRAC partiel fourni.'; }
    public function isTransactional(): bool { return true; }
    public function up(Schema $schema): void {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
        $this->abortIf($this->connection->fetchOne('SELECT to_regclass(?)::text',['maintenance.it_materiel'])===null,'Installer le parc informatique avant V82.');
        $this->addSql(<<<'SQL'
CREATE TABLE maintenance.it_plan_localisation (
 id UUID NOT NULL PRIMARY KEY, code VARCHAR(80) NOT NULL UNIQUE, titre VARCHAR(255) NOT NULL,
 source VARCHAR(255) NOT NULL, contours VARCHAR(80) NOT NULL, largeur INTEGER NOT NULL, hauteur INTEGER NOT NULL,
 CHECK(largeur>0 AND hauteur>0))
SQL);
        $this->addSql(<<<'SQL'
CREATE TABLE maintenance.it_zone_plan (
 id UUID NOT NULL PRIMARY KEY, plan_id UUID NOT NULL REFERENCES maintenance.it_plan_localisation(id) ON DELETE RESTRICT,
 code VARCHAR(80) NOT NULL UNIQUE, libelle VARCHAR(255) NOT NULL, cellules VARCHAR(30) NOT NULL,
 x INTEGER NOT NULL, y INTEGER NOT NULL, largeur INTEGER NOT NULL, hauteur INTEGER NOT NULL,
 CHECK(x>=0 AND y>=0 AND largeur>0 AND hauteur>0 AND x+largeur<=10000 AND y+hauteur<=10000))
SQL);
        $this->addSql(<<<'SQL'
CREATE INDEX idx_it_zone_plan_parent ON maintenance.it_zone_plan(plan_id)
SQL);
        $this->addSql(<<<'SQL'
ALTER TABLE maintenance.it_materiel ADD COLUMN zone_plan_id UUID DEFAULT NULL REFERENCES maintenance.it_zone_plan(id) ON DELETE RESTRICT
SQL);
        $this->addSql(<<<'SQL'
CREATE INDEX idx_it_materiel_zone_plan ON maintenance.it_materiel(zone_plan_id)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_plan_localisation(id,code,titre,source,contours,largeur,hauteur) VALUES ('d668e88f-6033-51e0-8223-41d886a73e3d','CITRAC_PARTIEL_01','CITRAC — plan partiel fourni','Plan_CITRAC.xlsx · Feuil1 · H7:R19','plan-citrac-partiel-contours.svg',769,269)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,x,y,largeur,hauteur) VALUES ('693a8ae3-0fdb-5eb0-ba30-d604bb47af4b','d668e88f-6033-51e0-8223-41d886a73e3d','CITRAC-H7','Cuisine','H7:H11',0,0,871,3903)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,x,y,largeur,hauteur) VALUES ('b4e7e66d-3500-5d87-a815-f705f85d10ff','d668e88f-6033-51e0-8223-41d886a73e3d','CITRAC-I7','Shipping','I7:J9',871,0,1951,2305)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,x,y,largeur,hauteur) VALUES ('67cc413a-5f11-525d-9638-e78bc321740f','d668e88f-6033-51e0-8223-41d886a73e3d','CITRAC-K7','INFORMATIQUE','K7:L9',2822,0,1951,2305)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,x,y,largeur,hauteur) VALUES ('a383a987-3dcc-5ea2-8e2b-99f6a5d5b20b','d668e88f-6033-51e0-8223-41d886a73e3d','CITRAC-O7','BUREAU ACHATS FEVES','O7:Q9',6723,0,2210,2305)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,x,y,largeur,hauteur) VALUES ('3dbe3650-22a5-537f-9888-112bca2c1a25','d668e88f-6033-51e0-8223-41d886a73e3d','CITRAC-H12','Toilettes RC','H12:H16',0,3903,871,3829)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,x,y,largeur,hauteur) VALUES ('ce5892da-640e-577c-abe4-ae6048eb1bff','d668e88f-6033-51e0-8223-41d886a73e3d','CITRAC-R14','Assurance Qualite','R14:R19',8934,5428,1066,4572)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,x,y,largeur,hauteur) VALUES ('74e37d24-ea77-5ff9-9516-84d731fcaf84','d668e88f-6033-51e0-8223-41d886a73e3d','CITRAC-H17','Salle serveur','H17:I19',0,7732,1846,2268)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,x,y,largeur,hauteur) VALUES ('e44c76bc-4540-5618-a355-06084a7a25a2','d668e88f-6033-51e0-8223-41d886a73e3d','CITRAC-J17','salle electrique','J17:K19',1846,7732,1951,2268)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,x,y,largeur,hauteur) VALUES ('33d444af-2834-58a0-ba11-e579a95cc34f','d668e88f-6033-51e0-8223-41d886a73e3d','CITRAC-L17','Ascensseurr','L17:L19',3797,7732,975,2268)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO maintenance.it_zone_plan(id,plan_id,code,libelle,cellules,x,y,largeur,hauteur) VALUES ('80d14dd2-3052-565a-80a4-d05109940ff6','d668e88f-6033-51e0-8223-41d886a73e3d','CITRAC-Q17','RH','Q17:Q19',8049,7732,884,2268)
SQL);
        $this->addSql("COMMENT ON COLUMN maintenance.it_plan_localisation.id IS '(DC2Type:uuid)'");
        $this->addSql("COMMENT ON COLUMN maintenance.it_zone_plan.id IS '(DC2Type:uuid)'");
        $this->addSql("COMMENT ON COLUMN maintenance.it_zone_plan.plan_id IS '(DC2Type:uuid)'");
        $this->addSql("COMMENT ON COLUMN maintenance.it_materiel.zone_plan_id IS '(DC2Type:uuid)'");
    }
    public function down(Schema $schema): void { throw new \Doctrine\Migrations\Exception\IrreversibleMigration('Préserver les localisations ; restauration par sauvegarde planifiée.'); }
}
