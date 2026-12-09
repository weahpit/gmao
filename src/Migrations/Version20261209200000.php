<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209200000 extends AbstractMigration
{
 public function getDescription(): string{return 'V95 : état exclusif utilisateurs, alertes internes et journal transversal CITRAC.';}
 public function up(Schema $schema): void {
  $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
  // Table utilisateur trouvée depuis le schéma reçu : pas de nom arbitraire.
  $tables=$this->connection->fetchAllAssociative("SELECT table_schema,table_name FROM information_schema.columns WHERE column_name IN ('active','bloque','email','password') GROUP BY table_schema,table_name HAVING COUNT(DISTINCT column_name)=4");
  $this->abortIf(count($tables)!==1,'Table des utilisateurs non identifiée de manière unique.');
  $user=$this->connection->quoteIdentifier($tables[0]['table_schema']).'.'.$this->connection->quoteIdentifier($tables[0]['table_name']);
  $this->addSql('UPDATE '.$user.' SET active=false WHERE bloque=true AND active=true');
  $this->addSql('ALTER TABLE '.$user.' ADD CONSTRAINT chk_user_etat_v95 CHECK (NOT (COALESCE(active,false) AND COALESCE(bloque,false)))');
  $this->addSql("CREATE TABLE public.citrac_alerte_interne (id UUID NOT NULL,cle VARCHAR(120) NOT NULL,user_id UUID NOT NULL,code VARCHAR(40) NOT NULL,titre VARCHAR(255) NOT NULL,reference_id VARCHAR(80) DEFAULT NULL,cree_le TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,lu_le TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,PRIMARY KEY(id),CONSTRAINT uniq_alerte_interne UNIQUE(cle,user_id))");
  $this->addSql('CREATE INDEX idx_alerte_user_date ON public.citrac_alerte_interne(user_id,cree_le DESC)');
  $this->addSql('CREATE INDEX idx_alerte_user_non_lue ON public.citrac_alerte_interne(user_id) WHERE lu_le IS NULL');
  $this->addSql("CREATE TABLE public.citrac_activite (id UUID NOT NULL,cree_le TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,module VARCHAR(80) NOT NULL,entite VARCHAR(100) NOT NULL,reference_id VARCHAR(80) NOT NULL,action VARCHAR(20) NOT NULL,acteur VARCHAR(180) NOT NULL,details JSON NOT NULL,PRIMARY KEY(id))");
  $this->addSql('CREATE INDEX idx_activite_date ON public.citrac_activite(cree_le)');
 }
 public function down(Schema $schema): void {
  $this->addSql('DROP TABLE public.citrac_alerte_interne');$this->addSql('DROP TABLE public.citrac_activite');
  $tables=$this->connection->fetchAllAssociative("SELECT table_schema,table_name FROM information_schema.table_constraints WHERE constraint_name='chk_user_etat_v95'");
  foreach($tables as $t)$this->addSql('ALTER TABLE '.$this->connection->quoteIdentifier($t['table_schema']).'.'.$this->connection->quoteIdentifier($t['table_name']).' DROP CONSTRAINT chk_user_etat_v95');
 }
}
