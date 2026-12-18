<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Droits fins par groupe + parc machines (sites, ateliers, organes, PDR,
 * documentation, typologies de maintenance, étiquetage).
 */
final class Version20261218120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Droits par groupe (consulter, écrire, supprimer, imprimer, exporter) et parc machines hiérarchique.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE SCHEMA IF NOT EXISTS maintenance');

        // 1. Droits fins sur les menus et pages.
        $this->addSql('ALTER TABLE permission ADD COLUMN IF NOT EXISTS peut_consulter BOOLEAN NOT NULL DEFAULT TRUE');
        $this->addSql('ALTER TABLE permission ADD COLUMN IF NOT EXISTS peut_ecrire BOOLEAN NOT NULL DEFAULT FALSE');
        $this->addSql('ALTER TABLE permission ADD COLUMN IF NOT EXISTS peut_supprimer BOOLEAN NOT NULL DEFAULT FALSE');
        $this->addSql('ALTER TABLE permission ADD COLUMN IF NOT EXISTS peut_imprimer BOOLEAN NOT NULL DEFAULT FALSE');
        $this->addSql('ALTER TABLE permission ADD COLUMN IF NOT EXISTS peut_exporter BOOLEAN NOT NULL DEFAULT FALSE');
        $this->addSql('ALTER TABLE menu ADD COLUMN IF NOT EXISTS ordre INTEGER NOT NULL DEFAULT 0');
        $this->addSql('ALTER TABLE menu ADD COLUMN IF NOT EXISTS actif BOOLEAN NOT NULL DEFAULT TRUE');
        $this->addSql('ALTER TABLE menu ADD COLUMN IF NOT EXISTS description VARCHAR(255) DEFAULT NULL');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_permission_groupe_menu ON permission (code_groupe_id, code_menu_id)');

        // 2. Arborescence et fiche machine.
        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS maintenance.site (
                id UUID NOT NULL,
                code VARCHAR(30) NOT NULL,
                nom VARCHAR(120) NOT NULL,
                adresse VARCHAR(255) DEFAULT NULL,
                actif BOOLEAN NOT NULL DEFAULT TRUE,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_site_code ON maintenance.site (code)');

        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS maintenance.atelier (
                id UUID NOT NULL,
                site_id UUID NOT NULL,
                code VARCHAR(30) NOT NULL,
                nom VARCHAR(120) NOT NULL,
                responsable VARCHAR(120) DEFAULT NULL,
                description TEXT DEFAULT NULL,
                actif BOOLEAN NOT NULL DEFAULT TRUE,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_atelier_code ON maintenance.atelier (code)');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_atelier_site ON maintenance.atelier (site_id)');
        $this->addSql(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_atelier_site') THEN
                    ALTER TABLE maintenance.atelier ADD CONSTRAINT fk_atelier_site FOREIGN KEY (site_id) REFERENCES maintenance.site (id) ON DELETE RESTRICT NOT DEFERRABLE;
                END IF;
            END $$;
        SQL);

        $this->addSql('ALTER TABLE equipement ADD COLUMN IF NOT EXISTS site_id UUID DEFAULT NULL');
        $this->addSql('ALTER TABLE equipement ADD COLUMN IF NOT EXISTS atelier_id UUID DEFAULT NULL');
        $this->addSql('ALTER TABLE equipement ADD COLUMN IF NOT EXISTS photo VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE equipement ADD COLUMN IF NOT EXISTS fiche_technique TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE equipement ADD COLUMN IF NOT EXISTS annee_mise_service INTEGER DEFAULT NULL');
        $this->addSql('ALTER TABLE equipement ADD COLUMN IF NOT EXISTS constructeur VARCHAR(120) DEFAULT NULL');
        $this->addSql('ALTER TABLE equipement ADD COLUMN IF NOT EXISTS puissance VARCHAR(50) DEFAULT NULL');
        $this->addSql('ALTER TABLE equipement ADD COLUMN IF NOT EXISTS capacite VARCHAR(80) DEFAULT NULL');
        $this->addSql('ALTER TABLE equipement ADD COLUMN IF NOT EXISTS localisation_precise VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE equipement ADD COLUMN IF NOT EXISTS actif BOOLEAN NOT NULL DEFAULT TRUE');
        $this->addSql('ALTER TABLE equipement ADD COLUMN IF NOT EXISTS date_derniere_maintenance DATE DEFAULT NULL');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_equipement_site ON equipement (site_id)');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_equipement_atelier ON equipement (atelier_id)');
        $this->addSql(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_equipement_site') THEN
                    ALTER TABLE equipement ADD CONSTRAINT fk_equipement_site FOREIGN KEY (site_id) REFERENCES maintenance.site (id) ON DELETE SET NULL NOT DEFERRABLE;
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_equipement_atelier') THEN
                    ALTER TABLE equipement ADD CONSTRAINT fk_equipement_atelier FOREIGN KEY (atelier_id) REFERENCES maintenance.atelier (id) ON DELETE SET NULL NOT DEFERRABLE;
                END IF;
            END $$;
        SQL);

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
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_organe_machine_code ON maintenance.machine_organe (machine_id, code)');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_organe_parent ON maintenance.machine_organe (parent_id)');
        $this->addSql(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_organe_machine') THEN
                    ALTER TABLE maintenance.machine_organe ADD CONSTRAINT fk_organe_machine FOREIGN KEY (machine_id) REFERENCES equipement (id) ON DELETE CASCADE NOT DEFERRABLE;
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_organe_parent') THEN
                    ALTER TABLE maintenance.machine_organe ADD CONSTRAINT fk_organe_parent FOREIGN KEY (parent_id) REFERENCES maintenance.machine_organe (id) ON DELETE CASCADE NOT DEFERRABLE;
                END IF;
            END $$;
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS maintenance.machine_organe_piece (
                id UUID NOT NULL,
                organe_id UUID NOT NULL,
                article_id UUID NOT NULL,
                quantite INTEGER NOT NULL DEFAULT 1,
                repere VARCHAR(120) DEFAULT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_organe_article ON maintenance.machine_organe_piece (organe_id, article_id)');
        $this->addSql(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_organe_piece_organe') THEN
                    ALTER TABLE maintenance.machine_organe_piece ADD CONSTRAINT fk_organe_piece_organe FOREIGN KEY (organe_id) REFERENCES maintenance.machine_organe (id) ON DELETE CASCADE NOT DEFERRABLE;
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_organe_piece_article') THEN
                    ALTER TABLE maintenance.machine_organe_piece ADD CONSTRAINT fk_organe_piece_article FOREIGN KEY (article_id) REFERENCES equipement (id) ON DELETE RESTRICT NOT DEFERRABLE;
                END IF;
            END $$;
        SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS maintenance.machine_document (
                id UUID NOT NULL,
                machine_id UUID NOT NULL,
                nom VARCHAR(180) NOT NULL,
                type VARCHAR(30) NOT NULL DEFAULT 'AUTRE',
                fichier VARCHAR(255) NOT NULL,
                mime VARCHAR(180) DEFAULT NULL,
                taille INTEGER NOT NULL DEFAULT 0,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                created_by VARCHAR(180) DEFAULT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_machine_document_machine ON maintenance.machine_document (machine_id)');
        $this->addSql(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_machine_document_machine') THEN
                    ALTER TABLE maintenance.machine_document ADD CONSTRAINT fk_machine_document_machine FOREIGN KEY (machine_id) REFERENCES equipement (id) ON DELETE CASCADE NOT DEFERRABLE;
                END IF;
            END $$;
        SQL);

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
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS uniq_machine_typologie ON maintenance.machine_typologie (machine_id, typologie_id)');
        $this->addSql(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_machine_typologie_machine') THEN
                    ALTER TABLE maintenance.machine_typologie ADD CONSTRAINT fk_machine_typologie_machine FOREIGN KEY (machine_id) REFERENCES equipement (id) ON DELETE CASCADE NOT DEFERRABLE;
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_machine_typologie_type') THEN
                    ALTER TABLE maintenance.machine_typologie ADD CONSTRAINT fk_machine_typologie_type FOREIGN KEY (typologie_id) REFERENCES maintenance.typologie_maintenance (id) ON DELETE RESTRICT NOT DEFERRABLE;
                END IF;
            END $$;
        SQL);

        // 3. Typologies socles, sans écraser celles déjà paramétrées.
        $this->addSql(<<<'SQL'
            INSERT INTO maintenance.typologie_maintenance (id, code, libelle, description, couleur, actif)
            SELECT gen_random_uuid(), v.code, v.libelle, v.description, v.couleur, TRUE
            FROM (VALUES
                ('PREVENTIF', 'Préventif systématique', 'Interventions planifiées selon une périodicité fixe.', '#2f6b4f'),
                ('CONDITIONNEL', 'Préventif conditionnel', 'Interventions déclenchées par un état ou une mesure.', '#3d6f91'),
                ('PREDICTIF', 'Préventif prédictif', 'Surveillance des signaux et anticipation des défaillances.', '#6a5b9c'),
                ('CORRECTIF', 'Correctif', 'Remise en service après une panne ou une anomalie.', '#a7473f'),
                ('AMELIORATIF', 'Amélioratif', 'Modification destinée à améliorer la fiabilité ou la performance.', '#9a7b3f')
            ) AS v(code, libelle, description, couleur)
            WHERE NOT EXISTS (SELECT 1 FROM maintenance.typologie_maintenance t WHERE t.code = v.code)
        SQL);

        // 4. Référentiel de menus : modules principaux et pages sensibles.
        $this->addSql(<<<'SQL'
            INSERT INTO menu (id, nom_menu, icon_menu, parent_menu, classname_menu, parent_m_id, ordre, actif, description)
            SELECT gen_random_uuid(), v.nom, v.icone, NULL, v.route, NULL, v.ordre, TRUE, v.description
            FROM (VALUES
                ('Parc machines', 'factory', 'parc_machines', 10, 'Sites, ateliers, machines, organes et documentation'),
                ('Maintenance', 'wrench', 'gmao_dashboard', 20, 'Pilotage et dossiers de maintenance'),
                ('Droits d’accès', 'shield-check', 'admin_permissions', 90, 'Matrice des droits et référentiel des menus')
            ) AS v(nom, icone, route, ordre, description)
            WHERE NOT EXISTS (SELECT 1 FROM menu m WHERE m.classname_menu = v.route)
        SQL);

        foreach ([
            ['Sites et ateliers', 'network', 'parc_machines_sites', 'parc_machines', 11, 'Créer et organiser les sites et ateliers'],
            ['Fiche machine', 'cog', 'parc_machines_detail', 'parc_machines', 12, 'Fiche technique, organes, PDR, documents et typologies'],
            ['Étiquettes machines', 'qr-code', 'parc_machines_etiquette', 'parc_machines', 13, 'Codification et impression des étiquettes QR'],
            ['Dossiers d’intervention', 'clipboard-list', 'gmao_dossiers', 'gmao_dashboard', 21, 'Demandes et ordres de travail'],
            ['Parc équipements', 'cog', 'gmao_equipements', 'gmao_dashboard', 22, 'Équipements existants et QR'],
            ['Préventif', 'calendar-check', 'gmao_preventif', 'gmao_dashboard', 23, 'Plans et occurrences préventives'],
            ['Utilisateurs', 'users', 'app_users', 'admin_permissions', 91, 'Comptes et affectation aux groupes'],
            ['Référentiel des menus', 'list-tree', 'admin_permissions_menus', 'admin_permissions', 92, 'Menus, routes et pages'],
        ] as $menu) {
            $this->addSql(
                "INSERT INTO menu (id, nom_menu, icon_menu, parent_menu, classname_menu, parent_m_id, ordre, actif, description)
                 SELECT gen_random_uuid(), ?, ?, NULL, ?, p.id, ?, TRUE, ?
                 FROM menu p
                 WHERE p.classname_menu = ?
                   AND NOT EXISTS (SELECT 1 FROM menu x WHERE x.classname_menu = ?)",
                [$menu[0], $menu[1], $menu[2], $menu[4], $menu[5], $menu[3], $menu[2]]
            );
        }

        // 5. Les groupes existants conservent la consultation : aucune rupture
        //    d'exploitation à la livraison. Les écritures restent à accorder.
        $this->addSql(<<<'SQL'
            INSERT INTO permission (id, code_menu_id, code_groupe_id, peut_consulter, peut_ecrire, peut_supprimer, peut_imprimer, peut_exporter, created_at, created_by)
            SELECT gen_random_uuid(), m.id, g.id, TRUE, FALSE, FALSE, FALSE, FALSE, NOW(), 'migration'
            FROM menu m
            CROSS JOIN groupe g
            WHERE m.actif = TRUE
              AND NOT EXISTS (
                  SELECT 1 FROM permission p
                  WHERE p.code_menu_id = m.id AND p.code_groupe_id = g.id
              )
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS maintenance.machine_typologie');
        $this->addSql('DROP TABLE IF EXISTS maintenance.typologie_maintenance');
        $this->addSql('DROP TABLE IF EXISTS maintenance.machine_document');
        $this->addSql('DROP TABLE IF EXISTS maintenance.machine_organe_piece');
        $this->addSql('DROP TABLE IF EXISTS maintenance.machine_organe');
        $this->addSql('ALTER TABLE equipement DROP COLUMN IF EXISTS date_derniere_maintenance');
        $this->addSql('ALTER TABLE equipement DROP COLUMN IF EXISTS actif');
        $this->addSql('ALTER TABLE equipement DROP COLUMN IF EXISTS localisation_precise');
        $this->addSql('ALTER TABLE equipement DROP COLUMN IF EXISTS capacite');
        $this->addSql('ALTER TABLE equipement DROP COLUMN IF EXISTS puissance');
        $this->addSql('ALTER TABLE equipement DROP COLUMN IF EXISTS constructeur');
        $this->addSql('ALTER TABLE equipement DROP COLUMN IF EXISTS annee_mise_service');
        $this->addSql('ALTER TABLE equipement DROP COLUMN IF EXISTS fiche_technique');
        $this->addSql('ALTER TABLE equipement DROP COLUMN IF EXISTS photo');
        $this->addSql('ALTER TABLE equipement DROP COLUMN IF EXISTS atelier_id');
        $this->addSql('ALTER TABLE equipement DROP COLUMN IF EXISTS site_id');
        $this->addSql('DROP TABLE IF EXISTS maintenance.atelier');
        $this->addSql('DROP TABLE IF EXISTS maintenance.site');
        $this->addSql('ALTER TABLE permission DROP COLUMN IF EXISTS peut_exporter');
        $this->addSql('ALTER TABLE permission DROP COLUMN IF EXISTS peut_imprimer');
        $this->addSql('ALTER TABLE permission DROP COLUMN IF EXISTS peut_supprimer');
        $this->addSql('ALTER TABLE permission DROP COLUMN IF EXISTS peut_ecrire');
        $this->addSql('ALTER TABLE permission DROP COLUMN IF EXISTS peut_consulter');
        $this->addSql('ALTER TABLE menu DROP COLUMN IF EXISTS description');
        $this->addSql('ALTER TABLE menu DROP COLUMN IF EXISTS actif');
        $this->addSql('ALTER TABLE menu DROP COLUMN IF EXISTS ordre');
    }
}
