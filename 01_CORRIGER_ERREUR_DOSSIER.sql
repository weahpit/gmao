-- CITRAC : correctif ciblé de SQLSTATE[42702].
-- Sauvegarder puis exécuter sur une copie avant production, application en maintenance.
-- Remplace uniquement la fonction ; ne supprime ni table, ni données, ni déclencheurs.
BEGIN;
SET LOCAL lock_timeout = '15s';
SET LOCAL statement_timeout = '5min';
DO $preconditions$
BEGIN
    IF to_regclass('production.lot_historique') IS NULL
       OR to_regclass('logistique.dossier') IS NULL THEN
        RAISE EXCEPTION 'Pré-requis V70 absents : journal ou dossiers introuvables.';
    END IF;
    IF to_regprocedure('production.journaliser_ot_lot_v70()') IS NULL THEN
        RAISE EXCEPTION 'Fonction V70 absente : utiliser la mise à niveau, pas ce correctif isolé.';
    END IF;
END;
$preconditions$;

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
$fonction$;

COMMIT;

-- Lecture seule : la définition doit contenir « WHERE d.id = v_dossier_id ».
SELECT pg_get_functiondef('production.journaliser_ot_lot_v70()'::regprocedure);
