<?php
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261203230000 extends AbstractMigration {
 public function getDescription(): string { return 'V76 : natures cacao, sacs acceptés, ticket CITRAC et statuts normalisés ; historiques conservés.'; }
 public function isTransactional(): bool { return true; }
 public function up(Schema $schema): void {
  $this->abortIf(!($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform),'PostgreSQL requis.');
  $this->addSql(<<<'SQL'
SET LOCAL lock_timeout='15s'
SQL
  );
  $this->addSql(<<<'SQL'
SET LOCAL statement_timeout='10min'
SQL
  );
  $this->addSql(<<<'SQL'
DO $pre$
BEGIN
 IF to_regclass('public.stock_dechargement_cacao') IS NULL THEN RAISE EXCEPTION 'Table stock_dechargement_cacao absente : appliquer les migrations métier antérieures.'; END IF;
END;
$pre$
SQL
  );
  $this->addSql(<<<'SQL'
CREATE TABLE IF NOT EXISTS public.stock_nature_cacao (
 id UUID PRIMARY KEY, code VARCHAR(20) NOT NULL UNIQUE,
 libelle VARCHAR(150) NOT NULL, actif BOOLEAN NOT NULL DEFAULT TRUE,
 CONSTRAINT nature_code_valide CHECK (code ~ '^[A-Z][A-Z0-9_-]{0,19}$')
)
SQL
  );
  $this->addSql(<<<'SQL'
INSERT INTO public.stock_nature_cacao(id,code,libelle,actif) VALUES
 ('76000000-0000-4000-8000-000000000001','ORD','Cacao Ordinaire',TRUE),
 ('76000000-0000-4000-8000-000000000002','RA','Cacao RainForest Alliance',TRUE),
 ('76000000-0000-4000-8000-000000000003','FT','Cacao FairTrade',TRUE)
ON CONFLICT (code) DO NOTHING
SQL
  );
  $this->addSql(<<<'SQL'
ALTER TABLE public.stock_dechargement_cacao ADD COLUMN IF NOT EXISTS nature_id UUID
SQL
  );
  $this->addSql(<<<'SQL'
ALTER TABLE public.stock_dechargement_cacao ADD COLUMN IF NOT EXISTS nb_sacs_acceptes INTEGER
SQL
  );
  $this->addSql(<<<'SQL'
ALTER TABLE public.stock_dechargement_cacao ADD COLUMN IF NOT EXISTS ticket_pesee VARCHAR(100)
SQL
  );
  $this->addSql(<<<'SQL'
ALTER TABLE public.stock_dechargement_cacao ADD COLUMN IF NOT EXISTS statut_origine VARCHAR(120)
SQL
  );
  $this->addSql(<<<'SQL'
DO $types$
DECLARE r record; t text;
BEGIN
 FOR r IN SELECT * FROM (VALUES ('nature_id','uuid'),('nb_sacs_acceptes','integer'),('ticket_pesee','character varying(100)'),('statut_origine','character varying(120)')) AS attendu(colonne,type_attendu) LOOP
  SELECT format_type(a.atttypid,a.atttypmod) INTO t FROM pg_attribute AS a WHERE a.attrelid='public.stock_dechargement_cacao'::regclass AND a.attname=r.colonne AND NOT a.attisdropped;
  IF t IS DISTINCT FROM r.type_attendu THEN RAISE EXCEPTION 'Type incompatible pour %. Aucune conversion automatique.',r.colonne; END IF;
 END LOOP;
END;
$types$
SQL
  );
  $this->addSql(<<<'SQL'
DO $fk$
DECLARE t record;
BEGIN
 SELECT c.* INTO t FROM pg_constraint c WHERE c.conrelid='public.stock_dechargement_cacao'::regclass AND c.conname='dechargement_nature_fk';
 IF NOT FOUND THEN ALTER TABLE public.stock_dechargement_cacao ADD CONSTRAINT dechargement_nature_fk FOREIGN KEY(nature_id) REFERENCES public.stock_nature_cacao(id) ON DELETE RESTRICT;
 ELSE
  IF t.contype<>'f' OR t.confrelid<>'public.stock_nature_cacao'::regclass OR t.confdeltype<>'r' THEN RAISE EXCEPTION 'Clé étrangère nature incompatible.'; END IF;
  ALTER TABLE public.stock_dechargement_cacao VALIDATE CONSTRAINT dechargement_nature_fk;
 END IF;
 IF NOT EXISTS(SELECT 1 FROM pg_constraint WHERE conrelid='public.stock_dechargement_cacao'::regclass AND conname='dechargement_sacs_acceptes_nonneg') THEN
  ALTER TABLE public.stock_dechargement_cacao ADD CONSTRAINT dechargement_sacs_acceptes_nonneg CHECK(nb_sacs_acceptes IS NULL OR nb_sacs_acceptes>=0);
 END IF;
END;
$fk$
SQL
  );
  $this->addSql(<<<'SQL'
CREATE INDEX IF NOT EXISTS idx_dechargement_nature ON public.stock_dechargement_cacao(nature_id)
SQL
  );
  $this->addSql(<<<'SQL'
CREATE INDEX IF NOT EXISTS idx_dechargement_statut ON public.stock_dechargement_cacao(statut)
SQL
  );
  $this->addSql(<<<'SQL'
UPDATE public.stock_dechargement_cacao SET statut_origine=statut WHERE statut_origine IS NULL AND statut IS NOT NULL
SQL
  );
  $this->addSql(<<<'SQL'
UPDATE public.stock_dechargement_cacao SET statut='REFOULE' WHERE refoule=TRUE
SQL
  );
  $this->addSql(<<<'SQL'
UPDATE public.stock_dechargement_cacao SET statut=CASE
 WHEN translate(upper(trim(statut)),'ÉÈÊÀ','EEEA') ~ '^ACCEPTE($|[^A-Z])' THEN 'ACCEPTE'
 WHEN translate(upper(trim(statut)),'ÉÈÊÀ','EEEA') ~ '^ANNULE($|[^A-Z])' THEN 'ANNULE'
 WHEN translate(upper(trim(statut)),'ÉÈÊÀ','EEEA') ~ '^REFOULE($|[^A-Z])' THEN 'REFOULE'
 ELSE statut END WHERE statut IS NOT NULL
SQL
  );
  $this->addSql(<<<'SQL'
UPDATE public.stock_dechargement_cacao SET refoule=TRUE WHERE statut='REFOULE' AND refoule=FALSE
SQL
  );
  $this->addSql(<<<'SQL'
UPDATE public.stock_dechargement_cacao d SET nature_id=n.id FROM public.stock_nature_cacao n
 WHERE d.nature_id IS NULL AND (upper(trim(d.produit))=n.code
  OR (n.code='ORD' AND upper(trim(d.produit)) IN ('CACAO(ORDINAIRE)','CACAO ORDINAIRE','ORDINAIRE'))
  OR (n.code='RA' AND upper(trim(d.produit)) IN ('CACAO RA','CACAO RAINFOREST ALLIANCE','RAINFOREST ALLIANCE'))
  OR (n.code='FT' AND upper(trim(d.produit)) IN ('CACAO FT','CACAO FAIRTRADE','FAIRTRADE')))
SQL
  );
  $this->addSql(<<<'SQL'
COMMENT ON COLUMN public.stock_nature_cacao.id IS '(DC2Type:uuid)'
SQL
  );
  $this->addSql(<<<'SQL'
COMMENT ON COLUMN public.stock_dechargement_cacao.nature_id IS '(DC2Type:uuid)'
SQL
  );
 }
 public function down(Schema $schema): void { $this->throwIrreversibleMigrationException('Conserver les données et le référentiel ; restaurer une sauvegarde validée pour revenir en arrière.'); }
}
