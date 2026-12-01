<?php
return [
"ALTER TABLE stock_emballage_mouvement ADD COLUMN IF NOT EXISTS bon_id UUID NULL REFERENCES bon_sortie(id)",
"ALTER TABLE stock_emballage_mouvement ADD COLUMN IF NOT EXISTS deduit BOOLEAN NOT NULL DEFAULT FALSE",
"ALTER TABLE stock_emballage_mouvement ADD COLUMN IF NOT EXISTS service_libelle VARCHAR(255) NULL",
"ALTER TABLE stock_emballage_mouvement ADD COLUMN IF NOT EXISTS demandeur VARCHAR(180) NULL",
"ALTER TABLE stock_emballage_mouvement ADD COLUMN IF NOT EXISTS destinataire VARCHAR(255) NULL",
"ALTER TABLE stock_emballage_mouvement ADD COLUMN IF NOT EXISTS emplacement VARCHAR(255) NULL",
"ALTER TABLE stock_emballage_mouvement DROP CONSTRAINT IF EXISTS stock_emballage_mouvement_statut_check",
"ALTER TABLE stock_emballage_mouvement ADD CONSTRAINT stock_emballage_mouvement_statut_check CHECK (statut IN ('APPLIQUE','EN_ATTENTE','VALIDE','CLOTURE','ANNULE'))",
"CREATE UNIQUE INDEX IF NOT EXISTS stock_emballage_bon_unique ON stock_emballage_mouvement(bon_id) WHERE bon_id IS NOT NULL",
"UPDATE stock_emballage_mouvement SET deduit=TRUE WHERE type='SORTIE' AND statut='VALIDE' AND bon_id IS NULL"
];
