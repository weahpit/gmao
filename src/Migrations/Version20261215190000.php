<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261215190000 extends AbstractMigration {
 public function getDescription():string{return 'V118 : IP publique/pays de présence et notifications de connexion/déconnexion.';}
 public function up(Schema $schema):void {
  $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
  $this->abortIf(!$this->connection->fetchOne("SELECT to_regclass('public.citrac_presence_v117')::text"),'Migration V117 requise.');
  $this->addSql("ALTER TABLE public.citrac_presence_v117 ADD ip_publique inet, ADD pays_code varchar(2), ADD pays_nom varchar(100), ADD geo_source varchar(20)");
  $this->addSql("CREATE TABLE public.citrac_notice_v118 (id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,user_id uuid NOT NULL REFERENCES public.\"user\"(id) ON DELETE CASCADE,action varchar(20) NOT NULL CHECK(action IN ('CONNEXION','DECONNEXION')),cree_le timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP)");
  $this->addSql('CREATE INDEX idx_notice_date_v118 ON public.citrac_notice_v118(cree_le,id)');
 }
 public function down(Schema $schema):void {
  $this->abortIf((bool)$this->connection->fetchOne('SELECT 1 FROM public.citrac_notice_v118 LIMIT 1')||(bool)$this->connection->fetchOne('SELECT 1 FROM public.citrac_presence_v117 WHERE ip_publique IS NOT NULL OR pays_code IS NOT NULL LIMIT 1'),'Données V118 présentes : retour arrière destructif refusé.');
  $this->addSql('DROP TABLE public.citrac_notice_v118');$this->addSql('ALTER TABLE public.citrac_presence_v117 DROP ip_publique,DROP pays_code,DROP pays_nom,DROP geo_source');
 }
}
