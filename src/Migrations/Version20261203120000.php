<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261203120000 extends AbstractMigration {
 public function getDescription(): string { return 'V72 : site de déchargement et indicateur refoulé ; aucune donnée existante supprimée.'; }
 public function up(Schema $schema): void {
  $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
  $this->abortIf(!$this->connection->createSchemaManager()->tablesExist(['stock_dechargement_cacao']),'Table stock_dechargement_cacao absente : appliquer les migrations existantes.');
  $this->addSql("ALTER TABLE stock_dechargement_cacao ADD site_dechargement VARCHAR(50) DEFAULT NULL, ADD refoule BOOLEAN DEFAULT FALSE NOT NULL");
  $this->addSql('CREATE INDEX idx_dechargement_site ON stock_dechargement_cacao(site_dechargement)');
  $this->addSql('CREATE INDEX idx_dechargement_refoule ON stock_dechargement_cacao(refoule)');
 }
 public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Conserver les sites et statuts refoulés ; restaurer une sauvegarde si nécessaire.'); }
}
