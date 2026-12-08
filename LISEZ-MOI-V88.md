# CITRAC GMAO — V88 (base V85 actualisée)

Cette version ne contient **aucune migration de base de données** : elle s'installe par remplacement des fichiers.

> Mise à jour V88.1 : la règle de chargement décrite ci-dessous est remplacée par LISEZ-MOI-V88.1.md. Aucun chargement automatique sur les scripts de fond.

## 1. Sauvegarde obligatoire

1. Sauvegardez la base PostgreSQL et le dossier du projet.
2. L’archive est cumulative pour les dossiers `src/` et `templates/` fournis (741 fichiers d’origine conservés sauf les 12 modifiés), avec les nouveaux fichiers V88. Elle ne contient pas vos images, polices, bibliothèques, configurations ni dépendances absentes du ZIP fourni.
3. Ne remplacez jamais tout `public/` par un dossier partiel : copiez uniquement les fichiers listés ci-dessous.

## 2. Fichiers livrés

### Modifiés (12)

- `src/Repository/Rh/EmployeRepository.php` : recherche des employés insensible à la casse.
- `src/Controller/Stock/InventairesController.php` : calculs d'inventaire corrigés, contrôle d'accès PDR, date valide, écarts, détails imprimables.
- `src/Controller/Api/stock/ApiMouvementsStockController.php` : enregistre la quantité physique des nouveaux mouvements.
- `src/Controller/Api/stock/ApiGestionMouvementsStockController.php` : utilise la quantité physique, pas le montant financier.
- `src/Controller/Informatique/PlanParcController.php` : bénéficiaires actifs par local, sans requête répétée.
- `templates/informatique/plan.html.twig` : locaux verts/bleus, légende, noms dans les rectangles, popup.
- `templates/informatique/layout.html.twig` : feuille du plan.
- `templates/inventaires/index.html.twig` : page d'inventaire entièrement revue.
- `templates/base.html.twig` : indicateur de chargement global.
- `templates/components/_pagination.html.twig` : pagination courte (1 2 3 … 12 13 14).
- `templates/mouvements_stock/entree.html.twig` et `sortie.html.twig` : pagination compactée côté interface.

### Ajoutés (8)

- `src/Service/Stock/CalculInventairePdr.php` : règles de calcul uniques et testables.

- `public/css/citrac/v88-interface.css`, `public/js/citrac/v88-interface.js` : chargement, info-bulles, pagination.
- `public/css/citrac/v88-inventaire.css`, `public/js/citrac/v88-inventaire.js` : page d'inventaire.
- `public/css/citrac/v88-plan.css` : plan et popups.
- `tests/Service/Stock/CalculInventairePdrTest.php` : tests PHPUnit.
- `tests/Unit/CalculInventairePdrParityTest.php` : même contrôle sans PHPUnit.

## 3. Commandes après copie

```bash
php bin/console cache:clear
php tests/Unit/CalculInventairePdrParityTest.php
php bin/phpunit tests/Service/Stock/CalculInventairePdrTest.php
```

Copiez les 5 fichiers CSS/JS dans le dossier public correspondant, puis videz le cache du navigateur (Ctrl+F5).

## 4. Choix de calcul de l'inventaire — à valider

Règle appliquée, à la date choisie, pour chaque article :

- Quantité d'un mouvement = **quantité physique** (`qte`) ;
- si absente : écart `stock_apres − stock_avant` ;
- en dernier recours : ancienne `value` (montants possibles), signalée à l'écran ;
- date = date d'opération, sinon date de création ;
- quantité à la date = entrées − sorties jusqu'à cette date incluse ;
- quantité négative affichée, jamais masquée par un zéro.

Point à confirmer : **le stock d'ouverture**. S'il a été saisi sans mouvement d'entrée, il n'est pas inclus dans ce calcul (aucune donnée fiable ne permet de le dater). Deux options : saisir un mouvement d'ouverture, ou valider une règle d'ouverture explicite. Après vérification des historiques, faire valider cette règle par le responsable de stock.

Autre point : les très anciens mouvements enregistrés seulement sur le type d'article sont rattachés **uniquement** si ce type correspond à un seul article, sinon ils sont comptés comme « non répartis » et signalés. Aucun mouvement n'est dupliqué.

Le stock enregistré n'est jamais corrigé automatiquement : à la date du jour, un écart est affiché pour vérification.

## 5. Plan CITRAC

- Vert : local avec au moins un matériel ; bleu : local sans matériel ; légende affichée.
- Le nom du local est écrit dans le rectangle (taille adaptée). Un compteur apparaît si la place le permet.
- Survol ou focus clavier : popup avec nom, secteur, nombre de matériels et bénéficiaires (affectations en cours).
- Les bénéficiaires proviennent des affectations non terminées. Un local sans affectation affiche « Aucune affectation en cours renseignée ».
- Les matériels sans localisation sur plan ne sont pas rattachés d'office.

## 6. Ce qui a été vérifié ici

- Syntaxe des 8 fichiers PHP : validée par un analyseur JavaScript, **pas par PHP natif** (PHP absent de cet environnement).
- 28 cas de pagination rendus avec un moteur Twig de contrôle.
- 24 essais navigateur automatisés sur données simulées : couleurs, popups, clavier, échappement HTML, alertes jaune/rouge, quantités négatives, filtres, pagination, mobile, indicateur de chargement, absence d'erreur JavaScript.
- Rendu visuel contrôlé sur captures (ordinateur et mobile).

## 7. Ce qui reste à vérifier sur votre installation

- Exécution réelle PHPUnit (12 méthodes de test ; contrôle sans PHPUnit : 19 assertions) et comportement PostgreSQL.
- Requête des bénéficiaires et des mouvements sur votre volume de données.
- Accès PDR (ROLE_PDR, ROLE_DG, ROLE_DL, ROLE_ADMIN, ROLE_AQ) avec vos comptes réels.
- Impression PDF des détails de mouvements.
- Indicateur de chargement sur vos écrans réels Embarquement, Production et Employés.
- Pagination réelle des pages Entrées/Sorties : le script qui génère ces tableaux n'était pas dans l'archive. La réduction est appliquée à l'affichage et doit être confirmée sur vos pages.

## 8. Sécurité

Changez le mot de passe de la messagerie communiqué précédemment. Les identifiants SMTP doivent rester dans la configuration serveur ou `.env.local`, jamais dans cette archive.

## 9. Retour arrière

Remplacez les 12 fichiers modifiés par ceux de votre sauvegarde et supprimez les 8 fichiers ajoutés. Aucun changement de base n'est à défaire.
