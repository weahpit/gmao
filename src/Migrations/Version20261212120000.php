<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261212120000 extends AbstractMigration {
 public function getDescription(): string {return 'V113 : états du parc configurables et structure des employés.';}
 public function up(Schema $schema): void {
  $this->abortIf(!$this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform,'PostgreSQL requis.');
  $this->addSql("ALTER TABLE public.rh_employe ADD structure varchar(10) NOT NULL DEFAULT 'CITRAC'");
  $this->addSql("ALTER TABLE public.rh_employe ADD CONSTRAINT chk_rh_structure_v113 CHECK(structure IN ('CITRAC','IVCAO','AUTRES'))");
  $this->addSql("CREATE TABLE maintenance.it_etat_v113(code varchar(20) PRIMARY KEY,libelle varchar(80) NOT NULL CHECK(length(trim(libelle))>0))");
  $this->addSql("CREATE UNIQUE INDEX uniq_it_etat_libelle_v113 ON maintenance.it_etat_v113(lower(libelle))");
  $this->addSql("INSERT INTO maintenance.it_etat_v113(code,libelle) VALUES ('FONCTIONNEL','Fonctionnel'),('HORS_SERVICE','Hors service')");
 }
 public function down(Schema $schema): void {
  $this->abortIf((bool)$this->connection->fetchOne("SELECT 1 FROM maintenance.it_materiel WHERE etat NOT IN ('DISPONIBLE','AFFECTE','MAINTENANCE','REFORME') LIMIT 1"),'Des matériels utilisent des états V113 : revenir aux états historiques avant le rollback.');
  $this->addSql('DROP TABLE maintenance.it_etat_v113');$this->addSql('ALTER TABLE public.rh_employe DROP CONSTRAINT chk_rh_structure_v113');$this->addSql('ALTER TABLE public.rh_employe DROP structure');
 }
}
