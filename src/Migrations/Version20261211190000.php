<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261211190000 extends AbstractMigration {
 public function getDescription(): string {return 'V112 : structures externes, contacts invités et file privée des mails/WhatsApp de réunion.';}
 public function up(Schema $schema): void {
  $this->abortIf(!$this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform,'PostgreSQL requis.');
  $this->addSql("ALTER TABLE public.participant_reunion ADD structure varchar(150) DEFAULT NULL, ADD externe boolean NOT NULL DEFAULT false");
  $this->addSql("CREATE TABLE public.reunion_contact_v112 (id uuid PRIMARY KEY, reunion_id uuid NOT NULL REFERENCES public.reunion(id) ON DELETE CASCADE, nom varchar(180) NOT NULL, structure varchar(150) NOT NULL, email varchar(180), telephone varchar(20) NOT NULL, consentement boolean NOT NULL DEFAULT false, cree_le timestamp NOT NULL DEFAULT timezone('UTC',now()))");
  $this->addSql("CREATE INDEX reunion_contact_v112_reunion ON public.reunion_contact_v112(reunion_id)");
  $this->addSql("CREATE TABLE public.reunion_message_v112 (id uuid PRIMARY KEY, reunion_id uuid NOT NULL REFERENCES public.reunion(id) ON DELETE CASCADE, demande_id char(32) NOT NULL, canal varchar(10) NOT NULL CHECK(canal IN ('EMAIL','WHATSAPP')), destinataire varchar(180) NOT NULL, nom varchar(180) NOT NULL, contenu jsonb NOT NULL, statut varchar(20) NOT NULL DEFAULT 'EN_ATTENTE' CHECK(statut IN ('EN_ATTENTE','EN_COURS','ACCEPTE','ECHEC','INDETERMINE')), cree_par varchar(180) NOT NULL, cree_le timestamp NOT NULL DEFAULT timezone('UTC',now()), traite_le timestamp, reference_transport varchar(180), UNIQUE(demande_id,canal,destinataire))");
  $this->addSql("CREATE INDEX reunion_message_v112_file ON public.reunion_message_v112(statut,cree_le)");
 }
 public function down(Schema $schema): void {$this->addSql('DROP TABLE public.reunion_message_v112');$this->addSql('DROP TABLE public.reunion_contact_v112');$this->addSql('ALTER TABLE public.participant_reunion DROP structure, DROP externe');}
}
