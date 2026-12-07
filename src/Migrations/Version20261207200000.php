<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261207200000 extends AbstractMigration {
 public function getDescription(): string {return 'V86 cumulative : matériel technique, rapports multiples, pièces jointes et file de notifications.';}
 public function isTransactional(): bool {return true;}
 public function up(Schema $schema): void {
  $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
  foreach(['maintenance.it_materiel','public.lg_suivi_embarquement','public.reclamation_message'] as $t)$this->abortIf($this->connection->fetchOne('SELECT to_regclass(?)::text',[$t])===null,'Installer les migrations V85 et antérieures avant V86.');
  foreach(['cpu','ram','os','domaine','disque_dur'] as $c)$this->addSql("ALTER TABLE maintenance.it_materiel ADD COLUMN $c VARCHAR(255) NOT NULL DEFAULT ''");
  $this->addSql("ALTER TABLE public.lg_suivi_embarquement ADD COLUMN rapports_fichiers JSON NOT NULL DEFAULT '[]'");
  $this->addSql("ALTER TABLE public.reclamation_message ADD COLUMN pieces_jointes JSON NOT NULL DEFAULT '[]'");
  $this->addSql("CREATE TABLE public.reclamation_mail_v86 (id BIGSERIAL PRIMARY KEY, message_id UUID NOT NULL, destinataire VARCHAR(180) NOT NULL, sujet VARCHAR(255) NOT NULL, contenu TEXT NOT NULL, tentatives INT NOT NULL DEFAULT 0, prochain_essai TIMESTAMPTZ NOT NULL DEFAULT NOW(), envoye_le TIMESTAMPTZ DEFAULT NULL, erreur VARCHAR(255) DEFAULT NULL, UNIQUE(message_id,destinataire))");
  $this->addSql('CREATE INDEX reclamation_mail_v86_pending ON public.reclamation_mail_v86(prochain_essai) WHERE envoye_le IS NULL');
  $this->addSql("CREATE TABLE public.ot_suppression_v86 (id BIGSERIAL PRIMARY KEY, dossier_id UUID NOT NULL, numero_ot VARCHAR(20) NOT NULL, auteur VARCHAR(180) NOT NULL, supprime_le TIMESTAMPTZ NOT NULL DEFAULT NOW(), impacts JSON NOT NULL, nettoyage JSON NOT NULL, nettoye_le TIMESTAMPTZ DEFAULT NULL)");
 }
 public function down(Schema $schema): void {throw new \Doctrine\Migrations\Exception\IrreversibleMigration('Restaurer une sauvegarde : ne pas supprimer les pièces jointes et journaux.');}
}
