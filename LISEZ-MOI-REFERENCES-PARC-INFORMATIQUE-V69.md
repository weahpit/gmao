# V69 — Références et parc informatique

## Base de livraison et conservation
Cette livraison est construite exclusivement à partir du ZIP actualisé transmis dans cette demande. Tous ses fichiers sont conservés ; seules les modifications inventoriées dans `docs/INVENTAIRE-V69.json` sont appliquées. Aucun fichier absent du ZIP n’est supprimé de votre installation.

Le ZIP fourni contient `src/`, `templates/` et `public/`, mais pas `composer.json`, `bin/console`, `config/`, les dépendances ni votre configuration locale. Ce livrable est donc une **mise à jour à fusionner**, et non une installation autonome. Conservez votre projet complet, ses bibliothèques et sa configuration. Les anciens ajouts non présents dans ce ZIP actualisé (notamment le module Palettes/Sacherie V68) ne sont pas réinjectés depuis une ancienne archive, pour éviter d’écraser vos travaux.

## 1. Modification et suppression des références
Accès : menu **Administration des références**, ou **Références → Modifier / supprimer les références**.

Le catalogue existant couvre les références générales, équipements, organisations, logistique, maintenance, production, stocks et critères RH (48 types). La recherche et la pagination restent disponibles.
- Modification des champs et des relations simples compatibles avec le catalogue.
- Clés techniques et quantités de stock exclues de la modification générique. Les stocks se corrigent dans leurs opérations métier, pas dans les références.
- Suppression par POST uniquement, jeton CSRF et case de confirmation obligatoire.
- Réservé à `ROLE_ADMIN`, y compris pour un accès direct à l’URL.
- Vérification des clés étrangères PostgreSQL, y compris les liens CASCADE/SET NULL, et complément sur les associations Doctrine ; verrouillage de la ligne pendant le contrôle.
- Aucune cascade ORM, aucun transfert automatique des données liées. Une référence utilisée est refusée avec l’indication de sa dépendance.
- Modification et suppression tracées dans les journaux serveur ; les erreurs techniques détaillées ne sont pas affichées aux utilisateurs.

Les anciennes suppressions AJAX des références générales et de maintenance sont neutralisées (GET/POST sans écriture, administrateur, réponse indiquant le nouvel écran). Les créations et les autres opérations de ces API sont conservées. Les actions métier de suppression/transfert déjà existantes dans d’autres modules, par exemple la réaffectation des rubriques de stock, ne sont pas remplacées : utilisez la nouvelle administration pour la suppression conservatrice sans transfert.

Le contrôle garantit les associations déclarées en BDD/Doctrine. Si votre installation conserve des identifiants libres dans du texte, du JSON ou un système externe sans relation déclarée, vérifiez ces usages avant suppression. Les dossiers, transactions et historiques ne font pas partie du catalogue des références.

## 2. Module de gestion du parc informatique
Accès : **Parc informatique** dans la navigation générale et dans les onglets du GMAO.

### Fonctionnalités
- Tableau de bord : matériels disponibles, affectés, en maintenance et réformés ; valeur d’acquisition renseignée ; garanties et licences à surveiller.
- Inventaire réel, recherche et filtres catégorie/état ; export CSV des résultats filtrés, sans limite à la page affichée.
- Fiches : numéro d’inventaire unique (20 caractères), désignation, modèle, catégorie, série unique si renseignée, service, localisation, caractéristiques, achat, coût FCFA et garantie.
- Catégories : postes fixes, portables, serveurs, imprimantes, réseau, onduleurs, téléphones/tablettes, périphériques et autres.
- Rattachement d’un équipement GMAO existant, ou création d’un nouvel équipement. Un seul profil informatique par équipement. L’identité et les stocks d’un équipement préexistant ne sont pas modifiés par le rattachement.
- Affectation à un utilisateur réel et à un service ; une seule affectation active par matériel. Restitution avec motif et nouvelle localisation. Historique des bénéficiaires, services, lieux et dates conservé.
- Modification d’une fiche uniquement sans affectation active et hors réforme ; restituer avant de corriger son identité/localisation.
- Réforme définitive : historique conservé, fiche verrouillée. Affectation active, installations de licences et interventions ouvertes bloquent la réforme. Les nouvelles interventions sur un équipement informatique réformé sont refusées en BDD.
- Licences : référence contractuelle, logiciel, éditeur, places, expiration et notes. Installation/retrait sur un matériel, quota contrôlé sous verrou et en BDD, refus des licences expirées. Une réduction du quota en dessous des installations actives est refusée.
- Journal paginé et immuable des opérations sur les matériels. Pas de suppression physique des matériels, affectations ou installations : restitution, retrait de licence et réforme préservent la traçabilité.
- Liaison au GMAO existant : fiche équipement, création d’une demande préremplie et affichage des 20 dernières interventions liées. Le circuit de validation et les stocks industriels ne sont pas remplacés.
- Aucun matériel, utilisateur ni licence fictif ajouté. Aucune découverte réseau automatique, aucun agent installé sur les postes et aucune clé d’activation/mot de passe stocké.

### Droits
| Profil | Parc | Écritures parc |
|---|---|---|
| `ROLE_ADMIN` | Lecture | Oui |
| `ROLE_DG` | Lecture | Oui |
| `ROLE_RESPONSABLE_MAINTENANCE` | Lecture | Oui |
| `ROLE_TECHNICIAN` | Lecture | Non |
| `ROLE_RESPONSABLE_INFORMATIQUE` (optionnel) | Lecture | Oui |
| `ROLE_TECHNICIEN_INFORMATIQUE` (optionnel) | Lecture | Non |
| Autres profils | Refus | Refus |

