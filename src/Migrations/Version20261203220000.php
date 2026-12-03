<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Transaction et suivi des versions entièrement gérés par Doctrine. */
final class Version20261203220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'V75 : consolidation V70/V72/V74 et correction du journal Lot/OT, y compris versions déjà exécutées.';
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
SELECT pg_temp.citrac_colonne('public.reunion','code_acces','varchar(4)','character varying(4)')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
LOCK TABLE public.reunion IN SHARE ROW EXCLUSIVE MODE
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
DO $codes$
DECLARE v_r record; v_code text; v_i integer; v_essai integer;
        v_alphabet text := 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
BEGIN
    IF EXISTS(SELECT 1 FROM public.reunion AS r
              WHERE r.code_acces IS NOT NULL AND r.code_acces<>''
                AND r.code_acces !~ '^[A-Z0-9]{4}$') THEN
        RAISE EXCEPTION 'Codes réunion invalides existants : correction manuelle nécessaire.';
    END IF;
    IF EXISTS(SELECT 1 FROM public.reunion AS r
              WHERE r.code_acces IS NOT NULL AND r.code_acces<>''
              GROUP BY r.code_acces HAVING count(*)>1) THEN
        RAISE EXCEPTION 'Codes réunion en doublon : aucune réécriture automatique.';
    END IF;
    IF (SELECT count(*) FROM public.reunion)>=1679616 THEN
        RAISE EXCEPTION 'Capacité des codes à quatre caractères dépassée.';
    END IF;
    FOR v_r IN SELECT r.id FROM public.reunion AS r
               WHERE r.code_acces IS NULL OR r.code_acces='' ORDER BY r.id LOOP
        v_essai:=0;
        LOOP
            v_essai:=v_essai+1;
            IF v_essai>10000 THEN RAISE EXCEPTION 'Génération de code saturée : arrêt sans perte.'; END IF;
            v_code:='';
            FOR v_i IN 1..4 LOOP
                v_code:=v_code||substr(v_alphabet,1+floor(random()*36)::integer,1);
            END LOOP;
            EXIT WHEN NOT EXISTS(SELECT 1 FROM public.reunion AS r WHERE r.code_acces=v_code);
        END LOOP;
        UPDATE public.reunion AS r SET code_acces=v_code WHERE r.id=v_r.id;
    END LOOP;
END;
$codes$
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
ALTER TABLE public.reunion ALTER COLUMN code_acces SET NOT NULL
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
DO $contrainte$
BEGIN
    IF NOT EXISTS(SELECT 1 FROM pg_constraint AS c
                  WHERE c.conrelid='public.reunion'::regclass AND c.conname='reunion_code_format') THEN
        ALTER TABLE public.reunion ADD CONSTRAINT reunion_code_format
            CHECK(code_acces ~ '^[A-Z0-9]{4}$');
    END IF;
