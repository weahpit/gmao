<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Authentification à double facteur (code envoyé par e-mail).
 *
 * Migration idempotente : la colonne peut être ajoutée sans risque si elle
 * existe déjà (base partiellement migrée ou migration rejouée).
 */
final class Version20261221120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout du réglage d’authentification à double facteur sur les utilisateurs (idempotent).';
    }

    public function up(Schema $schema): void
    {
        // Table `user` : nom réservé PostgreSQL, donc toujours entre guillemets.
        $this->addSql('ALTER TABLE IF EXISTS public."user" ADD COLUMN IF NOT EXISTS two_factor_enabled BOOLEAN NOT NULL DEFAULT FALSE');
        // Filet de sécurité si le search_path ne pointe pas sur public.
        $this->addSql('ALTER TABLE IF EXISTS "user" ADD COLUMN IF NOT EXISTS two_factor_enabled BOOLEAN NOT NULL DEFAULT FALSE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE IF EXISTS public."user" DROP COLUMN IF EXISTS two_factor_enabled');
        $this->addSql('ALTER TABLE IF EXISTS "user" DROP COLUMN IF EXISTS two_factor_enabled');
    }
}
