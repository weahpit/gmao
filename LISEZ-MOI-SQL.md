# CITRAC — Correctif PostgreSQL et mise à niveau V70–V74

## Pourquoi votre requête échoue
La fonction `production.journaliser_ot_lot_v70()` de la migration V70 déclare une variable appelée `dossier`. Dans `SELECT numero_ot FROM logistique.dossier WHERE id=dossier`, PostgreSQL ne peut pas distinguer cette variable de la colonne `dossier` de votre table. Il s’agit d’une erreur dans la fonction livrée, pas d’une table manquante.

Le correctif utilise des variables préfixées (`v_dossier_id`, `v_lot_id`, `v_numero_ot`) et un alias de table :

```sql
SELECT d.numero_ot INTO v_numero_ot
FROM logistique.dossier AS d
WHERE d.id = v_dossier_id;
```

Les deux occurrences ont été corrigées, pour les associations, retraits et changements de liens OT. `CREATE OR REPLACE FUNCTION` conserve la signature et les déclencheurs déjà installés. Aucune désactivation de journalisation, aucune suppression de journal, aucune modification globale de `plpgsql.variable_conflict`.

## 1. Débloquer immédiatement l'erreur
1. Sauvegarder la base. Tester sur une copie et prévoir une fenêtre sans écritures applicatives.
2. Ouvrir **01_CORRIGER_ERREUR_DOSSIER.sql** dans pgAdmin → Query Tool, connecté à la base réelle de CITRAC.
3. Exécuter **tout le fichier**, de `BEGIN` à `COMMIT` ; ne pas exécuter une fonction par morceaux.
4. La dernière requête affiche la nouvelle définition. Vérifier `WHERE d.id = v_dossier_id` aux deux endroits.
5. Réessayer l'opération qui échouait et vérifier les événements dans l'historique du lot.

Si la fenêtre SQL est déjà dans une transaction en erreur, exécuter `ROLLBACK;` avant de lancer le fichier. Si le script échoue, ne pas continuer à exécuter des fragments : annuler la transaction et transmettre le message exact.

Ce premier fichier est suffisant pour votre erreur actuelle si la V70 est déjà installée. Il ne faut **pas rejouer toute la migration V70** : elle contient des CREATE/ALTER non répétables.

En ligne de commande, sans afficher votre mot de passe :

```powershell
psql -h VOTRE_SERVEUR -U VOTRE_UTILISATEUR -d VOTRE_BASE -W -v ON_ERROR_STOP=1 -f "01_CORRIGER_ERREUR_DOSSIER.sql"
```

Le mot de passe est saisi à l'invite. Ne pas ajouter `--single-transaction` : les fichiers contiennent déjà leur transaction.

## 2. Mise à niveau cumulative connue : V70, V72 et V74
Le fichier **02_MISE_A_NIVEAU_V70_V74.sql** contient les `CREATE`, `ALTER`, index, clés étrangères, contrôles et fonctions nécessaires aux trois évolutions récentes, ainsi que le correctif de la fonction ambiguë. Il remplace l'étape 1 si vous devez aussi ajouter les structures de ces versions.

Périmètre exact :
- V70 : code d'accès des réunions, limitation des essais, parent de scission, journal des lots et déclencheurs des liens OT ;
- V72 : site de déchargement, booléen refoulé et index ;
- V74 : campagnes mère/principale/intermédiaire, campagne courante unique, rattachement nullable des lots/dossiers et index.

Il nécessite la base métier antérieure et les tables `public.reunion`, `public.stock_dechargement_cacao`, `production.lot`, `logistique.dossier`, avec les identifiants UUID et la table de liaison Lot/OT définie par ses clés étrangères. Si un prérequis manque, il s'arrête et la transaction est annulée. Il ne crée pas une fausse table métier incomplète pour masquer l'erreur.

Les créations/colonnes/index déjà présents sont conservés lorsqu'ils sont compatibles. Des contrôles arrêtent le script en cas de types incompatibles, clés étrangères incohérentes, déclencheurs désactivés/incompatibles ou index uniques critiques incorrects. Il n'effectue pas de conversion forcée des données. Cette protection n'est pas une comparaison exhaustive du schéma : le diagnostic complet reste nécessaire si votre base diverge des migrations de référence.

Les codes de réunion déjà renseignés ne sont pas régénérés. Seuls les codes absents sont créés. Les anciens journaux ne sont pas réinitialisés. Un état INITIALISATION des lots n'est enregistré que si la table du journal vient d'être créée ; il s'agit de l'état présent, pas d'une reconstitution des anciennes modifications.

Aucun dossier/lot ancien n'est affecté automatiquement à une campagne, aucune campagne de démonstration n'est insérée, aucun statut refoulé renseigné n'est réécrit. Des NULL existants dans une colonne refoulé déjà créée sont refusés, pas transformés arbitrairement en Non. Les périodes/contraintes invalides et doublons exigent une correction explicite.

Le script prend les tables non qualifiées des migrations comme appartenant à `public`. Si votre installation les a placées dans un autre schéma, ne remplacer pas les noms au hasard : transmettre le diagnostic pour une adaptation ciblée.

Exécution : même méthode que pour le fichier 01, en exécutant tout le fichier 02 ; ou :

