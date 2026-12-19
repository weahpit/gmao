-- =====================================================================
-- CITRAC GMAO - Réparation de schéma V134 (19/12/2026)
-- Corrige :
--   * public.equipement.categorie_machine_id absent (SQLSTATE[42703])
--   * public.procedure_citrac absente (SQLSTATE[42P01])
-- Idempotent : peut être exécuté plusieurs fois sans erreur.
-- Exécution : psql -U <user> -d <base> -f REPARATION_SCHEMA_V134.sql
-- =====================================================================

BEGIN;

CREATE SCHEMA IF NOT EXISTS maintenance;

-- ---------------------------------------------------------------------
-- 1. Référentiels machines
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS maintenance.categorie_machine (
    id UUID NOT NULL PRIMARY KEY,
    code VARCHAR(30) NOT NULL,
    libelle VARCHAR(120) NOT NULL,
    actif BOOLEAN NOT NULL DEFAULT TRUE
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_categorie_machine_code ON maintenance.categorie_machine (code);

CREATE TABLE IF NOT EXISTS maintenance.nature_machine (
    id UUID NOT NULL PRIMARY KEY,
    code VARCHAR(30) NOT NULL,
    libelle VARCHAR(120) NOT NULL,
    actif BOOLEAN NOT NULL DEFAULT TRUE
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_nature_machine_code ON maintenance.nature_machine (code);

CREATE TABLE IF NOT EXISTS maintenance.constructeur_machine (
    id UUID NOT NULL PRIMARY KEY,
    nom VARCHAR(120) NOT NULL,
    actif BOOLEAN NOT NULL DEFAULT TRUE
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_constructeur_machine_nom ON maintenance.constructeur_machine (nom);

CREATE TABLE IF NOT EXISTS maintenance.type_document_technique (
    id UUID NOT NULL PRIMARY KEY,
    code VARCHAR(30) NOT NULL,
    libelle VARCHAR(120) NOT NULL,
    ordre INTEGER NOT NULL DEFAULT 0,
    actif BOOLEAN NOT NULL DEFAULT TRUE
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_type_document_code ON maintenance.type_document_technique (code);

-- ---------------------------------------------------------------------
-- 2. Colonnes attendues par l'entité Equipement
-- ---------------------------------------------------------------------
ALTER TABLE public.equipement ADD COLUMN IF NOT EXISTS categorie_machine_id UUID DEFAULT NULL;
ALTER TABLE public.equipement ADD COLUMN IF NOT EXISTS nature_machine_id UUID DEFAULT NULL;
ALTER TABLE public.equipement ADD COLUMN IF NOT EXISTS constructeur_machine_id UUID DEFAULT NULL;

CREATE INDEX IF NOT EXISTS idx_equipement_categorie_machine ON public.equipement (categorie_machine_id);
CREATE INDEX IF NOT EXISTS idx_equipement_nature_machine ON public.equipement (nature_machine_id);
CREATE INDEX IF NOT EXISTS idx_equipement_constructeur_machine ON public.equipement (constructeur_machine_id);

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

-- ---------------------------------------------------------------------
-- 3. Organes et documents techniques
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS maintenance.machine_organe (
    id UUID NOT NULL PRIMARY KEY,
    machine_id UUID NOT NULL,
    parent_id UUID DEFAULT NULL,
    code VARCHAR(40) NOT NULL,
    nom VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL,
    reference_constructeur VARCHAR(120) DEFAULT NULL,
    criticite VARCHAR(20) NOT NULL DEFAULT 'NORMALE',
    quantite INTEGER NOT NULL DEFAULT 1,
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW()
);
ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS parent_id UUID DEFAULT NULL;
ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS code VARCHAR(40);
ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS nom VARCHAR(150);
ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS description TEXT DEFAULT NULL;
ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS reference_constructeur VARCHAR(120) DEFAULT NULL;
ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS criticite VARCHAR(20) NOT NULL DEFAULT 'NORMALE';
ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS quantite INTEGER NOT NULL DEFAULT 1;
ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS actif BOOLEAN NOT NULL DEFAULT TRUE;
ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW();
CREATE UNIQUE INDEX IF NOT EXISTS uniq_organe_machine_code ON maintenance.machine_organe (machine_id, code);
CREATE INDEX IF NOT EXISTS idx_organe_machine ON maintenance.machine_organe (machine_id);

CREATE TABLE IF NOT EXISTS maintenance.machine_organe_piece (
    id UUID NOT NULL PRIMARY KEY,
    organe_id UUID NOT NULL,
    article_id UUID NOT NULL,
    quantite INTEGER NOT NULL DEFAULT 1,
    repere VARCHAR(120) DEFAULT NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW()
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_organe_article ON maintenance.machine_organe_piece (organe_id, article_id);

CREATE TABLE IF NOT EXISTS maintenance.machine_document (
    id UUID NOT NULL PRIMARY KEY,
    machine_id UUID NOT NULL,
    nom VARCHAR(180) NOT NULL,
    type VARCHAR(30) NOT NULL DEFAULT 'AUTRE',
    fichier VARCHAR(255) NOT NULL,
    mime VARCHAR(180) DEFAULT NULL,
    taille INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW(),
    created_by VARCHAR(180) DEFAULT NULL
);
ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS nom VARCHAR(180);
ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS type VARCHAR(30) NOT NULL DEFAULT 'AUTRE';
ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS fichier VARCHAR(255);
ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS mime VARCHAR(180) DEFAULT NULL;
ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS taille INTEGER NOT NULL DEFAULT 0;
ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW();
ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS created_by VARCHAR(180) DEFAULT NULL;
-- Typologies de maintenance
CREATE TABLE IF NOT EXISTS maintenance.typologie_maintenance (
    id UUID NOT NULL PRIMARY KEY,
    code VARCHAR(30) NOT NULL,
    libelle VARCHAR(120) NOT NULL,
    description TEXT DEFAULT NULL,
    couleur VARCHAR(20) NOT NULL DEFAULT '#2f6b4f',
    actif BOOLEAN NOT NULL DEFAULT TRUE
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_typologie_code ON maintenance.typologie_maintenance (code);

CREATE TABLE IF NOT EXISTS maintenance.machine_typologie (
    id UUID NOT NULL PRIMARY KEY,
    machine_id UUID NOT NULL,
    typologie_id UUID NOT NULL,
    periodicite_jours INTEGER DEFAULT NULL,
    duree_heures DOUBLE PRECISION DEFAULT NULL,
    commentaire TEXT DEFAULT NULL,
    active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT NOW()
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_machine_typologie ON maintenance.machine_typologie (machine_id, typologie_id);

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

ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS type_document_id UUID DEFAULT NULL;
CREATE INDEX IF NOT EXISTS idx_machine_document_machine ON maintenance.machine_document (machine_id);
CREATE INDEX IF NOT EXISTS idx_machine_document_type ON maintenance.machine_document (type_document_id);

DO $$ BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_machine_document_type') THEN
        ALTER TABLE maintenance.machine_document ADD CONSTRAINT fk_machine_document_type
            FOREIGN KEY (type_document_id) REFERENCES maintenance.type_document_technique (id) ON DELETE SET NULL NOT DEFERRABLE;
    END IF;
END $$;

ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS article_id UUID DEFAULT NULL;
CREATE INDEX IF NOT EXISTS idx_organe_article ON maintenance.machine_organe (article_id);

DO $$ BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_organe_article') THEN
        ALTER TABLE maintenance.machine_organe ADD CONSTRAINT fk_organe_article
            FOREIGN KEY (article_id) REFERENCES public.equipement (id) ON DELETE SET NULL NOT DEFERRABLE;
    END IF;
END $$;

-- ---------------------------------------------------------------------
-- 4. Procédures CITRAC
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.procedure_rubrique (
    id UUID NOT NULL PRIMARY KEY,
    code VARCHAR(40) NOT NULL,
    nom VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL,
    ordre INTEGER NOT NULL DEFAULT 0,
    actif BOOLEAN NOT NULL DEFAULT TRUE
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_procedure_rubrique_code ON public.procedure_rubrique (code);
ALTER TABLE public.procedure_rubrique ADD COLUMN IF NOT EXISTS description TEXT DEFAULT NULL;
ALTER TABLE public.procedure_rubrique ADD COLUMN IF NOT EXISTS ordre INTEGER NOT NULL DEFAULT 0;
ALTER TABLE public.procedure_rubrique ADD COLUMN IF NOT EXISTS actif BOOLEAN NOT NULL DEFAULT TRUE;

CREATE TABLE IF NOT EXISTS public.procedure_citrac (
    id UUID NOT NULL PRIMARY KEY,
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
    roles JSON NOT NULL DEFAULT '[]'
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_procedure_reference ON public.procedure_citrac (reference);
ALTER TABLE public.procedure_citrac ADD COLUMN IF NOT EXISTS portee VARCHAR(10) NOT NULL DEFAULT 'PUBLIC';
ALTER TABLE public.procedure_citrac ADD COLUMN IF NOT EXISTS created_by VARCHAR(180) DEFAULT NULL;
ALTER TABLE public.procedure_citrac ADD COLUMN IF NOT EXISTS roles JSON NOT NULL DEFAULT '[]';
CREATE INDEX IF NOT EXISTS idx_procedure_rubrique ON public.procedure_citrac (rubrique_id);

DO $$ BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_procedure_rubrique') THEN
        ALTER TABLE public.procedure_citrac ADD CONSTRAINT fk_procedure_rubrique
            FOREIGN KEY (rubrique_id) REFERENCES public.procedure_rubrique (id) ON DELETE RESTRICT NOT DEFERRABLE;
    END IF;
END $$;

CREATE TABLE IF NOT EXISTS public.procedure_groupe (
    procedure_id UUID NOT NULL,
    groupe_id UUID NOT NULL,
    PRIMARY KEY (procedure_id, groupe_id)
);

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

-- ---------------------------------------------------------------------
-- 5. Données de base (sans écraser l'existant)
-- ---------------------------------------------------------------------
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
WHERE NOT EXISTS (SELECT 1 FROM maintenance.type_document_technique t WHERE t.code = v.code);

INSERT INTO public.procedure_rubrique (id, code, nom, description, ordre, actif)
SELECT gen_random_uuid(), v.code, v.nom, v.description, v.ordre, TRUE
FROM (VALUES
    ('QUALITE', 'Qualité', 'Procédures du système qualité et de l’amélioration continue.', 1),
    ('PRODUCTION', 'Production', 'Procédures de conduite des activités de production.', 2),
    ('LOGISTIQUE', 'Logistique', 'Procédures d’embarquement, de magasinage et de traçabilité.', 3),
    ('SECURITE', 'Sécurité', 'Procédures de sécurité, d’environnement et de prévention.', 4),
    ('ADMINISTRATION', 'Administration', 'Procédures de gouvernance et de support.', 5)
) AS v(code, nom, description, ordre)
WHERE NOT EXISTS (SELECT 1 FROM public.procedure_rubrique r WHERE r.code = v.code);

COMMIT;

-- Contrôles attendus après exécution :
-- SELECT column_name FROM information_schema.columns
--  WHERE table_schema='public' AND table_name='equipement'
--    AND column_name IN ('categorie_machine_id','nature_machine_id','constructeur_machine_id');
-- SELECT to_regclass('public.procedure_citrac'), to_regclass('public.procedure_rubrique'), to_regclass('public.procedure_groupe');
