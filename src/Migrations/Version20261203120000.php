<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Transaction et suivi des versions entièrement gérés par Doctrine. */
final class Version20261203120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'V72 répétable : site de déchargement et indicateur refoulé.';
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
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException(
            'Conserver les données, codes, journaux et campagnes. Retour arrière par restauration planifiée de la sauvegarde.'
        );
    }
}
