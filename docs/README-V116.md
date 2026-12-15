# CITRAC GMAO — V116 : modification des lots de production

Cette livraison cumulative reprend la V115 et conserve les évolutions d’embarquement. Les règles ci-dessous remplacent le verrouillage des références de poids décrit dans la documentation V115.

## Modifications
Dans Production de lots, un utilisateur disposant du droit de modification peut créer ou modifier :
- le tonnage disponible, saisi en kilogrammes (1 tonne = 1 000 kg) ;
- le PN TH, le PB TH et le nombre de sacs ;
- le numéro, le propriétaire, le produit, la date de production, la campagne/sous-campagne, la qualité et l’emplacement via les champs du formulaire.

Les références V115 restent proposées pour les fèves, la masse, le beurre et le tourteau. **Une saisie manuelle du PN/PB est désormais prioritaire, y compris à la création.** Les valeurs manuellement modifiées ne sont plus écrasées lors d’un changement de produit. Un emplacement explicitement choisi est respecté.

Le champ « Tonnage disponible (kg) » correspond au stock restant, distinct du PN TH initial. À la création, s’il est vide, il prend le PN TH. En modification, s’il est omis ou vide, le stock précédent est conservé. La valeur zéro est enregistrée comme zéro. Une correction du stock disponible ne réécrit pas les mouvements, les chargements ou l’historique.

## Contrôles conservés ou ajoutés
- Droit de modification et protection CSRF existants conservés.
- PN TH strictement positif ; PB TH supérieur ou égal au PN TH ; sacs non négatifs.
- Disponible compris entre zéro et le PN TH ; nombre invalide ou non fini refusé.
- Produit appartenant au propriétaire sélectionné.
- Numéro unique, date, campagne, qualité et magasin validés par le service.
- **Lots déjà rattachés à un dossier d’embarquement : modification toujours bloquée**, pour ne pas fausser les réservations. Cette version ne fournit pas de mécanisme de rapprochement ou de recalcul des réservations.

Les corrections ne sont pas appliquées en masse aux lots historiques. Un lot doit être ouvert et enregistré explicitement. Les références des produits restent des valeurs de proposition, pas une migration des données existantes.

## Installation
1. Sauvegardez le projet et la base.
2. Fusionnez public/, src/ et templates/ avec le projet installé, sans supprimer ses configurations, dépendances ou médias.
3. Aucune nouvelle migration SQL propre à V116. Si V115 n’est pas installée, appliquez les migrations nécessaires indiquées dans README-V115.md.
4. Exécutez `php bin/console cache:clear` et actualisez le navigateur avec Ctrl+F5.
5. Faites une recette sur un lot non rattaché : modification des poids, sacs, disponible, emplacement et autres informations ; vérifiez ensuite la liste et les usages du stock.

## Vérifications
Analyse syntaxique PHP (589 fichiers) ; tests PHP isolés de création/modification manuelle, valeurs par défaut, conservation du stock, données invalides, PN inférieur au restant et protection des lots rattachés ; régression des règles d’embarquement V115 ; compilation/rendu Twig.js ; tests Chromium des saisies PN/PB/sacs/disponible/emplacement et de leur conservation après changement de produit ; revue visuelle du formulaire bureau/mobile ; contrôle du manifeste et de l’intégrité ZIP.

Les tests utilisent des dépendances simulées et des données de test. Le conteneur Symfony complet, les accès Doctrine réels, l’hébergement LWS et la recette sur vos données de production ne sont pas testés ici. La revue visuelle utilise une base de rendu simplifiée.

L’archive d’entrée fournit public/, src/ et templates/ : fusionnez-la avec votre projet existant plutôt que de l’utiliser comme un projet Symfony autonome.
