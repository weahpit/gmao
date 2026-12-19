<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Référentiels machines, documents techniques, organes PDR et procédures CITRAC.
 *
 * Migration volontairement défensive : chaque objet est créé ou complété avec
 * IF NOT EXISTS afin de pouvoir être rejouée sur une base partiellement migrée.
 */
final class Version20261219220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Référentiels machines, documents techniques, organes PDR et procédures CITRAC (idempotent).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE SCHEMA IF NOT EXISTS maintenance');

        // ------------------------------------------------------------------
        // Référentiels machines
        // ------------------------------------------------------------------
        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS maintenance.categorie_machine (
                id UUID NOT NULL,
                code VARCHAR(30) NOT NULL,
                libelle VARCHAR(120) NOT NULL,
                actif BOOLEAN NOT NULL DEFAULT TRUE,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_categorie_machine_code ON maintenance.categorie_machine (code)');

        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS maintenance.nature_machine (
                id UUID NOT NULL,
                code VARCHAR(30) NOT NULL,
                libelle VARCHAR(120) NOT NULL,
                actif BOOLEAN NOT NULL DEFAULT TRUE,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_nature_machine_code ON maintenance.nature_machine (code)');

        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS maintenance.constructeur_machine (
                id UUID NOT NULL,
                nom VARCHAR(120) NOT NULL,
                actif BOOLEAN NOT NULL DEFAULT TRUE,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_constructeur_machine_nom ON maintenance.constructeur_machine (nom)');

        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS maintenance.type_document_technique (
                id UUID NOT NULL,
                code VARCHAR(30) NOT NULL,
                libelle VARCHAR(120) NOT NULL,
                ordre INTEGER NOT NULL DEFAULT 0,
                actif BOOLEAN NOT NULL DEFAULT TRUE,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_type_document_code ON maintenance.type_document_technique (code)');

        // Colonnes attendues par l'entité Equipement (cause du SQLSTATE[42703]).
        $this->addSql('ALTER TABLE public.equipement ADD COLUMN IF NOT EXISTS categorie_machine_id UUID DEFAULT NULL');
        $this->addSql('ALTER TABLE public.equipement ADD COLUMN IF NOT EXISTS nature_machine_id UUID DEFAULT NULL');
        $this->addSql('ALTER TABLE public.equipement ADD COLUMN IF NOT EXISTS constructeur_machine_id UUID DEFAULT NULL');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_equipement_categorie_machine ON public.equipement (categorie_machine_id)');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_equipement_nature_machine ON public.equipement (nature_machine_id)');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_equipement_constructeur_machine ON public.equipement (constructeur_machine_id)');

        $this->addSql(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_equipement_categorie_machine') THEN
                    ALTER TABLE public.equipement ADD CONSTRAINT fk_equipement_categorie_machine
                        FOREIGN KEY (categorie_machine_id) REFERENCES maintenance.categorie_machine (id) ON DELETE SET NULL NOT DEFERRABLE;
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_equipement_nature_machine') THEN
                    ALTER TABLE public.equipement ADD CONSTRAINT fk_equipement_nature_machine
                        FOREIGN KEY (nature_machine_id) REFERENCES maintenance.nature_machine (id) ON DELETE SET NULL NOT DEFERRABLE;
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_equipement_constructeur_machine') THEN
                    ALTER TABLE public.equipement ADD CONSTRAINT fk_equipement_constructeur_machine
                        FOREIGN KEY (constructeur_machine_id) REFERENCES maintenance.constructeur_machine (id) ON DELETE SET NULL NOT DEFERRABLE;
                END IF;
            END $$;
        SQL);

        // ------------------------------------------------------------------
        // Organes machines et documents techniques
        // ------------------------------------------------------------------
        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS maintenance.machine_organe (
                id UUID NOT NULL,
                machine_id UUID NOT NULL,
                parent_id UUID DEFAULT NULL,
                code VARCHAR(40) NOT NULL,
                nom VARCHAR(150) NOT NULL,
                description TEXT DEFAULT NULL,
                reference_constructeur VARCHAR(120) DEFAULT NULL,
                criticite VARCHAR(20) NOT NULL DEFAULT 'NORMALE',
                quantite INTEGER NOT NULL DEFAULT 1,
                actif BOOLEAN NOT NULL DEFAULT TRUE,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
                PRIMARY KEY(id)
            )
        SQL);

        // Complète une table éventuellement créée par une version antérieure.
        $this->addSql('ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS parent_id UUID DEFAULT NULL');
        $this->addSql('ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS code VARCHAR(40)');
        $this->addSql('ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS nom VARCHAR(150)');
        $this->addSql('ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS description TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS reference_constructeur VARCHAR(120) DEFAULT NULL');
        $this->addSql('ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS criticite VARCHAR(20) NOT NULL DEFAULT \'NORMALE\'');
        $this->addSql('ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS quantite INTEGER NOT NULL DEFAULT 1');
        $this->addSql('ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS actif BOOLEAN NOT NULL DEFAULT TRUE');
        $this->addSql('ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW()');
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_organe_machine_code ON maintenance.machine_organe (machine_id, code)');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_organe_machine ON maintenance.machine_organe (machine_id)');

        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS maintenance.machine_organe_piece (
                id UUID NOT NULL,
                organe_id UUID NOT NULL,
                article_id UUID NOT NULL,
                quantite INTEGER NOT NULL DEFAULT 1,
                repere VARCHAR(120) DEFAULT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_organe_article ON maintenance.machine_organe_piece (organe_id, article_id)');

        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS maintenance.machine_document (
                id UUID NOT NULL,
                machine_id UUID NOT NULL,
                nom VARCHAR(180) NOT NULL,
                type VARCHAR(30) NOT NULL DEFAULT 'AUTRE',
                fichier VARCHAR(255) NOT NULL,
                mime VARCHAR(180) DEFAULT NULL,
                taille INTEGER NOT NULL DEFAULT 0,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
                created_by VARCHAR(180) DEFAULT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS nom VARCHAR(180)');
        $this->addSql('ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS type VARCHAR(30) NOT NULL DEFAULT \'AUTRE\'');
        $this->addSql('ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS fichier VARCHAR(255)');
        $this->addSql('ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS mime VARCHAR(180) DEFAULT NULL');
        $this->addSql('ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS taille INTEGER NOT NULL DEFAULT 0');
        $this->addSql('ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW()');
        $this->addSql('ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS created_by VARCHAR(180) DEFAULT NULL');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_machine_document_machine ON maintenance.machine_document (machine_id)');

        // Typologies de maintenance (utilisées par la fiche machine).
        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS maintenance.typologie_maintenance (
                id UUID NOT NULL,
                code VARCHAR(30) NOT NULL,
                libelle VARCHAR(120) NOT NULL,
                description TEXT DEFAULT NULL,
                couleur VARCHAR(20) NOT NULL DEFAULT '#2f6b4f',
                actif BOOLEAN NOT NULL DEFAULT TRUE,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_typologie_code ON maintenance.typologie_maintenance (code)');

        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS maintenance.machine_typologie (
                id UUID NOT NULL,
                machine_id UUID NOT NULL,
                typologie_id UUID NOT NULL,
                periodicite_jours INTEGER DEFAULT NULL,
                duree_heures DOUBLE PRECISION DEFAULT NULL,
                commentaire TEXT DEFAULT NULL,
                active BOOLEAN NOT NULL DEFAULT TRUE,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_machine_typologie ON maintenance.machine_typologie (machine_id, typologie_id)');
        $this->addSql(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_machine_typologie_machine') THEN
                    ALTER TABLE maintenance.machine_typologie ADD CONSTRAINT fk_machine_typologie_machine
                        FOREIGN KEY (machine_id) REFERENCES public.equipement (id) ON DELETE CASCADE NOT DEFERRABLE;
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_machine_typologie_typologie') THEN
                    ALTER TABLE maintenance.machine_typologie ADD CONSTRAINT fk_machine_typologie_typologie
                        FOREIGN KEY (typologie_id) REFERENCES maintenance.typologie_maintenance (id) ON DELETE RESTRICT NOT DEFERRABLE;
                END IF;
            END $$;
        SQL);

        $this->addSql('ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS type_document_id UUID DEFAULT NULL');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_machine_document_type ON maintenance.machine_document (type_document_id)');
        $this->addSql(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_machine_document_type') THEN
                    ALTER TABLE maintenance.machine_document ADD CONSTRAINT fk_machine_document_type
                        FOREIGN KEY (type_document_id) REFERENCES maintenance.type_document_technique (id) ON DELETE SET NULL NOT DEFERRABLE;
                END IF;
            END $$;
        SQL);

        $this->addSql('ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS article_id UUID DEFAULT NULL');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_organe_article ON maintenance.machine_organe (article_id)');
        $this->addSql(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_organe_article') THEN
                    ALTER TABLE maintenance.machine_organe ADD CONSTRAINT fk_organe_article
                        FOREIGN KEY (article_id) REFERENCES public.equipement (id) ON DELETE SET NULL NOT DEFERRABLE;
                END IF;
            END $$;
        SQL);

        // ------------------------------------------------------------------
        // Procédures CITRAC (cause du SQLSTATE[42P01])
        // ------------------------------------------------------------------
        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS public.procedure_rubrique (
                id UUID NOT NULL,
                code VARCHAR(40) NOT NULL,
                nom VARCHAR(150) NOT NULL,
                description TEXT DEFAULT NULL,
                ordre INTEGER NOT NULL DEFAULT 0,
                actif BOOLEAN NOT NULL DEFAULT TRUE,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_procedure_rubrique_code ON public.procedure_rubrique (code)');
        $this->addSql('ALTER TABLE public.procedure_rubrique ADD COLUMN IF NOT EXISTS description TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE public.procedure_rubrique ADD COLUMN IF NOT EXISTS ordre INTEGER NOT NULL DEFAULT 0');
        $this->addSql('ALTER TABLE public.procedure_rubrique ADD COLUMN IF NOT EXISTS actif BOOLEAN NOT NULL DEFAULT TRUE');

        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS public.procedure_citrac (
                id UUID NOT NULL,
                reference VARCHAR(40) NOT NULL,
                titre VARCHAR(255) NOT NULL,
                rubrique_id UUID NOT NULL,
                description TEXT DEFAULT NULL,
                fichier VARCHAR(255) NOT NULL,
                mime VARCHAR(150) DEFAULT NULL,
                taille INTEGER NOT NULL DEFAULT 0,
                portee VARCHAR(10) NOT NULL DEFAULT 'PUBLIC',
                actif BOOLEAN NOT NULL DEFAULT TRUE,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
                created_by VARCHAR(180) DEFAULT NULL,
                roles JSON NOT NULL DEFAULT '[]',
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('ALTER TABLE public.procedure_citrac ADD COLUMN IF NOT EXISTS portee VARCHAR(10) NOT NULL DEFAULT \'PUBLIC\'');
        $this->addSql('ALTER TABLE public.procedure_citrac ADD COLUMN IF NOT EXISTS created_by VARCHAR(180) DEFAULT NULL');
        $this->addSql('ALTER TABLE public.procedure_citrac ADD COLUMN IF NOT EXISTS roles JSON NOT NULL DEFAULT \'[]\'');
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_procedure_reference ON public.procedure_citrac (reference)');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_procedure_rubrique ON public.procedure_citrac (rubrique_id)');
        $this->addSql(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_procedure_rubrique') THEN
                    ALTER TABLE public.procedure_citrac ADD CONSTRAINT fk_procedure_rubrique
                        FOREIGN KEY (rubrique_id) REFERENCES public.procedure_rubrique (id) ON DELETE RESTRICT NOT DEFERRABLE;
                END IF;
            END $$;
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS public.procedure_groupe (
                procedure_id UUID NOT NULL,
                groupe_id UUID NOT NULL,
                PRIMARY KEY(procedure_id, groupe_id)
            )
        SQL);
        $this->addSql(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_procedure_groupe_procedure') THEN
                    ALTER TABLE public.procedure_groupe ADD CONSTRAINT fk_procedure_groupe_procedure
                        FOREIGN KEY (procedure_id) REFERENCES public.procedure_citrac (id) ON DELETE CASCADE NOT DEFERRABLE;
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_procedure_groupe_groupe')
                   AND to_regclass('public.groupe') IS NOT NULL THEN
                    ALTER TABLE public.procedure_groupe ADD CONSTRAINT fk_procedure_groupe_groupe
                        FOREIGN KEY (groupe_id) REFERENCES public.groupe (id) ON DELETE CASCADE NOT DEFERRABLE;
                END IF;
            END $$;
        SQL);

        // ------------------------------------------------------------------
        // Reprise des données existantes : uniquement si les tables sources
        // existent réellement, pour ne jamais faire échouer la migration.
        // ------------------------------------------------------------------
        $this->addSql(<<<'SQL'
            DO $$
            BEGIN
                IF to_regclass('public.equipement_type') IS NOT NULL
                   AND EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = 'public' AND table_name = 'equipement_type' AND column_name = 'nom_equipement') THEN
                    INSERT INTO maintenance.categorie_machine (id, code, libelle, actif)
                    SELECT gen_random_uuid(),
                           UPPER(LEFT(REGEXP_REPLACE(COALESCE(et.nom_equipement, 'CAT'), '[^A-Za-z0-9]+', '_', 'g'), 30)),
                           et.nom_equipement, TRUE
                    FROM public.equipement_type et
                    WHERE et.nom_equipement IS NOT NULL AND TRIM(et.nom_equipement) <> ''
                      AND NOT EXISTS (SELECT 1 FROM maintenance.categorie_machine c WHERE LOWER(c.libelle) = LOWER(et.nom_equipement))
                    ON CONFLICT (code) DO NOTHING;
                END IF;
            END $$;
        SQL);

        $this->addSql(<<<'SQL'
            DO $$
            BEGIN
                IF to_regclass('public.nature_equipement') IS NOT NULL
                   AND EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = 'public' AND table_name = 'nature_equipement' AND column_name = 'libelle') THEN
                    INSERT INTO maintenance.nature_machine (id, code, libelle, actif)
                    SELECT gen_random_uuid(),
                           UPPER(LEFT(REGEXP_REPLACE(COALESCE(n.libelle, 'NAT'), '[^A-Za-z0-9]+', '_', 'g'), 30)),
                           n.libelle, TRUE
                    FROM public.nature_equipement n
                    WHERE n.libelle IS NOT NULL AND TRIM(n.libelle) <> ''
                      AND NOT EXISTS (SELECT 1 FROM maintenance.nature_machine m WHERE LOWER(m.libelle) = LOWER(n.libelle))
                    ON CONFLICT (code) DO NOTHING;
                END IF;
            END $$;
        SQL);

        $this->addSql(<<<'SQL'
            DO $$
            BEGIN
                IF to_regclass('public.equipement') IS NOT NULL
                   AND EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = 'public' AND table_name = 'equipement' AND column_name = 'constructeur') THEN
                    INSERT INTO maintenance.constructeur_machine (id, nom, actif)
                    SELECT gen_random_uuid(), v.nom, TRUE
                    FROM (
                        SELECT DISTINCT UPPER(TRIM(constructeur)) AS nom
                        FROM public.equipement
                        WHERE constructeur IS NOT NULL AND TRIM(constructeur) <> ''
                    ) v
                    WHERE NOT EXISTS (SELECT 1 FROM maintenance.constructeur_machine c WHERE LOWER(c.nom) = LOWER(v.nom))
                    ON CONFLICT (nom) DO NOTHING;
                END IF;
            END $$;
        SQL);

        $this->addSql(<<<'SQL'
            INSERT INTO maintenance.type_document_technique (id, code, libelle, ordre, actif)
            SELECT gen_random_uuid(), v.code, v.libelle, v.ordre, TRUE
            FROM (VALUES
                ('NOTICE', 'Notice constructeur', 1),
                ('PLAN', 'Plan / schéma', 2),
                ('PROCEDURE', 'Procédure de maintenance', 3),
                ('CERTIFICAT', 'Certificat / conformité', 4),
                ('GARANTIE', 'Garantie', 5),
                ('AUTRE', 'Autre document', 9)
            ) AS v(code, libelle, ordre)
            WHERE NOT EXISTS (SELECT 1 FROM maintenance.type_document_technique t WHERE t.code = v.code)
        SQL);

        $this->addSql(<<<'SQL'
            INSERT INTO public.procedure_rubrique (id, code, nom, description, ordre, actif)
            SELECT gen_random_uuid(), v.code, v.nom, v.description, v.ordre, TRUE
            FROM (VALUES
                ('QUALITE', 'Qualité', 'Procédures du système qualité et de l’amélioration continue.', 1),
                ('PRODUCTION', 'Production', 'Procédures de conduite des activités de production.', 2),
                ('LOGISTIQUE', 'Logistique', 'Procédures d’embarquement, de magasinage et de traçabilité.', 3),
                ('SECURITE', 'Sécurité', 'Procédures de sécurité, d’environnement et de prévention.', 4),
                ('ADMINISTRATION', 'Administration', 'Procédures de gouvernance et de support.', 5)
            ) AS v(code, nom, description, ordre)
            WHERE NOT EXISTS (SELECT 1 FROM public.procedure_rubrique r WHERE r.code = v.code)
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS public.procedure_groupe');
        $this->addSql('DROP TABLE IF EXISTS public.procedure_citrac');
        $this->addSql('DROP TABLE IF EXISTS public.procedure_rubrique');
        $this->addSql('ALTER TABLE maintenance.machine_organe DROP COLUMN IF EXISTS article_id');
        $this->addSql('ALTER TABLE maintenance.machine_document DROP COLUMN IF EXISTS type_document_id');
        $this->addSql('ALTER TABLE public.equipement DROP COLUMN IF EXISTS constructeur_machine_id');
        $this->addSql('ALTER TABLE public.equipement DROP COLUMN IF EXISTS nature_machine_id');
        $this->addSql('ALTER TABLE public.equipement DROP COLUMN IF EXISTS categorie_machine_id');
        $this->addSql('DROP TABLE IF EXISTS maintenance.machine_organe_piece');
        $this->addSql('DROP TABLE IF EXISTS maintenance.machine_document');
        $this->addSql('DROP TABLE IF EXISTS maintenance.machine_organe');
        $this->addSql('DROP TABLE IF EXISTS maintenance.type_document_technique');
        $this->addSql('DROP TABLE IF EXISTS maintenance.constructeur_machine');
        $this->addSql('DROP TABLE IF EXISTS maintenance.nature_machine');
        $this->addSql('DROP TABLE IF EXISTS maintenance.categorie_machine');
    }
}