Les deux rôles informatiques sont optionnels et ne sont attribués automatiquement à aucun compte. Les droits GMAO existants restent distincts : pour gérer/valider les interventions, utilisez les profils maintenance existants. Un profil informatique seul peut créer une demande et consulter ses propres demandes, sans obtenir des droits sur tous les dossiers industriels. L’accès aux détails des autres dossiers reste contrôlé par le GMAO.

## 3. Mise à jour de votre installation
1. Sauvegardez la base PostgreSQL et le projet complet. Testez d’abord sur une copie de recette.
2. Fusionnez les fichiers de l’archive avec votre projet, **sans supprimer les fichiers absents de l’archive**. Conservez `.env.local`, les configurations, les fichiers privés et les contenus de `public/` non fournis.
3. Avec votre installation PHP/Composer existante, exécutez depuis la racine du projet :

```bash
composer install
php bin/console cache:clear --env=prod
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:list --env=prod
```

Vérifiez que `DoctrineMigrations\Version20261202140000` est détectée. La migration se trouve dans `src/Migrations/`, namespace `DoctrineMigrations`. Si elle n’est pas listée, contrôlez le mapping existant dans `config/packages/doctrine_migrations.yaml` :

```yaml
doctrine_migrations:
    migrations_paths:
        DoctrineMigrations: '%kernel.project_dir%/src/Migrations'
```

Ne remplacez pas les autres paramètres de ce fichier. Contrôlez aussi que l’auto-découverte des entités couvre `src/Entity/`, que les contrôleurs à attributs et les services de `src/` sont chargés par votre configuration existante.

La migration V69 exige `equipement`, `services`, `user` et `maintenance.gmao_dossier`. Appliquez les migrations manquantes existantes, dont V6 `Version20261130120000`, avant V69. Ne créez pas une seule table à la main.

```bash
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261202140000' --up --dry-run --env=prod
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261202140000' --up --env=prod
php bin/console app:informatique:etat --env=prod
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates/informatique templates/references templates/gmao --env=prod
php bin/console debug:router --env=prod
php bin/console doctrine:schema:validate --env=prod
php tests/Informatique/controle_v69.php
```

Ne pas utiliser `doctrine:schema:update --force`. La migration ajoute cinq tables dans le schéma maintenance, les clés étrangères, index et protections métier ; aucune table existante n’est recréée. Le retour arrière destructif est volontairement interdit ; revenir à une sauvegarde validée si nécessaire. Les écrans IT affichent une page d’installation explicite (HTTP 503) lorsque leurs tables sont absentes.

Après mise à jour : Ctrl+F5. Vérifiez les nouvelles routes `parc_it_*`, `references_edition_supprimer` et la commande de diagnostic.

## 4. Recette indispensable sur PostgreSQL
### Références
- Créer une marque de test inutilisée avec l’écran existant ; la modifier puis la supprimer via l’administration, après confirmation.
- Vérifier le refus sans CSRF, sans confirmation, par GET et avec un profil non administrateur.
- Tenter de supprimer une marque/service/équipement utilisé : refus, dépendances inchangées.
- Vérifier les références liées via FK CASCADE/SET NULL et les associations Doctrine.
- Tester une valeur trop longue, date invalide et doublon : refus sans écriture partielle.
- Vérifier que les quantités de stock ne sont pas éditables par le formulaire générique.

### Parc
- Créer un matériel et rattacher un équipement existant ; vérifier les équipements, stocks et dossiers déjà présents inchangés.
- Tester inventaire/série en doublon, garantie antérieure à l’achat et coût invalide.
- Affecter puis restituer ; tester deux affectations simultanées du même matériel : une seule doit réussir.
- Vérifier la consultation sans formulaire POST pour un technicien ; tentative d’écriture directe refusée.
- Créer une licence de 1 place ; installer sur un matériel puis tenter sur un second, y compris simultanément : quota respecté. Désinstaller puis réinstaller.
- Refuser licence expirée, réduction abusive du quota, installation étrangère et action sur matériel réformé.
- Créer une intervention GMAO liée ; suivre le circuit maintenance et vérifier le blocage de réforme tant qu’elle est ouverte.
- Réformer après restitution/retrait des licences/clôture ; fiche verrouillée et historique intact.
- Comparer export CSV et filtres, y compris plus de 25 matériels et textes commençant par `=`, `+`, `-` ou `@` (neutralisés pour Excel).
- Vérifier affichage desktop/mobile, navigation et messages d’erreur ; consulter `var/log/` pour les références techniques.

## 5. Vérifications réalisées et limites
Vérifications réalisées ici : comparaison des fichiers avec le ZIP transmis, analyse syntaxique statique des PHP nouveaux/modifiés, cohérence des noms de colonnes/relations avec la migration, 15 rendus HTML de recette et 30 contrôles navigateur à 1440/420 px (droits visibles, formulaires CSRF, tableaux, absence de débordement global et échappement des textes).

**PHP, Composer, Symfony et PostgreSQL n’ont pas été exécutés ici.** Les rendus de recette utilisent un contexte de test et ne valident pas le moteur Twig PHP ni le fonctionnement du serveur. Le script PHP de contrôle est fourni pour exécution locale, mais son succès n’est pas annoncé sans exécution. La migration, les contraintes, les transactions concurrentes, les rôles HTTP et la compatibilité exacte de vos versions doivent être validés dans votre environnement avant production.
