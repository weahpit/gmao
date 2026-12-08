<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209150000 extends AbstractMigration
{
    public function getDescription(): string { return 'V91 : pièces jointes PDF et événements uniques de notifications.'; }
    public function up(Schema $schema): void
    {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
        $this->addSql("ALTER TABLE public.notification_mail ADD pieces_jointes JSON NOT NULL DEFAULT '[]'");
        $this->addSql("CREATE TABLE public.notification_evenement (cle VARCHAR(120) NOT NULL, cree_le TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(cle))");
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE public.notification_evenement');
        $this->addSql('ALTER TABLE public.notification_mail DROP pieces_jointes');
    }
}
