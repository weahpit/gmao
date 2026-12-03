# CITRAC GMAO — V71

Cette mise à jour reprend la V70 livrée précédemment, sans remplacer les données, les autres modules ni les fichiers du dossier public/ absents de l’archive.

## 1. Sous-menu et nouvelles pages de références
Dans **Opérations Logistique → Gestion des références**, un menu déroulant propose :
- Clients ;
- Navires ;
- Pays ;
- Banques ;
- Transitaires ;
- Compagnies de navigation.

Le sous-menu fonctionne avec un élément natif dépliable, sans nouveau JavaScript. Il reste ouvert lorsque l’une de ses pages est active. Il est également disponible dans la navigation interne des opérations logistiques.

Les six pages utilisent les entités et tables existantes, pas des copies ni des données fictives. Elles proposent une recherche par nom et une pagination de 25 lignes. Les administrateurs peuvent créer, modifier et supprimer des références ; les autres profils déjà habilités au module logistique peuvent les consulter. Les permissions sont contrôlées côté serveur, pas seulement dans le menu. La page Client comprend le nom, le pays, la ville et l’adresse. Les autres pages traitent le nom/libellé enregistré dans l’entité correspondante.

La suppression exige une confirmation et un jeton CSRF. Elle réutilise le contrôle PostgreSQL/Doctrine de la V70 : une référence utilisée est conservée, sans cascade de suppression. Le catalogue général /references/edition reste disponible pour l’administrateur. Les enregistrements sont journalisés dans les logs applicatifs. Une erreur de base conserve la saisie et affiche une référence technique à rechercher dans les logs.

Routes de consultation :
```text
/logistique/references/clients
/logistique/references/navires
/logistique/references/pays
/logistique/references/banques
/logistique/references/transitaires
/logistique/references/compagnies-navigation
```

## 2. Historique descendant des OT
Le champ **Historique des OT** de la liste des dossiers propose maintenant :
- **Historique descendant**, sélectionné par défaut : du dossier créé le plus récemment au plus ancien ;
- **Historique ascendant** : du plus ancien au plus récent.

Le classement utilise le champ existant de création du dossier (created_at), avec l’identifiant comme second critère stable. Il ne classe pas les dossiers par numéro d’OT ni par date d’embarquement. Les liens de pagination conservent le choix. Le bouton Effacer rétablit le classement descendant. Une valeur de tri inconnue est remplacée par le choix descendant ; aucune valeur de requête ne devient directement une expression SQL.

Le journal dépliable des lots, qui contient notamment les rattachements/retraits d’OT, est également affiché du plus récent au plus ancien. Les dates d’événements et leurs données ne sont pas modifiées. Ce changement ne reconstitue pas un historique antérieur non enregistré.

## 3. Couleurs des actions de dossier
Dans la liste des dossiers d’embarquement, les quatre boutons prennent des couleurs franches :

| Action | Fond | Icône |
| --- | --- | --- |
| Gérer le dossier | Vert pur #00FF00 | Noire |
| Consulter la fiche | Bleu pur #0000FF | Blanche |
| Documents du dossier | Orange #FFA500 | Noire |
| Clôturer le dossier | Rouge pur #FF0000 | Noire |

Ces fonds sont conservés au survol. Les titres et libellés accessibles des boutons restent présents, avec un contour de focus visible. Le bouton Rouvrir le dossier conserve son style distinct. Les règles de clôture/réouverture et les contrôles serveur existants ne sont pas modifiés. Les couleurs ne sont pas appliquées aux documents imprimés ni aux boutons des autres modules.

## Installation
1. Sauvegarder les fichiers et la base, puis tester sur une copie de votre installation.
2. Fusionner l’archive avec votre projet, sans supprimer les fichiers existants absents du ZIP. Conserver .env.local, config/, bin/, vendor/ et tous les fichiers utilisateurs.
3. **Aucune nouvelle migration propre à la V71.** Si la V70 n’est pas encore installée, suivre d’abord sa notice et appliquer sa migration. Les tables de références utilisées doivent déjà exister.
4. Vérifier que la configuration habituelle des services et routes charge les nouveaux contrôleurs de src/Controller/Logistique/.
5. Exécuter depuis la racine de votre installation :

```bash
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates/logistique/references templates/logistique/embarquement templates/logistique/gestion templates/logistique/lots --env=prod
php bin/console lint:twig templates/base.html.twig --env=prod
php bin/console debug:router --env=prod
```

Vérifier les routes logistique_references_liste, logistique_references_nouveau, logistique_references_modifier et logistique_references_supprimer. Faire ensuite Ctrl+F5 dans le navigateur. Votre archive initiale n’étant pas une installation Symfony complète, ne pas remplacer votre installation par le seul contenu de cette archive.

## Recette locale avant production
- Vérifier les six liens du menu et le maintien du sous-menu ouvert sur la page active.
- Avec un administrateur, créer et modifier une référence de chaque type. Pour un client, sélectionner un pays et vérifier sa ville et son adresse.
- Supprimer une référence inutilisée après confirmation ; tenter de supprimer une référence déjà liée à un dossier : refus sans perte de données.
- Avec un profil logistique non administrateur, vérifier la consultation et le refus côté serveur des URLs de création/modification/suppression.
- Vérifier le classement descendant par défaut et l’ascendant sur plusieurs dossiers et plusieurs pages. Vérifier que les filtres et le choix de tri restent conservés dans la pagination.
- Vérifier les quatre couleurs au repos et au survol ainsi que la visibilité de la réouverture, sans changement de permissions métier.
- Vérifier sur mobile que les grands tableaux défilent localement et que les formulaires restent lisibles.

## Contrôles effectués et limites
- Analyse statique des 476 fichiers PHP : aucune erreur de syntaxe détectée.
- Compilation des vues modifiées et nouvelles avec Twig.js ; 24 rendus des pages de références (six types, création/modification, administration/lecture), deux rendus de la liste OT et un rendu du menu.
- Contrôles navigateur sur ces rendus : six liens dépliables, confirmation de suppression, absence de formulaire d’écriture en lecture seule, choix descendant par défaut, couleurs exactes des quatre boutons au repos et au survol.
- Aperçus des pages de références sur ordinateur/mobile et des actions OT examinés ; les grands tableaux restent à défilement local.

Ces rendus utilisent des données de recette et une base HTML simplifiée pour les aperçus ; le cadre complet de votre application doit être vérifié localement. PHP, Symfony et PostgreSQL ne sont pas disponibles ici : aucun CRUD réel, aucune migration ni aucun test de permissions Symfony n’a été exécuté sur votre base. Les contrôles statiques et Twig.js ne remplacent pas la recette locale avant production.
