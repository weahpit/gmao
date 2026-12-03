<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Transaction et suivi des versions entièrement gérés par Doctrine. */
final class Version20261203180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'V74 répétable : campagnes partagées, périodes et rattachements.';
    }

    public function isTransactional(): bool
    {
        return true;
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            !($this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform),
            'PostgreSQL requis. Cette migration ne peut pas être appliquée sur MySQL/MariaDB.'
        );
        $this->addSql(<<<'CITRAC_SQL'
SET LOCAL lock_timeout = '15s'
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SET LOCAL statement_timeout = '10min'
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SET LOCAL search_path = pg_catalog, public
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_advisory_xact_lock(741205)
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
DO $preconditions$
DECLARE v_nom text;
BEGIN
    FOREACH v_nom IN ARRAY ARRAY['public.reunion','public.stock_dechargement_cacao',
                                 'production.lot','logistique.dossier'] LOOP
        IF to_regclass(v_nom) IS NULL THEN
            RAISE EXCEPTION 'Table de base absente : %. Stop : ne pas inventer le schéma.', v_nom;
        END IF;
    END LOOP;
    FOREACH v_nom IN ARRAY ARRAY['production.lot','logistique.dossier'] LOOP
        IF NOT EXISTS(SELECT 1 FROM pg_attribute AS a
                      WHERE a.attrelid=to_regclass(v_nom) AND a.attname='id'
                        AND a.atttypid='uuid'::regtype AND NOT a.attisdropped) THEN
            RAISE EXCEPTION 'Identifiant UUID de base absent/incompatible dans %.',v_nom;
        END IF;
    END LOOP;
END;
$preconditions$
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE TEMP TABLE IF NOT EXISTS citrac_sql_context (id integer) ON COMMIT DROP
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE OR REPLACE FUNCTION pg_temp.citrac_colonne(p_table regclass, p_colonne text,
                                               p_definition text, p_type text)
RETURNS void LANGUAGE plpgsql AS $util$
DECLARE v_type text;
BEGIN
    SELECT format_type(a.atttypid,a.atttypmod) INTO v_type
    FROM pg_attribute AS a
    WHERE a.attrelid=p_table AND a.attname=p_colonne AND NOT a.attisdropped;
    IF v_type IS NULL THEN
        EXECUTE format('ALTER TABLE %s ADD COLUMN %I %s',p_table,p_colonne,p_definition);
    ELSIF v_type <> p_type THEN
        RAISE EXCEPTION 'Type incompatible sur %.% : %, attendu %. Aucune conversion forcée.',
                        p_table,p_colonne,v_type,p_type;
    END IF;
END;
$util$
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE OR REPLACE FUNCTION pg_temp.citrac_fk(p_table regclass, p_colonne text,
                                          p_cible regclass, p_nom text)
RETURNS void LANGUAGE plpgsql AS $util$
DECLARE v_col smallint; v_pk smallint; v_fk record;
BEGIN
    SELECT a.attnum INTO v_col FROM pg_attribute AS a
    WHERE a.attrelid=p_table AND a.attname=p_colonne AND NOT a.attisdropped;
    SELECT a.attnum INTO v_pk FROM pg_attribute AS a
    WHERE a.attrelid=p_cible AND a.attname='id' AND NOT a.attisdropped;
    FOR v_fk IN SELECT c.* FROM pg_constraint AS c
                WHERE c.conrelid=p_table AND c.contype='f'
                  AND v_col=ANY(c.conkey) LOOP
        IF v_fk.conkey=ARRAY[v_col] AND v_fk.confrelid=p_cible
           AND v_fk.confkey=ARRAY[v_pk] AND v_fk.confdeltype='r' THEN
            IF NOT v_fk.convalidated THEN
                EXECUTE format('ALTER TABLE %s VALIDATE CONSTRAINT %I',p_table,v_fk.conname);
            END IF;
            RETURN;
        END IF;
        RAISE EXCEPTION 'Clé étrangère existante incompatible sur %.% : %',
                        p_table,p_colonne,v_fk.conname;
    END LOOP;
    EXECUTE format('ALTER TABLE %s ADD CONSTRAINT %I FOREIGN KEY (%I) REFERENCES %s(id) ON DELETE RESTRICT',
                   p_table,p_nom,p_colonne,p_cible);
END;
$util$
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE TABLE IF NOT EXISTS public.organisation_campagne (id UUID NOT NULL PRIMARY KEY, nom VARCHAR(120) NOT NULL, debut DATE NOT NULL, fin DATE NOT NULL, principale_debut DATE NOT NULL, principale_fin DATE NOT NULL, intermediaire_debut DATE NOT NULL, intermediaire_fin DATE NOT NULL, en_cours BOOLEAN DEFAULT FALSE NOT NULL, CONSTRAINT campagne_periodes_valides CHECK (debut <= fin AND principale_debut >= debut AND principale_fin <= fin AND principale_debut <= principale_fin AND intermediaire_debut >= debut AND intermediaire_fin <= fin AND intermediaire_debut <= intermediaire_fin AND principale_fin < intermediaire_debut))
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('public.organisation_campagne','id','uuid NOT NULL','uuid')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('public.organisation_campagne','nom','varchar(120) NOT NULL','character varying(120)')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('public.organisation_campagne','debut','date NOT NULL','date')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('public.organisation_campagne','fin','date NOT NULL','date')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('public.organisation_campagne','principale_debut','date NOT NULL','date')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('public.organisation_campagne','principale_fin','date NOT NULL','date')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('public.organisation_campagne','intermediaire_debut','date NOT NULL','date')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('public.organisation_campagne','intermediaire_fin','date NOT NULL','date')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('public.organisation_campagne','en_cours','boolean DEFAULT FALSE NOT NULL','boolean')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
ALTER TABLE public.organisation_campagne ALTER COLUMN en_cours SET DEFAULT FALSE
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
ALTER TABLE public.organisation_campagne ALTER COLUMN en_cours SET NOT NULL
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
DO $periodes$
BEGIN
    -- Une contrainte complémentaire nommée protège aussi une table préexistante.
    IF NOT EXISTS(SELECT 1 FROM pg_constraint AS c
                  WHERE c.conrelid='public.organisation_campagne'::regclass
                    AND c.conname='citrac_v74_periodes') THEN
        ALTER TABLE public.organisation_campagne ADD CONSTRAINT citrac_v74_periodes
        CHECK (nom IS NOT NULL AND debut IS NOT NULL AND fin IS NOT NULL
           AND principale_debut IS NOT NULL AND principale_fin IS NOT NULL
           AND intermediaire_debut IS NOT NULL AND intermediaire_fin IS NOT NULL
           AND debut<=fin AND principale_debut>=debut AND principale_fin<=fin
           AND principale_debut<=principale_fin AND intermediaire_debut>=debut
           AND intermediaire_fin<=fin AND intermediaire_debut<=intermediaire_fin
           AND principale_fin<intermediaire_debut);
    END IF;
END;
$periodes$
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE UNIQUE INDEX IF NOT EXISTS uniq_campagne_nom ON public.organisation_campagne(nom)
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE UNIQUE INDEX IF NOT EXISTS uniq_campagne_courante ON public.organisation_campagne(en_cours) WHERE en_cours=true
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('logistique.dossier','campagne_id','uuid DEFAULT NULL','uuid')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('logistique.dossier','sous_campagne','varchar(20) DEFAULT NULL','character varying(20)')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('production.lot','campagne_id','uuid DEFAULT NULL','uuid')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('production.lot','sous_campagne','varchar(20) DEFAULT NULL','character varying(20)')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_fk('logistique.dossier','campagne_id','public.organisation_campagne','fk_dossier_campagne')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_fk('production.lot','campagne_id','public.organisation_campagne','fk_lot_campagne')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE INDEX IF NOT EXISTS idx_dossier_campagne ON logistique.dossier(campagne_id)
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE INDEX IF NOT EXISTS idx_lot_campagne ON production.lot(campagne_id)
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
DO $sous_campagne$
DECLARE v_table regclass;
BEGIN
    FOREACH v_table IN ARRAY ARRAY['logistique.dossier'::regclass,'production.lot'::regclass] LOOP
        IF NOT EXISTS(SELECT 1 FROM pg_constraint AS c WHERE c.conrelid=v_table
                      AND c.conname='citrac_v74_sous_campagne') THEN
            EXECUTE format('ALTER TABLE %s ADD CONSTRAINT citrac_v74_sous_campagne CHECK (sous_campagne IS NULL OR (campagne_id IS NOT NULL AND sous_campagne IN (''PRINCIPALE'',''INTERMEDIAIRE'')))',v_table);
        END IF;
    END LOOP;
END;
$sous_campagne$
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
DO $index_critiques$
DECLARE v_r record; v_i record; v_colonnes text[]; v_predicat text;
BEGIN
    FOR v_r IN SELECT * FROM (VALUES
        ('public.organisation_campagne'::regclass,'uniq_campagne_nom',ARRAY['nom']::text[],true,false),
        ('public.organisation_campagne'::regclass,'uniq_campagne_courante',ARRAY['en_cours']::text[],true,true)
    ) AS attendu(tbl,nom,colonnes,unique_attendu,partiel) LOOP
        SELECT i.* INTO v_i FROM pg_index AS i JOIN pg_class AS t ON t.oid=i.indexrelid
        WHERE i.indrelid=v_r.tbl AND t.relname=v_r.nom;
        IF NOT FOUND THEN RAISE EXCEPTION 'Index critique absent : %',v_r.nom; END IF;
        SELECT array_agg(a.attname::text ORDER BY x.ordre) INTO v_colonnes
        FROM unnest(v_i.indkey::smallint[]) WITH ORDINALITY AS x(num,ordre)
        JOIN pg_attribute AS a ON a.attrelid=v_r.tbl AND a.attnum=x.num;
        IF NOT v_i.indisvalid OR NOT v_i.indisready OR v_i.indisunique<>v_r.unique_attendu
           OR v_colonnes IS DISTINCT FROM v_r.colonnes THEN
            RAISE EXCEPTION 'Index critique incompatible : %. Aucun remplacement automatique.',v_r.nom;
        END IF;
        v_predicat:=regexp_replace(coalesce(pg_get_expr(v_i.indpred,v_i.indrelid),''),'[[:space:]()]','','g');
        IF (v_r.partiel AND v_predicat NOT IN ('en_cours=true','en_cours'))
           OR (NOT v_r.partiel AND v_predicat<>'') THEN
            RAISE EXCEPTION 'Prédicat incompatible sur % : %',v_r.nom,v_predicat;
        END IF;
    END LOOP;
END;
$index_critiques$
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
DO $cles_primaires$
DECLARE v_r record;
BEGIN
    FOR v_r IN SELECT * FROM (VALUES
        ('public.organisation_campagne'::regclass,'id')
    ) AS attendu(tbl,colonne) LOOP
        IF NOT EXISTS(SELECT 1 FROM pg_constraint AS c JOIN pg_attribute AS a
                      ON a.attrelid=c.conrelid AND a.attnum=c.conkey[1]
                      WHERE c.conrelid=v_r.tbl AND c.contype='p'
                        AND cardinality(c.conkey)=1 AND a.attname=v_r.colonne) THEN
            RAISE EXCEPTION 'Clé primaire attendue absente sur %.%',v_r.tbl,v_r.colonne;
        END IF;
    END LOOP;
END;
$cles_primaires$
CITRAC_SQL
        );
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException(
            'Conserver les données, codes, journaux et campagnes. Retour arrière par restauration planifiée de la sauvegarde.'
        );
    }
}