END;
$contrainte$
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE UNIQUE INDEX IF NOT EXISTS reunion_code_acces_unique ON public.reunion(code_acces)
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE TABLE IF NOT EXISTS public.reunion_acces_tentative
(cle varchar(64) PRIMARY KEY, fenetre timestamptz NOT NULL, nombre integer NOT NULL)
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('public.reunion_acces_tentative','cle','varchar(64)','character varying(64)')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('public.reunion_acces_tentative','fenetre','timestamptz NOT NULL','timestamp with time zone')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('public.reunion_acces_tentative','nombre','integer NOT NULL','integer')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('production.lot','id','uuid NOT NULL','uuid')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('logistique.dossier','id','uuid NOT NULL','uuid')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('production.lot','scission_parent_id','uuid DEFAULT NULL','uuid')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_fk('production.lot','scission_parent_id','production.lot','fk_v70_scission_parent')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE INDEX IF NOT EXISTS lot_scission_parent ON production.lot(scission_parent_id)
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE TEMP TABLE citrac_journal_nouveau ON COMMIT DROP AS
    SELECT to_regclass('production.lot_historique') IS NULL AS nouveau
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE TABLE IF NOT EXISTS production.lot_historique
(id bigserial PRIMARY KEY, lot_id uuid NOT NULL, action varchar(40) NOT NULL,
 cree_le timestamptz NOT NULL DEFAULT clock_timestamp(), avant jsonb, apres jsonb)
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('production.lot_historique','id','bigserial PRIMARY KEY','bigint')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('production.lot_historique','lot_id','uuid NOT NULL','uuid')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('production.lot_historique','action','varchar(40) NOT NULL','character varying(40)')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('production.lot_historique','cree_le','timestamptz NOT NULL DEFAULT clock_timestamp()','timestamp with time zone')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('production.lot_historique','avant','jsonb','jsonb')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('production.lot_historique','apres','jsonb','jsonb')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE INDEX IF NOT EXISTS lot_historique_lot ON production.lot_historique(lot_id,cree_le,id)
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
INSERT INTO production.lot_historique(lot_id,action,apres)
SELECT l.id,'INITIALISATION',to_jsonb(l) FROM production.lot AS l
WHERE (SELECT j.nouveau FROM citrac_journal_nouveau AS j)
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
DROP TABLE pg_temp.citrac_journal_nouveau
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE OR REPLACE FUNCTION production.journaliser_lot_v70() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF TG_OP='INSERT' THEN INSERT INTO production.lot_historique(lot_id,action,apres) VALUES(NEW.id,'CREATION',to_jsonb(NEW)); RETURN NEW;
 ELSIF TG_OP='DELETE' THEN INSERT INTO production.lot_historique(lot_id,action,avant) VALUES(OLD.id,'SUPPRESSION',to_jsonb(OLD)); RETURN OLD;
 ELSIF to_jsonb(NEW) IS DISTINCT FROM to_jsonb(OLD) THEN INSERT INTO production.lot_historique(lot_id,action,avant,apres) VALUES(NEW.id,'MODIFICATION',to_jsonb(OLD),to_jsonb(NEW));
 END IF; RETURN NEW;
END $$
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE OR REPLACE FUNCTION production.journaliser_ot_lot_v70()
RETURNS trigger
LANGUAGE plpgsql
AS $fonction$
DECLARE
    v_ligne jsonb;
    v_lot_id uuid;
    v_dossier_id uuid;
    v_numero_ot text;
BEGIN
    IF TG_NARGS <> 2 THEN
        RAISE EXCEPTION 'Journal Lot/OT : deux noms de colonnes sont nécessaires.';
    END IF;

    IF TG_OP = 'UPDATE' THEN
        IF to_jsonb(NEW) IS NOT DISTINCT FROM to_jsonb(OLD) THEN
            RETURN NEW;
        END IF;
        v_ligne := to_jsonb(OLD);
        v_lot_id := (v_ligne ->> TG_ARGV[0])::uuid;
        v_dossier_id := (v_ligne ->> TG_ARGV[1])::uuid;
        SELECT d.numero_ot INTO v_numero_ot
        FROM logistique.dossier AS d
        WHERE d.id = v_dossier_id;
        INSERT INTO production.lot_historique(lot_id, action, avant)
        VALUES (v_lot_id, 'OT_RETIRE',
                jsonb_build_object('dossier_id', v_dossier_id, 'numero_ot', v_numero_ot));
    END IF;

    IF TG_OP = 'DELETE' THEN
        v_ligne := to_jsonb(OLD);
    ELSE
        v_ligne := to_jsonb(NEW);
    END IF;
    v_lot_id := (v_ligne ->> TG_ARGV[0])::uuid;
    v_dossier_id := (v_ligne ->> TG_ARGV[1])::uuid;
    SELECT d.numero_ot INTO v_numero_ot
    FROM logistique.dossier AS d
    WHERE d.id = v_dossier_id;

    IF TG_OP = 'DELETE' THEN
        INSERT INTO production.lot_historique(lot_id, action, avant)
        VALUES (v_lot_id, 'OT_RETIRE',
                jsonb_build_object('dossier_id', v_dossier_id, 'numero_ot', v_numero_ot));
        RETURN OLD;
    ELSE
        INSERT INTO production.lot_historique(lot_id, action, apres)
        VALUES (v_lot_id, 'OT_AJOUTE',
                jsonb_build_object('dossier_id', v_dossier_id, 'numero_ot', v_numero_ot));
        RETURN NEW;
    END IF;
