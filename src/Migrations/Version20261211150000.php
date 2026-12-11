<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261211150000 extends AbstractMigration {
 public function getDescription(): string {return 'V105 : ordre de passage par défaut des profils de participants.';}
 public function up(Schema $schema): void {
  $this->abortIf(!$this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform,'PostgreSQL requis.');
  $this->abortIf(!$this->connection->fetchOne("SELECT to_regclass('public.reunion_profil_rubriques')"),'Appliquer la migration Réunions V101 avant V105.');
  $this->addSql('ALTER TABLE public.reunion_profil_rubriques ADD COLUMN ordre_passage integer DEFAULT NULL');
  $this->addSql('ALTER TABLE public.reunion_profil_rubriques ADD CONSTRAINT chk_profil_ordre_passage_v105 CHECK (ordre_passage IS NULL OR ordre_passage BETWEEN 1 AND 9999)');
 }
 public function down(Schema $schema): void {$this->addSql('ALTER TABLE public.reunion_profil_rubriques DROP CONSTRAINT chk_profil_ordre_passage_v105');$this->addSql('ALTER TABLE public.reunion_profil_rubriques DROP COLUMN ordre_passage');}
}
