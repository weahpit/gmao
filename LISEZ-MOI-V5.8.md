# CITRAC GMAO — V5.8

## Installation : fusionner avec votre application actuelle

Cette livraison a été préparée depuis le **dernier `CitracGmao.zip` fourni dans cette demande**. Tous ses fichiers sont conservés ; seules les corrections listées dans `FICHIERS-MODIFIES-V5.8.txt` sont appliquées. Les anciens ZIP ne sont pas remplacés.

Votre archive contient `src/` et `templates/`, mais pas la configuration complète, Composer, les bibliothèques ni les assets publics. **Ce ZIP est une mise à jour à fusionner, pas une installation autonome.** Conservez votre `public/`, vos images, APK, fichiers déposés, `.env.local`, `vendor/` et configurations. Ne déployez pas le dossier `tests/` dans le répertoire web public.

Les trois scripts existants livrés sous `public/js/citrac/` ont été repris individuellement des correctifs précédents disponibles dans cet espace de travail et adaptés : le JavaScript public n’était pas inclus dans le dernier upload. Aucun ancien dossier PHP/Twig n’a été réintroduit. Les scripts et styles nouveaux sont également inclus.

1. Sauvegarder les fichiers et PostgreSQL, notamment la table `lg_formule_export`.
2. Fusionner les dossiers du ZIP avec ceux du projet installé, sans supprimer les fichiers absents du ZIP.
3. Vérifier votre configuration existante de migrations (`DoctrineMigrations` dans `src/Migrations`), puis exécuter depuis la vraie racine du projet :

```sh
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console cache:clear
php bin/console lint:twig templates
php bin/console lint:container
php bin/console debug:router
```

4. Recharger les pages avec **Ctrl+F5**. Les scripts ciblés portent `?v=58` pour invalider le cache.

Aucune nouvelle dépendance Composer n’est nécessaire pour ces changements. Les fonctionnalités déjà présentes dans votre dernier upload sont conservées, dont le PDF/CSV et le contrôleur API de pointages.

## 1. Consultation Stock Déchet et refonte

Les **quatre tableaux** de `templates/saisie_stock/index.html.twig` sont exclus du paginateur global par `data-pagination="off"` : récapitulatif, détail par nature, entrées et sorties. Toutes les lignes que le serveur renvoie restent visibles. Les filtres et la consultation des photos sont conservés ; la pagination des autres pages n’est pas désactivée.

## 2. Tableaux de bord

Deux causes communes ont été identifiées dans les sources :

- `OptionsGraphique` transmettait les séries métier avec `nom` et `donnees`, alors qu’ApexCharts attend `name` et `data`. La conversion est maintenant explicite, avec des valeurs numériques.
- Le script du tableau de bord exécutait le dessin dans le bloc principal **avant** le chargement d’ApexCharts en fin de gabarit. L’initialisation est maintenant placée dans le bloc tardif `javascripts` et utilise des données JSON échappées dans un attribut HTML.

Corrections complémentaires :

- **Avancement des dossiers** : les UUID envoyés à l’agrégation documentaire sont normalisés en chaînes. Le même calcul d’avancement que la liste des dossiers reste utilisé.
- **Consommation des CV** : séries accordé, octroyé et consommé maintenant compatibles avec le graphique. La consommation reste celle réellement imputée aux formules.
- **Cacao déchargé** : début de période à minuit, pour ne pas exclure les déchargements du premier jour stockés comme dates.
- **Activité des six derniers mois** : début de période à minuit également ; courriers, bons et interventions conservés.
- **Entrées et sorties PDR** : le gadget utilisait `SaisieStock/SortieStock`, c’est-à-dire le stock cacao. Il exploite désormais les vrais `MouvementEquipement`, avec la date d’opération (ou la date de création si celle-ci est absente). Type `1` = entrée, autre type = sortie, conformément au module existant. Le filtrage de famille pour les profils AQ est maintenu.

