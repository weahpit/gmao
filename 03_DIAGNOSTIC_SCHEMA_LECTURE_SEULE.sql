-- À exécuter en lecture seule sur la base utilisée par l'application.
-- Aucun mot de passe, fichier .env ou contenu de table métier n'est demandé.
BEGIN READ ONLY;
SELECT current_database() AS base, current_schema() AS schema_courant,
       current_setting('search_path') AS chemin_schemas, version() AS version_postgresql;

-- Tables applicatives (hors système).
SELECT n.nspname AS schema, c.relname AS table, c.relkind AS type_relation
FROM pg_class AS c JOIN pg_namespace AS n ON n.oid=c.relnamespace
WHERE c.relkind IN ('r','p') AND n.nspname NOT IN ('pg_catalog','information_schema')
  AND n.nspname NOT LIKE 'pg_toast%' AND n.nspname NOT LIKE 'pg_temp%'
ORDER BY n.nspname,c.relname;

-- Colonnes, types, nullabilité et valeurs par défaut.
SELECT c.table_schema,c.table_name,c.column_name,c.data_type,c.udt_name,
       c.character_maximum_length,c.is_nullable,c.column_default
FROM information_schema.columns AS c
WHERE c.table_schema NOT IN ('pg_catalog','information_schema')
  AND c.table_schema NOT LIKE 'pg_toast%' AND c.table_schema NOT LIKE 'pg_temp%'
ORDER BY c.table_schema,c.table_name,c.ordinal_position;

-- Contraintes : clés, références, contrôles.
SELECT n.nspname AS schema,t.relname AS table,c.conname AS contrainte,
       c.contype AS type,c.convalidated AS validee,pg_get_constraintdef(c.oid,true) AS definition
FROM pg_constraint AS c JOIN pg_class AS t ON t.oid=c.conrelid
JOIN pg_namespace AS n ON n.oid=t.relnamespace
WHERE n.nspname NOT IN ('pg_catalog','information_schema')
  AND n.nspname NOT LIKE 'pg_temp%'
ORDER BY n.nspname,t.relname,c.conname;

-- Index, y compris index uniques partiels.
SELECT i.schemaname,i.tablename,i.indexname,i.indexdef
FROM pg_indexes AS i
WHERE i.schemaname NOT IN ('pg_catalog','information_schema')
  AND i.schemaname NOT LIKE 'pg_toast%' AND i.schemaname NOT LIKE 'pg_temp%'
ORDER BY i.schemaname,i.tablename,i.indexname;

-- Déclencheurs applicatifs : vérifier table de liaison et état d'activation.
SELECT n.nspname AS schema,c.relname AS table,t.tgname AS declencheur,
       t.tgenabled AS etat,pg_get_triggerdef(t.oid,true) AS definition
FROM pg_trigger AS t JOIN pg_class AS c ON c.oid=t.tgrelid
JOIN pg_namespace AS n ON n.oid=c.relnamespace
WHERE NOT t.tgisinternal AND n.nspname NOT IN ('pg_catalog','information_schema')
ORDER BY n.nspname,c.relname,t.tgname;

-- Définition de la fonction responsable : pas d'erreur si elle est absente.
SELECT pg_get_functiondef(p.oid) AS fonction_journal_lot_ot
FROM pg_proc AS p JOIN pg_namespace AS n ON n.oid=p.pronamespace
WHERE n.nspname='production' AND p.proname='journaliser_ot_lot_v70' AND p.pronargs=0;

-- Repérer la table de suivi Doctrine sans supposer son nom/configuration.
SELECT t.table_schema,t.table_name
FROM information_schema.tables AS t
WHERE t.table_type='BASE TABLE' AND t.table_name ILIKE '%migration%';
COMMIT;
