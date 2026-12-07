<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261207120000 extends AbstractMigration {
 public function getDescription(): string {return 'V84 : photo privée facultative des matériels informatiques.';}
 public function isTransactional(): bool {return true;}
 public function up(Schema $schema): void {
  $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
  $this->abortIf($this->connection->fetchOne("SELECT to_regclass('maintenance.it_materiel')::text")===null,'Installer le parc informatique avant V84.');
  $this->addSql("ALTER TABLE maintenance.it_materiel ADD COLUMN photo_fichier VARCHAR(255) DEFAULT NULL");
 }
 public function down(Schema $schema): void {throw new \Doctrine\Migrations\Exception\IrreversibleMigration('Préserver les références aux photos privées ; restauration par sauvegarde planifiée.');}
}
