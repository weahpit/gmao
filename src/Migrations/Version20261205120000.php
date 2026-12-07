<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261205120000 extends AbstractMigration {
    public function getDescription(): string { return 'V81 : réclamations liées aux dossiers et comptes du portail CITRAC PROCESS.'; }
    public function isTransactional(): bool { return true; }
    public function up(Schema $schema): void {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
        foreach(['logistique.dossier','logistique.client','public.user'] as $t)$this->abortIf($this->connection->fetchOne('SELECT to_regclass(?)::text',[$t])===null,'Table préalable absente : '.$t);
        $this->addSql(<<<'SQL'
CREATE TABLE public.reclamation_compte_client (
 id UUID NOT NULL PRIMARY KEY, client_id UUID NOT NULL REFERENCES logistique.client(id) ON DELETE RESTRICT,
 email VARCHAR(180) NOT NULL UNIQUE, nom VARCHAR(150) NOT NULL, password VARCHAR(255) NOT NULL,
 actif BOOLEAN NOT NULL DEFAULT TRUE, version_acces INTEGER NOT NULL DEFAULT 1,
 cree_le TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, CHECK(version_acces>0), CHECK(email=lower(email))
)
SQL);
        $this->addSql(<<<'SQL'
CREATE INDEX idx_rc_compte_client ON public.reclamation_compte_client(client_id)
SQL);
        $this->addSql(<<<'SQL'
CREATE TABLE public.reclamation_ticket (
 id UUID NOT NULL PRIMARY KEY, numero VARCHAR(32) NOT NULL UNIQUE,
 dossier_id UUID NOT NULL REFERENCES logistique.dossier(id) ON DELETE RESTRICT,
 client_id UUID NOT NULL REFERENCES logistique.client(id) ON DELETE RESTRICT,
 cree_par_compte_id UUID DEFAULT NULL REFERENCES public.reclamation_compte_client(id) ON DELETE RESTRICT,
 assigne_id UUID DEFAULT NULL REFERENCES public."user"(id) ON DELETE SET NULL,
 objet VARCHAR(200) NOT NULL, categorie VARCHAR(20) NOT NULL,
 priorite VARCHAR(20) NOT NULL, statut VARCHAR(20) NOT NULL,
 cree_le TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, modifie_le TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
 resolu_le TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, cloture_le TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
 CHECK(categorie IN ('QUALITE','QUANTITE','DOCUMENTS','TRANSPORT','AUTRE')),
 CHECK(priorite IN ('NORMALE','HAUTE','URGENTE')),
 CHECK(statut IN ('OUVERT','EN_COURS','ATTENTE_CLIENT','RESOLU','CLOTURE'))
)
SQL);
        $this->addSql(<<<'SQL'
CREATE INDEX idx_rc_ticket_client_activite ON public.reclamation_ticket(client_id,modifie_le DESC,id DESC)
SQL);
        $this->addSql(<<<'SQL'
CREATE INDEX idx_rc_ticket_dossier ON public.reclamation_ticket(dossier_id)
SQL);
        $this->addSql(<<<'SQL'
CREATE INDEX idx_rc_ticket_statut ON public.reclamation_ticket(statut)
SQL);
        $this->addSql(<<<'SQL'
CREATE INDEX idx_rc_ticket_compte ON public.reclamation_ticket(cree_par_compte_id)
SQL);
        $this->addSql(<<<'SQL'
CREATE INDEX idx_rc_ticket_assigne ON public.reclamation_ticket(assigne_id)
SQL);
        $this->addSql(<<<'SQL'
CREATE TABLE public.reclamation_message (
 id UUID NOT NULL PRIMARY KEY, ticket_id UUID NOT NULL REFERENCES public.reclamation_ticket(id) ON DELETE RESTRICT,
 contenu TEXT NOT NULL, auteur VARCHAR(150) NOT NULL, interne BOOLEAN NOT NULL,
 nature VARCHAR(20) NOT NULL, cree_le TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
 fichier VARCHAR(255) DEFAULT NULL, nom_fichier VARCHAR(255) DEFAULT NULL,
 CHECK(nature IN ('CREATION','MESSAGE','STATUT','AFFECTATION')),
 CHECK((fichier IS NULL)=(nom_fichier IS NULL))
)
SQL);
        $this->addSql(<<<'SQL'
CREATE INDEX idx_rc_message_ticket_date ON public.reclamation_message(ticket_id,cree_le DESC,id DESC)
SQL);
        $this->addSql(<<<'SQL'
CREATE INDEX idx_rc_message_client_visible ON public.reclamation_message(ticket_id,cree_le DESC,id DESC) WHERE interne=FALSE
SQL);
    }
    public function down(Schema $schema): void { throw new \Doctrine\Migrations\Exception\IrreversibleMigration('Conserver les réclamations et fichiers ; retour arrière par sauvegarde planifiée.'); }
}
