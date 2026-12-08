<?php

declare(strict_types=1);
namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** V90 : programmation des destinataires et file d’envoi des notifications e-mail. */
final class Version20261209120000 extends AbstractMigration
{
    public function getDescription(): string { return 'V90 : tables notification_regle et notification_mail (aucune donnée métier modifiée).'; }
    public function up(Schema $schema): void
    {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
        $this->addSql("CREATE TABLE public.notification_regle (id UUID NOT NULL, code VARCHAR(40) NOT NULL, module VARCHAR(40) NOT NULL, libelle VARCHAR(160) NOT NULL, declenchement VARCHAR(160) NOT NULL, moment VARCHAR(20) DEFAULT NULL, actif BOOLEAN NOT NULL DEFAULT FALSE, destinataires JSON NOT NULL DEFAULT '[]', modifie_le TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, modifie_par VARCHAR(180) DEFAULT NULL, PRIMARY KEY(id))");
        $this->addSql('CREATE UNIQUE INDEX uniq_notification_regle_code ON public.notification_regle (code)');
        $this->addSql("ALTER TABLE public.notification_regle ADD CONSTRAINT notification_regle_moment CHECK (moment IS NULL OR moment IN ('ENREGISTREMENT','VALIDATION_DG'))");
        $this->addSql("ALTER TABLE public.notification_regle ADD CONSTRAINT notification_regle_destinataires CHECK (json_typeof(destinataires) = 'array')");
        $this->addSql("CREATE TABLE public.notification_mail (id UUID NOT NULL, cle_evenement VARCHAR(120) NOT NULL, rubrique VARCHAR(40) NOT NULL, destinataire VARCHAR(180) NOT NULL, sujet VARCHAR(255) NOT NULL, contenu TEXT NOT NULL, cree_le TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, envoye_le TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, tentatives INT NOT NULL DEFAULT 0, prochain_essai TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW(), erreur VARCHAR(255) DEFAULT NULL, PRIMARY KEY(id))");
        $this->addSql('CREATE UNIQUE INDEX uniq_notification_mail_event ON public.notification_mail (cle_evenement, destinataire)');
        $this->addSql('CREATE INDEX idx_notification_mail_file ON public.notification_mail (envoye_le, prochain_essai)');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS public.notification_mail');
        $this->addSql('DROP TABLE IF EXISTS public.notification_regle');
    }
}
