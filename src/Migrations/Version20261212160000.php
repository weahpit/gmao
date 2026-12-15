<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261212160000 extends AbstractMigration {
 public function getDescription():string{return 'V115 : dates BV, valeurs et taxes du dossier embarquement.';}
 public function up(Schema $schema):void {
  $this->abortIf(!$this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform,'PostgreSQL requis.');
  $this->addSql('ALTER TABLE public.lg_suivi_embarquement ADD date_obtention_bv DATE DEFAULT NULL, ADD date_peremption_bv DATE DEFAULT NULL, ADD dus NUMERIC(16,2) DEFAULT NULL, ADD autres_taxes NUMERIC(16,2) DEFAULT NULL');
  $this->addSql('ALTER TABLE public.lg_suivi_embarquement ADD CONSTRAINT chk_bv_dates_v115 CHECK(date_obtention_bv IS NULL OR date_peremption_bv IS NULL OR date_peremption_bv >= date_obtention_bv), ADD CONSTRAINT chk_taxes_v115 CHECK((dus IS NULL OR dus >= 0) AND (autres_taxes IS NULL OR autres_taxes >= 0))');
 }
 public function down(Schema $schema):void {
  $this->abortIf((bool)$this->connection->fetchOne('SELECT 1 FROM public.lg_suivi_embarquement WHERE date_obtention_bv IS NOT NULL OR date_peremption_bv IS NOT NULL OR dus IS NOT NULL OR autres_taxes IS NOT NULL LIMIT 1'),'Des dossiers utilisent V115 : rollback destructif refusé.');
  $this->addSql('ALTER TABLE public.lg_suivi_embarquement DROP CONSTRAINT chk_bv_dates_v115, DROP CONSTRAINT chk_taxes_v115, DROP date_obtention_bv, DROP date_peremption_bv, DROP dus, DROP autres_taxes');
 }
}
