# CITRAC GMAO — V72

## Périmètre
Cette archive reprend les fichiers de la V71 et conserve ses évolutions, notamment les six pages de références logistiques, le classement descendant des OT et les couleurs des actions de dossier. Aucun fichier de la V71 n’a été retiré. Les changements V72 concernent uniquement l’apparence des références et la saisie/consultation des déchargements, avec un contrôle des camions refoulés lors de la création des ordres d’usinage.

Il s’agit d’une mise à jour à fusionner avec votre installation, **pas d’une installation Symfony complète**. Les fichiers absents du ZIP doivent rester en place.

## 1. Références : contrôles SM et couleurs bleu/vert/rouge
Pages concernées : Clients, Navires, Pays, Banques, Transitaires et Compagnies de navigation.

- Boutons, recherche et champs de formulaire compacts (classes Bootstrap SM et styles locaux, environ 31 px pour les champs simples et les boutons).
- Bleu : navigation, recherche, modification et éléments actifs.
- Vert : création/enregistrement.
- Rouge : suppression et confirmation.
- Libellés lisibles, contour de focus, recherche, pagination et contrôle de suppression conservés.
- Palette limitée aux pages de références logistiques : le thème des autres modules et les boutons de dossier de la V71 ne sont pas remplacés.

## 2. Déchargements de camions
### Site de déchargement
Le formulaire de création et le formulaire de modification proposent :
- IPSC ;
- CITRAC ;
- UPACI ;
- les autres sites déjà enregistrés ;
- « Autre site… », avec un champ pour saisir son nom.

Un autre site enregistré apparaît dans les prochains formulaires. Le nom est normalisé en majuscules et limité à 50 caractères. Le site de déchargement est obligatoire lors d’une création ou correction manuelle.

Le champ historique **Site du bon** reste distinct et n’est pas réinterprété. Le nouveau champ est stocké dans `site_dechargement`. Les anciennes lignes n’ont pas de site physique déduit automatiquement : elles affichent « À compléter » jusqu’à leur correction.

### Refoulé
Un choix **Non / Oui — camion refoulé** enregistre un vrai booléen en base.

- Le choix initial est Non.
- La liste des déchargements et la fiche de traçabilité affichent le site de déchargement et Refoulé.
- Les camions marqués refoulés ne sont plus proposés pour un nouvel **ordre d’usinage**.
- Le serveur refuse également une demande de création d’ordre contenant un camion refoulé, même si son identifiant est envoyé directement. La demande est alors arrêtée, sans créer un ordre partiel avec les seuls autres camions.
- Un camion déjà associé à des lots ou à un ordre d’usinage ne peut pas être marqué refoulé tant que ces associations restent présentes.
- Le statut historique libre et les observations ne sont pas remplacés par ce booléen.
- Les poids saisis ne sont pas mis à zéro et les cumuls de consultation continuent à porter sur les bons enregistrés : ces cumuls ne constituent pas un nouveau calcul de stock physique disponible.

**À vérifier après migration :** les anciens bons auront Refoulé = Non, y compris ceux dont une observation ancienne contient le mot « refoulé ». Aucun classement automatique n’est fait à partir du texte. Corrigez les anciens camions réellement refoulés avant de les utiliser dans de nouveaux ordres.

### Nouveau déchargement manuel
Un administrateur peut ouvrir **Nouveau déchargement** depuis le menu, la liste des déchargements ou la page d’import.

URL : `/Stock/Dechargements/nouveau`

La saisie manuelle ne nécessite pas de fichier Excel/CSV. Elle réutilise les données de l’entité existante et le formulaire de correction. Les éléments suivants sont obligatoires :
- code du bon, unique dans la base ;
- date de déchargement ;
- site de déchargement ;
- poids net strictement supérieur à zéro.

Les dates sont vérifiées ; une date de déchargement antérieure à la date du bon est refusée. Les sacs doivent être un entier positif ou nul ; les poids/PNP doivent être des nombres positifs ou nuls, avec l’exigence supplémentaire d’un poids net > 0. Les longueurs des champs sont contrôlées. Le choix Refoulé ne dispense pas de ces contrôles.

La création est enregistrée avec la provenance `SAISIE`, la date et l’auteur. Création et modification restent réservées à `ROLE_ADMIN` côté serveur et protégées par des jetons CSRF. Une erreur de validation conserve la saisie ; les échecs d’enregistrement sont journalisés.

### Import conservé
Le service d’import n’a pas été modifié. Le format officiel reste utilisable. L’import ne renseigne pas automatiquement les deux nouveaux champs et ne remplace pas un site de déchargement/choix Refoulé déjà saisi. Pour une nouvelle ligne importée, le site reste à compléter et Refoulé prend la valeur initiale Non.

