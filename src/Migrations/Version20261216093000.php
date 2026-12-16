<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261216093000 extends AbstractMigration {
 public function getDescription():string{return 'V120 : clôture des CV de déblocage et d’exécution.';}
 public function up(Schema $schema):void {
  $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
  foreach(['cv_deblocage','cv_execution'] as $t){
   $this->addSql('ALTER TABLE logistique.'.$t.' ADD cloture_le timestamptz NULL');
   $this->addSql('ALTER TABLE logistique.'.$t.' ADD cloture_par varchar(180) NULL');
   $this->addSql('ALTER TABLE logistique.'.$t.' ADD motif_cloture varchar(255) NULL');
   $this->addSql('CREATE INDEX idx_'.$t.'_cloture_le ON logistique.'.$t.' (cloture_le)');
  }
 }
 public function down(Schema $schema):void {
  $clos=(int)$this->connection->fetchOne('SELECT (SELECT COUNT(*) FROM logistique.cv_deblocage WHERE cloture_le IS NOT NULL) + (SELECT COUNT(*) FROM logistique.cv_execution WHERE cloture_le IS NOT NULL)');
  $this->abortIf($clos>0,'Des CV sont clôturés : retour arrière refusé.');
  foreach(['cv_deblocage','cv_execution'] as $t){
   $this->addSql('DROP INDEX logistique.idx_'.$t.'_cloture_le');
   $this->addSql('ALTER TABLE logistique.'.$t.' DROP motif_cloture');
   $this->addSql('ALTER TABLE logistique.'.$t.' DROP cloture_par');
   $this->addSql('ALTER TABLE logistique.'.$t.' DROP cloture_le');
  }
 }
}
