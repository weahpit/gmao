<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Gestion de la dernière version APK (idempotent). */
final class Version20261222130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Table des versions APK publiées depuis l’administration (idempotent).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
CREATE TABLE IF NOT EXISTS public.apk_version (
    id UUID NOT NULL,
    version VARCHAR(30) NOT NULL,
    fichier VARCHAR(255) NOT NULL,
    nom_original VARCHAR(255) NOT NULL,
    taille BIGINT NOT NULL DEFAULT 0,
    notes TEXT DEFAULT NULL,
    actif BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
    created_by VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (id)
)
SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_apk_version ON public.apk_version (version)');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_apk_version_active ON public.apk_version (actif, created_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS public.apk_version');
    }
}
