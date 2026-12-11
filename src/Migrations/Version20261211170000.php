<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261211170000 extends AbstractMigration {
 public function getDescription(): string {return 'V106 : instantané privé du compte rendu généré, indépendant du PDF chargé.';}
 public function up(Schema $schema): void {
  $this->abortIf(!$this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform,'PostgreSQL requis.');
  $this->addSql("CREATE TABLE public.reunion_cr_genere_v106 (reunion_id uuid PRIMARY KEY REFERENCES public.reunion(id) ON DELETE CASCADE, pdf_base64 text NOT NULL, genere_le timestamp NOT NULL DEFAULT timezone('UTC',now()), genere_par varchar(180) NOT NULL, publie boolean NOT NULL DEFAULT false, revision integer NOT NULL DEFAULT 1 CHECK (revision>0), sha256 char(64) NOT NULL)");
 }
 public function down(Schema $schema): void {$this->addSql('DROP TABLE public.reunion_cr_genere_v106');}
}
