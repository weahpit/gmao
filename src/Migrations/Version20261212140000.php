<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261212140000 extends AbstractMigration {
 public function getDescription():string{return 'V114 : structures personnalisées et types de pièces RH.';}
 public function up(Schema $schema):void {
  $this->abortIf(!$this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform,'PostgreSQL requis.');
  $this->addSql("CREATE TABLE public.rh_reference_v114(code varchar(40) PRIMARY KEY,famille varchar(20) NOT NULL CHECK(famille IN ('structure','piece')),libelle varchar(120) NOT NULL CHECK(length(trim(libelle))>0))");
  $this->addSql("CREATE UNIQUE INDEX uniq_rh_reference_v114 ON public.rh_reference_v114(famille,lower(trim(libelle)))");
  $this->addSql("ALTER TABLE public.rh_employe ADD structure_autre varchar(120) DEFAULT NULL");
  $this->addSql("ALTER TABLE public.rh_document ADD type_libelle varchar(120) DEFAULT NULL");
 }
 public function down(Schema $schema):void {
  $this->abortIf((bool)$this->connection->fetchOne("SELECT 1 FROM public.rh_employe WHERE structure_autre IS NOT NULL UNION ALL SELECT 1 FROM public.rh_document WHERE type_libelle IS NOT NULL LIMIT 1"),'Des dossiers utilisent V114 : rollback destructif refusé.');
  $this->addSql('ALTER TABLE public.rh_document DROP type_libelle');$this->addSql('ALTER TABLE public.rh_employe DROP structure_autre');$this->addSql('DROP TABLE public.rh_reference_v114');
 }
}
