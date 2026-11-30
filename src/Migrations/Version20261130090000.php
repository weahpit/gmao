<?php

declare(strict_types=1);
namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'V5.8 : volume des formules derive de leur poids deja impute ; aucun plafond initial saisi.';
    }
    public function up(Schema $schema): void
    {
        // Ne pas creer un module absent ; conserver les historiques et affectations.
        if (!$this->connection->createSchemaManager()->tablesExist(['lg_formule_export'])) return;
        $this->addSql('UPDATE lg_formule_export SET volume = utilise');
    }
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Les anciens plafonds manuels ne peuvent pas etre reconstruits. Restaurer la sauvegarde si necessaire.');
    }
}
