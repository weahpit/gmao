# CITRAC PROCESS — V109 cumulative

V109 conserve V108 et les versions précédentes. Deux évolutions : notifications de réunion vers les détails et recherche globale par rôle.

## Notifications de réunion

Un clic sur Ouvrir dans les notifications internes conduit désormais directement :
- Admin/AQ : détail de la réunion existant.
- Compte ayant enregistré sa présence : détail personnel complet dans Mes réunions, avec les participants et les CR publiés.
- Autre destinataire de la notification : page de consultation du titre, objet, lieu, début, fin prévue, statut et clôture, sans bouton « Ouvrir la gestion de la réunion ».

Cette dernière page ne donne pas accès aux contributions privées ni aux PDF réservés aux participants. Une notification appartenant à un autre utilisateur reste refusée. Marquage lu et CSRF conservés. L’ancienne URL de notification reste compatible et applique les mêmes destinations. Les liens publics personnels envoyés par e-mail ne sont pas remplacés.

## Recherche en haut de l’application

Saisir au moins deux caractères. Après un court délai, une liste déroulante affiche les premiers résultats regroupés par module. Un clic ouvre directement le détail existant ou une fiche métier de consultation lorsqu’il n’existe pas de page de détail indépendante.

- Recherche partielle, insensible à la casse et aux accents latins usuels.
- Jusqu’à cinq mots combinés ; chacun doit être retrouvé dans le même enregistrement.
- Recherche des champs métier textuels, numériques et dates ; contribution participant/corrections dans les réunions selon la portée autorisée.
- Cinq résultats par source ; un message invite à préciser le terme quand davantage de résultats existent.
- Flèches haut/bas et Entrée ; Échap ou clic extérieur ferme la liste. Le raccourci Ctrl+K/⌘K existant est conservé.
- Aucun préchargement de toutes les données dans le navigateur. Requêtes serveur paramétrées, résultats privés non mis en cache, affichage du texte sans interprétation HTML.
- Une source en erreur est signalée dans la liste et journalisée. Une table non installée est ignorée ; aucune nouvelle table ou migration n’est imposée.

## Modules et rôles

Le catalogue comprend treize sources dans les modules Production, Réunions, Courriers, Maintenance, Logistique, Stocks, Équipements, Achats, Ressources humaines et Réclamations. CATALOGUE-RECHERCHE-V109.md donne les champs et les rôles.

Les résultats ne sont pas simplement cachés côté navigateur : la portée est appliquée avant la lecture et la fiche de consultation la revérifie.

- Réunions : Admin/AQ peut rechercher toutes les réunions ; les autres comptes ne voient que leurs présences, invitations ou notifications. Pour ces comptes, la recherche dans les contributions ne porte que sur leur propre fiche, pas celle des autres participants. Les fiches de CR privés gardent les contrôles V106/V108.
- Maintenance : équipe autorisée selon AccesGmao ; hors équipe, seulement les demandes du compte.
- Achats : Admin/PDR/DG, ou seulement les demandes créées par le compte.
- Courriers : Admin/ROLE_COURRIER et rôles héritant de ROLE_COURRIER. La recherche ne donne pas de nouvelles habilitations au module.
- RH : rôles directs Admin/DRH/RH, conformément à RhAcces. Pas d’indexation des dossiers médicaux, mots de passe, signatures, jetons ou PDF privés.
- Production/logistique/stocks/équipements/réclamations : rôles métier du catalogue, sans consultation pour les autres comptes.

La recherche porte sur les champs métier déclarés, pas sur toutes les colonnes techniques ni sur le contenu des pièces jointes, scans, PDF ou images. Les identifiants de relations ne sont pas automatiquement résolus en libellés. Les modules non listés ne sont pas indexés par cette version. Le catalogue fermé permet de les ajouter après définition de leurs droits et de leurs champs ; une recherche indiscriminée dans toutes les tables risquerait d’exposer des données confidentielles.

## Installation

Fusionner l’archive avec votre application, sans supprimer vos `.env*`, documents et données existants. Aucune nouvelle migration V109. Les migrations antérieures restent nécessaires pour les modules installés.

```bash
php bin/console cache:clear --env=prod
```

Déployer aussi les nouveaux fichiers CSS/JavaScript, puis actualiser le navigateur avec Ctrl+F5. La recherche utilise PostgreSQL et le routage Symfony existants. Sur une très grande base, mesurer les requêtes avant d’ajouter des index adaptés : la recherche partielle sur champs multiples peut nécessiter une optimisation.

## Recette sur votre serveur

1. Ouvrir une notification de réunion comme Admin, AQ, participant inscrit et destinataire non inscrit ; vérifier la destination et les informations.
2. Essayer une notification appartenant à un autre compte : refus. Tester un formulaire CSRF expiré.
3. Rechercher un numéro de lot, un poids, une date de production, un titre/lieu de réunion et une référence de courrier. Cliquer chaque résultat.
4. Comparer un compte Admin, Courrier, RH, Maintenance et un compte simple : aucun module/dossier hors droits ne doit apparaître.
5. Pour le compte simple, rechercher une contribution d’un autre participant : elle ne doit pas produire de résultat.
6. Tester clavier, téléphone, aucune correspondance, session expirée et source en erreur.
7. Refaire la recette V108 : ordre, originaux/corrections, génération/publication du CR et tableau de bord V107.

Les tests locaux sont détaillés dans CONTROLES-V109.md. Aucun déploiement ou test de session sur votre serveur LWS n’a été effectué.
