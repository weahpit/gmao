<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261208170000 extends AbstractMigration {
 public function getDescription(): string {return 'V87 : format explicite des échanges enrichis, sans conversion du texte historique.';}
 public function up(Schema $schema): void {
  $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
  $this->addSql("ALTER TABLE public.reclamation_message ADD COLUMN format_contenu VARCHAR(12) NOT NULL DEFAULT 'TEXTE'");
  $this->addSql("ALTER TABLE public.reclamation_message ADD CONSTRAINT reclamation_format_v87 CHECK(format_contenu IN ('TEXTE','MARKDOWN'))");
 }
 public function down(Schema $schema): void {throw new \Doctrine\Migrations\Exception\IrreversibleMigration('Préserver le format des messages ; restaurer une sauvegarde si nécessaire.');}
}