END;
$fonction$
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
DO $triggers$
DECLARE v_r record; v_tr record; v_trouve boolean:=false;
BEGIN
    SELECT t.* INTO v_tr FROM pg_trigger AS t
    WHERE t.tgrelid='production.lot'::regclass AND t.tgname='lot_journal_v70';
    IF FOUND THEN
        IF v_tr.tgfoid<>'production.journaliser_lot_v70()'::regprocedure
           OR v_tr.tgtype<>29 OR v_tr.tgenabled NOT IN ('O','A') THEN
            RAISE EXCEPTION 'Déclencheur lot_journal_v70 incompatible ou désactivé : contrôler sa définition.';
        END IF;
    ELSE
        CREATE TRIGGER lot_journal_v70 AFTER INSERT OR UPDATE OR DELETE ON production.lot
        FOR EACH ROW EXECUTE FUNCTION production.journaliser_lot_v70();
    END IF;
    FOR v_r IN
        SELECT n.nspname AS ns,t.relname AS tbl,a.attname AS lot_col,b.attname AS dossier_col,t.oid AS oid
        FROM pg_constraint AS l JOIN pg_constraint AS d ON d.conrelid=l.conrelid
        JOIN pg_class AS t ON t.oid=l.conrelid JOIN pg_namespace AS n ON n.oid=t.relnamespace
        JOIN pg_attribute AS a ON a.attrelid=t.oid AND a.attnum=l.conkey[1]
        JOIN pg_attribute AS b ON b.attrelid=t.oid AND b.attnum=d.conkey[1]
        WHERE l.contype='f' AND d.contype='f'
          AND cardinality(l.conkey)=1 AND cardinality(d.conkey)=1
          AND l.confrelid='production.lot'::regclass
          AND d.confrelid='logistique.dossier'::regclass
    LOOP
        v_trouve:=true;
        SELECT tg.* INTO v_tr FROM pg_trigger AS tg
        WHERE tg.tgrelid=v_r.oid AND tg.tgname='lot_ot_journal_v70';
        IF FOUND THEN
            IF v_tr.tgfoid<>'production.journaliser_ot_lot_v70()'::regprocedure
               OR v_tr.tgtype<>29 OR v_tr.tgenabled NOT IN ('O','A') OR v_tr.tgnargs<>2
               OR v_tr.tgargs<>convert_to(v_r.lot_col,'UTF8')||decode('00','hex')||convert_to(v_r.dossier_col,'UTF8')||decode('00','hex') THEN
                RAISE EXCEPTION 'Déclencheur Lot/OT incompatible sur %.% : contrôler sa définition.',v_r.ns,v_r.tbl;
            END IF;
        ELSE
            EXECUTE format('CREATE TRIGGER lot_ot_journal_v70 AFTER INSERT OR UPDATE OR DELETE ON %I.%I FOR EACH ROW EXECUTE FUNCTION production.journaliser_ot_lot_v70(%L,%L)',
                           v_r.ns,v_r.tbl,v_r.lot_col,v_r.dossier_col);
        END IF;
    END LOOP;
    IF NOT v_trouve THEN
        RAISE EXCEPTION 'Table de liaison Lot/OT introuvable via ses FK. Tout le script est annulé.';
    END IF;
END;
$triggers$
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('public.stock_dechargement_cacao','site_dechargement','varchar(50) DEFAULT NULL','character varying(50)')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
SELECT pg_temp.citrac_colonne('public.stock_dechargement_cacao','refoule','boolean DEFAULT FALSE NOT NULL','boolean')
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
ALTER TABLE public.stock_dechargement_cacao ALTER COLUMN refoule SET DEFAULT FALSE
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
ALTER TABLE public.stock_dechargement_cacao ALTER COLUMN refoule SET NOT NULL
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE INDEX IF NOT EXISTS idx_dechargement_site ON public.stock_dechargement_cacao(site_dechargement)
CITRAC_SQL
        );
        $this->addSql(<<<'CITRAC_SQL'
CREATE INDEX IF NOT EXISTS idx_dechargement_refoule ON public.stock_dechargement_cacao(refoule)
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
        ('public.reunion'::regclass,'reunion_code_acces_unique',ARRAY['code_acces']::text[],true,false),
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
        ('public.reunion_acces_tentative'::regclass,'cle'),
        ('production.lot_historique'::regclass,'id'),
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
