# CITRAC GMAO — V113

Mise à jour du 12 décembre 2026, réalisée à partir du dernier `CitracGmao.zip` fourni. La livraison est cumulative : les fichiers existants de cette archive sont conservés, notamment les évolutions réunions V112. Elle ne remplace pas les configurations, dépendances ou médias absents de l’archive source.

## A — Parc informatique

### Rubrique « États du matériel »

Dans le parc, les utilisateurs disposant des droits de gestion voient une nouvelle rubrique « États du matériel » et peuvent ajouter un libellé d’état. Les états ajoutés deviennent disponibles dans le filtre des matériels, les indicateurs, la fiche, l’export CSV et la consultation du plan.

La migration crée deux états complémentaires : **Fonctionnel** et **Hors service**. Les quatre états historiques sont conservés. Un état libre est enregistré avec un code interne généré ; seul le libellé est à saisir. Les doublons de libellé, y compris les différences de casse, sont refusés.

Règles conservées : « Affecté » est obtenu par une affectation et ne peut pas être choisi directement ; il faut restituer un matériel affecté avant de changer son état ; la réforme reste définitive et ses contrôles existants restent actifs. Affectation possible depuis « Disponible » ou « Fonctionnel », mais pas depuis « Hors service » ni depuis un état libre quelconque. Aucun matériel ne change d’état automatiquement à l’installation.

Aucun état utilisé n’est supprimé, renommé ou désactivé par cette version. Le changement d’état d’un matériel reste journalisé.

Le bouton de la fiche est désormais **« Signaler une intervention »**. La route et le lien avec l’équipement GMAO ne changent pas.

### Réduire / agrandir les rectangles des locaux

Ouvrir Gestion des plans → locaux → positionnement d’un local. Tirer la **poignée en bas à droite** du rectangle pour réduire ou agrandir sa largeur et sa hauteur, sans saisir ces dimensions. Cliquer ensuite sur « Enregistrer la position » : position et taille sont sauvegardées ensemble.

- Déplacement du rectangle conservé, à la souris ou au doigt.
- Flèches sur le rectangle : déplacement ; flèches sur la poignée : redimensionnement. Maj augmente le pas. Échap annule le geste en cours.
- « Rétablir la position enregistrée » rétablit aussi la taille.
- Largeur et hauteur sont mises à jour automatiquement dans des champs cachés ; elles restent modifiables manuellement dans le formulaire « Modifier le local » si besoin.
- Dimensions strictement positives, limites du plan et conflits de modification entre sessions contrôlés côté serveur.
- Plan archivé : modification interdite. Le fond du plan, les matériels, les bénéficiaires et les affectations ne sont pas déplacés par ce redimensionnement.

## B — RH

Champ **Structure** dans la création et la modification d’un employé : **CITRAC**, **IVCAO**, **Autres**.

- CITRAC par défaut pour les nouveaux employés et pour tous les dossiers existants lors de la migration.
- Valeur enregistrée et affichée dans la liste, la fiche et les données du PDF de l’employé.
- Choix contrôlé côté serveur et contrainte PostgreSQL.
- La structure est indépendante de la nationalité, du service, de la direction et du compte de connexion.
- Aucune modification des règles RH, salaires, contrats ou accès médicaux.

## C — Tableau de bord

L’accès **RH** de la Direction est placé dans la même ligne que les choix de tableaux de bord Direction, Stocks et magasin, Stock PDR, Visites et Mon espace. Il utilise les mêmes dimensions de bouton, avec retour à la ligne sur mobile. Si un utilisateur dispose aussi du tableau de bord RH métier, le lien statistique Direction porte le libellé « RH · Direction » pour ne pas confondre les deux périmètres. Les droits d’accès de chaque tableau sont conservés.

Le **Récapitulatif d’apurement des CV** est placé en première position du tableau Direction, même si une préférence ancienne lui attribuait un autre rang. Il reste possible de le masquer ou le désactiver ; ses commandes de déplacement ne peuvent pas contourner cette priorité. Le classement des autres gadgets est conservé.

Dans **Consommation des CV**, chaque déblocage reste avec ses exécutions associées. Un emplacement vide sépare deux groupes, sans créer une valeur zéro ni changer les totaux. Les titres des groupes couvrent exactement leurs colonnes. Bleu : solde du déblocage ; vert : consommation imputée de l’exécution. Les valeurs restent en kg et les calculs métier d’apurement ne sont pas modifiés.