## 3. Installation et migration PostgreSQL
1. Sauvegarder les fichiers et la base. Tester d’abord sur une copie de votre installation.
2. Fusionner l’archive avec le projet, sans effacer les fichiers existants absents du ZIP. Conserver `.env.local`, `config/`, `bin/`, `vendor/`, les bibliothèques et les fichiers utilisateurs de `public/`.
3. Si les évolutions précédentes ne sont pas installées, suivre leurs notices avant la V72.
4. Vérifier que `config/packages/doctrine_migrations.yaml` déclare le dossier des migrations de cette archive :

```yaml
doctrine_migrations:
    migrations_paths:
        'DoctrineMigrations': '%kernel.project_dir%/src/Migrations'
```

Fusionner cette entrée avec votre configuration existante ; ne pas supprimer les autres chemins de migrations.

5. Vérifier les migrations détectées et l’état de la base, depuis la racine du projet :

```bash
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:list --env=prod
```

La version **DoctrineMigrations\Version20261203120000** doit apparaître. La table `stock_dechargement_cacao` doit déjà exister. Si elle n’existe pas, appliquer les migrations antérieures nécessaires avant la V72.

6. Si la V72 n’est pas encore exécutée, vérifier puis appliquer cette version :

```bash
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261203120000' --up --dry-run --env=prod
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261203120000' --up --env=prod
```

La migration ajoute :
- `site_dechargement VARCHAR(50)`, nullable ;
- `refoule BOOLEAN NOT NULL DEFAULT FALSE` ;
- deux index correspondant à ces champs.

Elle ne supprime aucune ancienne colonne ni aucun bon. Ne pas l’exécuter une seconde fois si elle est déjà marquée exécutée. Son retour arrière automatique est volontairement refusé pour éviter de perdre les sites et les choix Refoulé ; un retour arrière exige une stratégie de restauration de sauvegarde. **Ne pas utiliser `doctrine:schema:update --force`.**

7. Vérifier l’application :

```bash
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates/dechargement_cacao templates/stock/tracabilite_dechargement.html.twig templates/logistique/references templates/base.html.twig --env=prod
php bin/console debug:router --env=prod
php bin/console doctrine:schema:validate --env=prod
```

Vérifier notamment la route `app_dechargement_cacao_nouveau`. Rafraîchir le navigateur avec Ctrl+F5.

## 4. Recette locale indispensable avant production
- Ouvrir les six références : champs/boutons SM, palette bleu/vert/rouge, recherche, création, correction et confirmation de suppression.
- Vérifier que les autres modules gardent leur thème et que les boutons/classement des OT restent ceux de la V71.
- Créer un bon manuel sur IPSC, CITRAC puis UPACI ; vérifier la liste et la fiche.
- Choisir « Autre site… », saisir un nom, enregistrer puis ouvrir un nouveau formulaire : le site doit y être proposé.
- Essayer un code dupliqué, un site absent, une date invalide, un poids net nul/négatif et des sacs décimaux : refus, sans perte de la saisie.
- Enregistrer Refoulé = Oui sur un camion non lié : statut visible, camion absent du choix des ordres d’usinage.
- Tenter une demande d’ordre avec ce camion : refus, sans ordre créé.
- Tenter de marquer refoulé un camion associé à des lots ou à un ordre : refus.
- Réimporter un bon corrigé : les nouveaux champs saisis manuellement doivent rester inchangés.
- Avec un utilisateur non administrateur : consultation possible selon les permissions existantes, mais aucun accès serveur à la création/correction.
- Vérifier les anciens bons (« À compléter », Refoulé = Non) et corriger les anciens cas refoulés.
- Vérifier ordinateur/mobile et les défilements locaux des grands tableaux.

## 5. Contrôles effectués et limites
- Analyse statique des **478 fichiers PHP**, sans erreur de syntaxe détectée.
- Aucun fichier de la V71 retiré ; service d’import inchangé.
- Correspondance vérifiée entre les noms des colonnes/index de l’entité et de la migration.
- Compilation Twig.js des vues modifiées, avec 24 rendus des références, deux rendus OT, un rendu du sous-menu et neuf rendus des déchargements : création, correction, site personnalisé, refoulé, erreurs, consultation, fiche et lecture seule.
- Contrôles dans un navigateur sur ces rendus : taille compacte des six références, couleurs, confirmation, valeurs conservées, options de sites/Refoulé, champs obligatoires, colonnes et absence de boutons d’écriture en lecture seule ; non-régression du tri et des couleurs OT V71.
- Sept aperçus examinés, notamment références et création de déchargement sur ordinateur/mobile : pas de contenu manquant, chevauchement ou débordement de page détecté. Les grands tableaux défilent localement.

Les rendus utilisent des données de recette et un cadre HTML simplifié, pas votre application connectée. **PHP/Symfony et PostgreSQL ne sont pas disponibles ici : aucune migration, écriture réelle ni vérification d’autorisation Symfony n’a été exécutée.** La validation du cadre complet, de la base et du comportement métier reste à réaliser sur votre installation avant mise en production.
