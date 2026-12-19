-- Réparation idempotente du schéma Maintenance + Procédures CITRAC
-- À exécuter avec psql si doctrine:migrations:migrate échoue encore.
-- psql -U <utilisateur> -d <base> -f docs/REPARATION_SCHEMA_V132.sql

BEGIN;
CREATE SCHEMA IF NOT EXISTS maintenance;

CREATE TABLE IF NOT EXISTS maintenance.categorie_machine (
    id UUID NOT NULL, code VARCHAR(120) NOT NULL, libelle VARCHAR(120) NOT NULL,
    actif BOOLEAN NOT NULL DEFAULT TRUE, PRIMARY KEY(id)
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_categorie_machine_code ON maintenance.categorie_machine (code);

CREATE TABLE IF NOT EXISTS maintenance.nature_machine (
    id UUID NOT NULL, code VARCHAR(120) NOT NULL, libelle VARCHAR(120) NOT NULL,
    actif BOOLEAN NOT NULL DEFAULT TRUE, PRIMARY KEY(id)
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_nature_machine_code ON maintenance.nature_machine (code);

CREATE TABLE IF NOT EXISTS maintenance.constructeur_machine (
    id UUID NOT NULL, nom VARCHAR(120) NOT NULL, actif BOOLEAN NOT NULL DEFAULT TRUE, PRIMARY KEY(id)
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_constructeur_machine_nom ON maintenance.constructeur_machine (nom);

CREATE TABLE IF NOT EXISTS maintenance.type_document_technique (
    id UUID NOT NULL, code VARCHAR(120) NOT NULL, libelle VARCHAR(120) NOT NULL,
    ordre INTEGER NOT NULL DEFAULT 0, actif BOOLEAN NOT NULL DEFAULT TRUE, PRIMARY KEY(id)
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_type_document_code ON maintenance.type_document_technique (code);

ALTER TABLE public.equipement ADD COLUMN IF NOT EXISTS categorie_machine_id UUID DEFAULT NULL;
ALTER TABLE public.equipement ADD COLUMN IF NOT EXISTS nature_machine_id UUID DEFAULT NULL;
ALTER TABLE public.equipement ADD COLUMN IF NOT EXISTS constructeur_machine_id UUID DEFAULT NULL;
CREATE INDEX IF NOT EXISTS idx_equipement_categorie_machine ON public.equipement (categorie_machine_id);
CREATE INDEX IF NOT EXISTS idx_equipement_nature_machine ON public.equipement (nature_machine_id);
CREATE INDEX IF NOT EXISTS idx_equipement_constructeur_machine ON public.equipement (constructeur_machine_id);

CREATE TABLE IF NOT EXISTS maintenance.machine_organe (
    id UUID NOT NULL, machine_id UUID NOT NULL, parent_id UUID DEFAULT NULL,
    code VARCHAR(40) NOT NULL, nom VARCHAR(150) NOT NULL, description TEXT DEFAULT NULL,
    reference_constructeur VARCHAR(120) DEFAULT NULL, criticite VARCHAR(20) NOT NULL DEFAULT 'NORMALE',
    quantite INTEGER NOT NULL DEFAULT 1, actif BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id)
);
ALTER TABLE maintenance.machine_organe ADD COLUMN IF NOT EXISTS article_id UUID DEFAULT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS uniq_organe_machine_code ON maintenance.machine_organe (machine_id, code);
CREATE INDEX IF NOT EXISTS idx_organe_parent ON maintenance.machine_organe (parent_id);
CREATE INDEX IF NOT EXISTS idx_organe_article ON maintenance.machine_organe (article_id);

CREATE TABLE IF NOT EXISTS maintenance.machine_organe_piece (
    id UUID NOT NULL, organe_id UUID NOT NULL, article_id UUID NOT NULL,
    quantite INTEGER NOT NULL DEFAULT 1, repere VARCHAR(120) DEFAULT NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id)
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_organe_article ON maintenance.machine_organe_piece (organe_id, article_id);

CREATE TABLE IF NOT EXISTS maintenance.machine_document (
    id UUID NOT NULL, machine_id UUID NOT NULL, nom VARCHAR(180) NOT NULL,
    type VARCHAR(30) NOT NULL DEFAULT 'AUTRE', fichier VARCHAR(255) NOT NULL,
    mime VARCHAR(180) DEFAULT NULL, taille INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, created_by VARCHAR(180) DEFAULT NULL,
    PRIMARY KEY(id)
);
ALTER TABLE maintenance.machine_document ADD COLUMN IF NOT EXISTS type_document_id UUID DEFAULT NULL;
CREATE INDEX IF NOT EXISTS idx_machine_document_machine ON maintenance.machine_document (machine_id);
CREATE INDEX IF NOT EXISTS idx_machine_document_type ON maintenance.machine_document (type_document_id);

CREATE TABLE IF NOT EXISTS public.procedure_rubrique (
    id UUID NOT NULL, code VARCHAR(40) NOT NULL, nom VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL, ordre INTEGER NOT NULL DEFAULT 0,
    actif BOOLEAN NOT NULL DEFAULT TRUE, PRIMARY KEY(id)
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_procedure_rubrique_code ON public.procedure_rubrique (code);

CREATE TABLE IF NOT EXISTS public.procedure_citrac (
    id UUID NOT NULL, reference VARCHAR(40) NOT NULL, titre VARCHAR(255) NOT NULL,
    rubrique_id UUID NOT NULL, description TEXT DEFAULT NULL, fichier VARCHAR(255) NOT NULL,
    mime VARCHAR(150) DEFAULT NULL, taille INTEGER NOT NULL DEFAULT 0,
    portee VARCHAR(10) NOT NULL DEFAULT 'PUBLIC', actif BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, created_by VARCHAR(180) DEFAULT NULL,
    roles JSON NOT NULL DEFAULT '[]', PRIMARY KEY(id)
);
CREATE UNIQUE INDEX IF NOT EXISTS uniq_procedure_reference ON public.procedure_citrac (reference);
CREATE INDEX IF NOT EXISTS idx_procedure_rubrique ON public.procedure_citrac (rubrique_id);

CREATE TABLE IF NOT EXISTS public.procedure_groupe (
    procedure_id UUID NOT NULL, groupe_id UUID NOT NULL, PRIMARY KEY(procedure_id, groupe_id)
);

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

-- Contrôles après exécution :
-- SELECT column_name FROM information_schema.columns WHERE table_schema='public' AND table_name='equipement' AND column_name LIKE '%machine_id';
-- SELECT to_regclass('public.procedure_citrac');