Une erreur de rendu sur une carte ne bloque plus les suivantes. Si la bibliothèque du CDN est indisponible, les cinq graphiques concernés disposent d’un **repli SVG autonome**, avec légende et tableau des valeurs consultable. Les autres graphiques circulaires ont un repli en barres ; aucun chiffre fictif n’est ajouté dans l’application. Une période sans données reste vide ou à zéro selon les résultats métier.

## 3. Embarquements : majuscules et filtre

### Majuscules

Les textes saisis dans le formulaire sont convertis réellement en majuscules, avec les accents : OT, booking, ports, BL, conteneurs, plombs, contrat AFRICAO, observations/rapport et libellés de création rapide. La conversion fonctionne aussi sur les champs de conteneurs ajoutés dynamiquement et préserve la position du curseur. Les listes sont présentées en majuscules sans modifier leurs codes techniques.

Le serveur normalise également les textes métier avant stockage : ce n’est pas seulement un effet CSS. Les UUID, dates, nombres, jetons CSRF, fichiers, noms de fichiers et JSON internes restent intacts. Les valeurs techniques existantes (`Tc20`, `oui/non`, etc.) ne sont pas altérées.

Les anciennes données en base ne sont pas converties massivement ; elles seront normalisées lors d’un nouvel enregistrement du dossier.

### Filtre des dossiers

Le gestionnaire AJAX utilise une base explicite pour les URL relatives, y compris lors des rafraîchissements et de l’interception des liens : `/logistique/embarquements` devient une URL complète valide. Il lit l’**attribut** `action`, pas la propriété DOM qui peut être masquée par un champ `name=action`. Les envois vers un autre domaine restent interdits.

## 4. Gestion des CV : volume de formule calculé

Le volume accordé du **CV de déblocage** et le volume octroyé du **contrat d’exécution** restent des plafonds métier saisis et contrôlés. Seul le volume **de la formule** change de règle.

- Création de formule : numéro, CV parent et fichier facultatif ; **aucun volume initial à saisir**, y compris en création rapide depuis l’embarquement.
- Formule non chargée : volume et consommation à `0,000 kg`.
- Une seule formule sélectionnée sur un dossier : son volume est le **cumul des poids nets chargés des lots de tous les conteneurs**, calculé automatiquement. Le champ est en lecture seule et se met à jour quand un poids change. Même si un client modifie ce champ, le serveur impose le vrai total.
- Plusieurs formules sur le dossier : la répartition entre elles reste explicite pour ne pas inventer une ventilation entre contrats. **La somme doit égaler exactement le poids net total des conteneurs.** Une répartition insuffisante ou excessive est refusée. Le dossier peut toujours être préparé sans aucune formule.
- Les calculs/contrôles serveur utilisent des grammes entiers, puis stockent les kg à trois décimales.
- Le plafond restant de chaque CV d’exécution est contrôlé dans la transaction, avec les verrous existants. Les contraintes de propriétaire, de CV de déblocage commun et d’affectation à un dossier unique restent en place.
- Modifier les poids recalcule le volume ; retirer une formule la libère et remet volume/consommation à zéro. Les poids stockés dans le suivi sont synchronisés avec les affectations calculées.

### Migration de l’historique

`Version20261130090000` aligne le champ `volume` sur le champ **`utilise` déjà enregistré**, sans supprimer les formules, fichiers, dossiers ni consommations. Elle ne reconstruit pas les ventilations historiques à partir de données incomplètes : à la prochaine sauvegarde d’un dossier, la nouvelle règle utilise son poids net détaillé. Le retour arrière est volontairement interdit, car les anciens plafonds saisis ne peuvent pas être recréés ; restaurer la sauvegarde si nécessaire.

## 5. Production : import jusqu’à 5 000 lignes

La limite passe de **500 à 5 000 lignes**, côté contrôleur et dans le message du formulaire. Un fichier de 5 001 lignes est refusé ; 5 000 est accepté par le contrôle de limite. L’en-tête n’est pas compté dans ces lignes de données.