## D — Style SM

Style compact SM appliqué aux modules **Parc informatique, Maintenance, Réclamations clients, Palettes et Sacherie**, en reprenant la présentation des tableaux Stocks/Magasin : champs et commandes compacts, titres et tableaux homogènes, cartes lisibles et navigation responsive.

La feuille est limitée aux conteneurs concernés, avec prise en charge des pages historiques de maintenance. Les alertes, badges d’état et actions dangereuses gardent leurs couleurs métier. Le portail de réclamations conserve ses droits et son éditeur. Les pages autonomes de connexion, les impressions de bons et les exports PDF ne sont pas reconstruits avec ce thème.

## Installation sur l’application existante

1. Sauvegarder la base PostgreSQL et les fichiers, puis prévoir une courte maintenance.
2. Fusionner les dossiers de l’archive avec l’application existante. **Ne pas supprimer ni remplacer entièrement les répertoires de production**, particulièrement `public/` : conserver vos images, documents, dépendances et configurations. Le dernier ZIP fourni ne contient pas toutes les ressources de production.
3. Vérifier que les migrations précédentes sont appliquées et que `DoctrineMigrations` est découvert dans `src/Migrations`. La nouvelle migration est `Version20261212120000`.
4. Depuis la racine de votre application, avec votre PHP CLI habituel :

```bash
php bin/console doctrine:migrations:status
```

Si toutes les versions précédentes sont déjà appliquées, exécuter uniquement V113 :

```bash
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261212120000' --up --no-interaction --env=prod
```

Ou appliquer les migrations en attente après avoir vérifié leur liste :

```bash
php bin/console doctrine:migrations:migrate --no-interaction --env=prod
```

Ne pas exécuter deux fois une migration déjà appliquée. La migration ajoute `public.rh_employe.structure` et crée `maintenance.it_etat_v113`. Les tables RH et parc historiques doivent déjà exister.

5. Vérifier l’injection des services et les templates sur votre vrai projet, puis vider le cache :

```bash
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates --env=prod
php bin/console doctrine:migrations:status
```

Les services nouveaux utilisent l’autowiring habituel. Aucun nouveau paquet PHP, nouveau transport, changement de cron ni nouvelle bibliothèque navigateur n’est requis. Les ressources ApexCharts et Bootstrap déjà utilisées par l’application sont conservées. Si votre déploiement compile habituellement les assets, exécuter sa procédure habituelle ; les nouveaux styles sont dans `public/css/citrac/` et le script public de positionnement utilise une nouvelle version de cache. Recharger ensuite le navigateur avec Ctrl+F5.

## Recette sur votre serveur

- Ajouter un état depuis la nouvelle rubrique, vérifier le refus d’un doublon, choisir cet état dans une fiche, filtrer et exporter. Vérifier l’affichage sur le plan.
- Vérifier qu’un technicien sans droit de gestion ne peut pas ajouter d’état ; qu’un matériel affecté doit être restitué et qu’un matériel réformé reste verrouillé.
- Réduire puis agrandir un local avec la poignée, enregistrer et recharger ; tester Échap, réinitialisation, plan archivé et conflit entre deux sessions. Vérifier que les matériels et affectations sont inchangés.
- Créer et modifier des employés avec chacun des trois choix de structure ; contrôler liste, fiche et PDF. Vérifier CITRAC sur les dossiers existants.
- Contrôler la ligne de navigation RH, les différents droits et le premier gadget du tableau Direction. Contrôler les groupes CV avec zéro, une et plusieurs exécutions, et les totaux en kg.
- Parcourir les quatre modules avec le thème réel du site, desktop et mobile ; vérifier les alertes, formulaires, tableaux et impressions.

## Retour arrière

Privilégier une restauration cohérente de la sauvegarde de base et de fichiers. Le rollback de la migration refuse de supprimer la table des états si des matériels utilisent un état complémentaire : revenir d’abord aux états historiques selon vos règles métier. Le retrait de la colonne RH fait perdre les structures saisies ; ne pas l’exécuter sans sauvegarde et décision explicite.

Les contrôles locaux sont décrits dans `VERIFICATIONS_V113.md`. Aucun déploiement réel Symfony/LWS/PostgreSQL serveur n’a été effectué ici.