```powershell
psql -h VOTRE_SERVEUR -U VOTRE_UTILISATEUR -d VOTRE_BASE -W -v ON_ERROR_STOP=1 -f "02_MISE_A_NIVEAU_V70_V74.sql"
```

Le fichier prend des verrous et peut vérifier des tables volumineuses : réserver une fenêtre de maintenance. Les limites d'attente/durée font échouer proprement le script si nécessaire ; ne les enlever pas pour forcer une mise en production bloquée.

## 3. Ce fichier n'est pas « tout le schéma du projet »
Votre projet comporte aussi maintenance/GMAO, RH, messagerie, stocks, informatique, etc. Les migrations antérieures comprennent des branches SQL et des décisions dépendant de la base installée. La configuration complète, le suivi réel des migrations et le schéma PostgreSQL actuel ne sont pas disponibles ici.

Par conséquent, le fichier 02 couvre les évolutions indiquées, **pas une installation complète ni la synchronisation de tous les modules**. Concaténer les anciennes migrations et les rejouer peut créer des doublons, réécrire des données ou échouer sur des tables déjà présentes. Les corrections de mapping PHP de la V73 restent nécessaires ; du SQL seul ne corrige pas une relation Doctrine `mappedBy`/`inversedBy` incorrecte.

Pour préparer un SQL global adapté à **votre base**, transmettre :

### A. La comparaison Doctrine, depuis la racine du projet

```powershell
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:list --env=prod
php bin/console doctrine:schema:validate --skip-sync --env=prod
php bin/console doctrine:schema:update --dump-sql --env=prod
```

`--dump-sql` affiche les différences, sans les appliquer. **Ne pas utiliser `--force` et ne pas exécuter automatiquement les propositions de DROP/ALTER.** Le comparateur Doctrine ne remplace pas la vérification des fonctions/déclencheurs PostgreSQL.

### B. Le diagnostic PostgreSQL en lecture seule
Exécuter **03_DIAGNOSTIC_SCHEMA_LECTURE_SEULE.sql** et exporter les résultats. Il fournit les tables, colonnes, index, contraintes, déclencheurs et la fonction concernée, sans lire les lignes métier. Masquer si nécessaire les noms techniques du serveur/base ; aucun mot de passe ni fichier `.env` n'est nécessaire.

Une autre possibilité est un export de structure uniquement :

```powershell
pg_dump -h VOTRE_SERVEUR -U VOTRE_UTILISATEUR -d VOTRE_BASE -W --schema-only --no-owner --no-privileges -f "schema_actuel.sql"
```

L'export décrit le schéma, pas les données de vos tables. Il peut contenir des commentaires et noms techniques : relire avant partage. Avec ces éléments, on peut établir un script global ciblé, en distinguant créations manquantes, modifications nécessaires et objets à conserver.

## 4. Ne pas désynchroniser le suivi des migrations Doctrine
Les fichiers SQL ne modifient pas automatiquement la table des versions Doctrine.

- Après le fichier 01 seul : ne pas ajouter une version de migration fictive ; la V70 était déjà installée et sa fonction est corrigée directement.
- Après le fichier 02 : vérifier les structures et les résultats, puis `doctrine:migrations:status` / `list`. Si les versions V70/V72/V74 ne sont pas enregistrées mais que leur contenu complet a été appliqué avec succès et vérifié, les marquer exécutées sans rejouer leur SQL.

Uniquement pour les versions **absentes du suivi** et **dont les changements ont été vérifiés** :

```powershell
php bin/console doctrine:migrations:version 'DoctrineMigrations\Version20261202170000' --add --env=prod
php bin/console doctrine:migrations:version 'DoctrineMigrations\Version20261203120000' --add --env=prod
php bin/console doctrine:migrations:version 'DoctrineMigrations\Version20261203180000' --add --env=prod
```

Ne pas lancer ces commandes si le script a échoué, ni marquer toutes les migrations du projet comme exécutées. Ne pas utiliser `--all`. Un retour arrière par DROP serait destructeur : conserver les sauvegardes et planifier une restauration si nécessaire.

## 5. Recette après exécution
- Réessayer la création/association OT qui échouait.
- Tester association puis retrait d'un lot et vérifier les événements OT_AJOUTE/OT_RETIRE.
- Créer/modifier un lot et vérifier le journal.
- Vérifier les anciens événements, scissions et associations : ils doivent être conservés.
- Si le fichier 02 a été utilisé : vérifier les réunions, les sites/refoulés et les campagnes ; créer/activer une campagne depuis l'écran administrateur, pas par une donnée fictive SQL.
- Relancer `php bin/console doctrine:schema:validate --env=prod` et analyser toute différence restante séparément.

## 6. Vérifications réalisées ici
Les trois fichiers ont été analysés par un parseur PostgreSQL : syntaxe SQL et corps PL/pgSQL (fonctions et blocs DO). Les deux références ambiguës sont remplacées ; les signatures/arguments de déclencheurs sont conservés. Les fichiers sont transactionnels et ne contiennent pas de suppression de tables ni de lignes métier.

**Aucun serveur PostgreSQL ni votre application Symfony n'a été exécuté ici.** La compilation réelle, les permissions, les verrous, les données existantes et les résultats métier doivent être testés sur votre copie de base avant production. Une validation syntaxique ne prouve pas que le schéma global est synchronisé.