Les validations métier, dates, poids, propriétaires/produits, doublons internes et interdiction d’écraser un lot existant restent en place. Les numéros déjà présents sont recherchés par lots de 500 pour limiter les requêtes préliminaires. Le contrôle du service avant sauvegarde reste actif. Après chaque création validée, seul le nouveau lot est détaché de l’EntityManager pour éviter l’accumulation de 5 000 objets ; les référentiels restent gérés.

L’import conserve son comportement de **rapport ligne par ligne et succès partiels** : les lignes rejetées n’annulent pas les lots déjà créés. Une interruption peut laisser des lots déjà enregistrés ; une reprise ne doit pas les écraser.

Formats réellement décodés par le lecteur : `.xlsx` et `.csv`. Un `.xls` binaire nécessite une conversion, comme avant. Taille maximale conservée : **10 Mo**. Le contrôleur demande un budget PHP de 300 secondes lorsque la fonction est disponible ; les délais du proxy, de PHP-FPM et de l’hébergeur peuvent être plus restrictifs. Pour 5 000 lignes, vérifier les limites de votre serveur et essayer d’abord un lot progressif. Aucun traitement asynchrone ou benchmark de 5 000 créations sur votre base n’est annoncé.

## 6. Vérifications effectuées et limites

**Réalisé ici :**

- 16 contrôles structurels et tests navigateur ciblés réussis : URL relative avec champ `action`, majuscules accentuées, protection des JSON/UUID/dates/CSRF, champs dynamiques, volume automatique, modification des poids, répartition multiple, cinq graphiques sans CDN et isolation d’une carte en échec.
- Vérification visuelle des cinq graphiques de repli sur des **données synthétiques**, pas sur vos données réelles.
- Analyse syntaxique des fichiers PHP ajoutés/modifiés avec un parseur PHP ; vérification syntaxique des scripts JavaScript.
- Vérification de conservation de tous les fichiers du dernier upload et de l’intégrité du ZIP final.

**Non exécuté ici :** PHP/Symfony, compilation réelle Twig, Doctrine/PostgreSQL, migration, calculs sur votre base, import réel de 5 000 lots et tests de capacité serveur. Les tests navigateur portent sur les scripts livrés avec des fixtures contrôlées, pas sur un déploiement complet de la GMAO.

Des tests PHPUnit métier sont fournis dans `tests/Logistique/ReglesCvsV58Test.php`, **non exécutés ici faute de PHP**. Si votre projet possède déjà PHPUnit et son bootstrap :

```sh
php bin/phpunit tests/Logistique/ReglesCvsV58Test.php
```

ou votre commande PHPUnit habituelle. Ils vérifient le total automatique, la ventilation exacte, le refus des écarts, le poids nul et les conversions au gramme.

### Recette locale conseillée

1. Consultation déchets/refonte : vérifier toutes les lignes et l’absence de commandes de pagination dans les quatre tableaux.
2. Tableau de bord : vérifier les cinq cartes, leurs chiffres et périodes avec les données sources ; contrôler également les profils AQ/PDR.
3. Liste des dossiers : appliquer et réinitialiser un filtre sans erreur d’URL.
4. Dossier : saisir des accents/minuscules dans OT, booking, plomb et rapport ; enregistrer et rouvrir pour contrôler le stockage.
5. Formule : créer sans volume ; charger deux conteneurs de 10,123 et 20,456 kg → total 30,579 kg ; modifier un poids et vérifier le recalcul. Avec plusieurs formules, essayer une somme exacte puis une somme fausse ; vérifier aussi le plafond de CV et la restitution après retrait.
6. Import : tester 501 lignes, puis 5 000 sur une base de recette ; essayer 5 001 (refus attendu), un doublon et une ligne invalide. Contrôler le rapport et les lots effectivement créés.
