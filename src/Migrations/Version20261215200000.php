<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261215200000 extends AbstractMigration {
 public function getDescription():string{return 'V119 : révision des rubriques personnelles modifiables.';}
 public function up(Schema $schema):void {
  $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
  $this->addSql('ALTER TABLE public.reunion_profil_rubriques ADD revision_v119 integer NOT NULL DEFAULT 0 CHECK(revision_v119 >= 0)');
 }
 public function down(Schema $schema):void {$this->abortIf((bool)$this->connection->fetchOne('SELECT 1 FROM public.reunion_profil_rubriques WHERE revision_v119>0 LIMIT 1'),'Profils modifiés : retour arrière refusé.');$this->addSql('ALTER TABLE public.reunion_profil_rubriques DROP revision_v119');}
}
