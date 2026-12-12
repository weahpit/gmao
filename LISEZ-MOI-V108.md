# CITRAC PROCESS — V108 cumulative

Cette version contient V107 et les correctifs antérieurs. Ce document remplace les indications V107 sur l’authentification de l’ordre et du CR généré.

## 1. Ordre de passage par défaut

L’ancien UPDATE pouvait ne modifier aucune ligne lorsque le profil du participant n’existait pas. L’enregistrement crée désormais ce profil si nécessaire, ou actualise son rang s’il existe déjà. L’e-mail est normalisé. Le rang reste global au participant, pas propre à une seule réunion.

- Admin/AQ connecté avec « Se souvenir de moi » peut enregistrer l’ordre.
- Les rangs restent limités à 1–9999 ; une case vide retire le rang et rétablit le tri de secours.
- Les contrôles de rôle, CSRF, liste complète des invités, clôture et transaction sont conservés.
- Après succès, un message confirme l’enregistrement et la page est rechargée. Les listes/exportations utilisant le tri V105 reprennent le classement.
- Une erreur d’infrastructure n’est plus présentée comme une réussite : référence affichée, exception corrélée dans le journal.

## 2. Contribution participant et corrections AQ

La validation participant conserve maintenant la valeur et l’observation initiales dans le JSON existant. La première correction d’une fiche ancienne non encore corrigée sauvegarde aussi ces originaux. Les corrections suivantes ne les écrasent pas.

Le CR généré distingue, pour chaque rubrique :
1. Valeur / point présenté par le participant.
2. Observation initiale du participant.
3. Valeur et observation après correction AQ/Admin, si la fiche a été corrigée.
4. Additif AQ/Admin.

La page de correction affiche les originaux disponibles à côté des champs de correction. Les anciennes fiches corrigées sans original conservé comportent un avertissement. Les anciennes listes V104 restent des vues de la version courante ; le document généré et la page de correction sont les vues séparant les versions.

**Limite irréversible :** une contribution déjà écrasée avant cette version ne peut pas être retrouvée à partir de la seule valeur corrigée. Le PDF le signale explicitement et conserve la correction connue. Une sauvegarde antérieure, une fiche exportée ou un document participant serait nécessaire pour une restauration manuelle. Aucun original n’est inventé.

## 3. Génération PDF

- Génération, publication et retrait acceptent Admin/AQ avec authentification mémorisée ; contrôles de rôle, CSRF et restrictions après clôture inchangés.
- Vérification des tables nécessaires avant génération ; message explicite si TCPDF est absent.
- Police DejaVu utilisée si disponible ; repli Helvetica si les définitions nécessaires sont absentes. Pour des écritures hors alphabet latin, conserver les polices Unicode TCPDF complètes.
- Logo invalide : PDF produit sans cette image, avec une indication dans le document. Les exports PPTX/PPSX gardent leur propre exigence de logo.
- Les erreurs TCPDF sont converties en exceptions et les erreurs d’infrastructure sont journalisées avec une référence. Le CR précédent est conservé en cas d’échec transactionnel.
- Régénérer remplace uniquement le PDF généré et le dépublie. Relire avant de publier. Le PDF chargé manuellement reste séparé ; téléchargement privé et contrôle d’appartenance V106 conservés.

Ces correctifs traitent les défauts identifiés dans le code. Sans le journal de votre serveur, ils ne prouvent pas la cause exacte de chaque échec en production.

## Installation

Fusionner l’archive avec votre application ; conserver vos `.env*`, vos fichiers de stockage et vos données. Ne pas supprimer les documents existants.

Aucune nouvelle migration V108 : les deux originaux sont enregistrés dans le JSON déjà existant. Les migrations V101, V105 (ordre) et V106 (CR généré), ainsi que les autres migrations applicables de l’application, doivent être exécutées.

```bash
composer install --no-dev --optimize-autoloader
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console cache:clear --env=prod
```

Vérifier que TCPDF et ses polices sont bien installés à partir de composer.lock. Actualiser le navigateur.

## Recette sur votre serveur

1. Admin puis AQ avec « Se souvenir de moi » : enregistrer des rangs, recharger, modifier et vider un rang ; contrôler liste et exports.
2. Participant : valider valeur/observation ; ouvrir les inscriptions, fermer vers Relecture ; AQ : corriger deux fois. Les originaux restent inchangés.
3. Générer : retrouver originaux, corrections et additifs ; relire, publier puis télécharger depuis Mon espace avec le bon compte.
4. Régénérer : le PDF est dépublié ; vérifier qu’un autre compte ne peut pas le télécharger.
5. Ancienne fiche déjà corrigée : présence d’un avertissement, sans reconstitution fictive.
6. CSRF invalide/utilisateur ordinaire/AQ après clôture : refus. Une erreur serveur doit donner une référence de diagnostic, pas un succès.
7. Vérifier le gadget Mes réunions et l’ouverture des inscriptions V107.

Les autres écritures sensibles non visées, notamment corrections et documents, continuent d’exiger une authentification complète. Voir CONTROLES-V108.md pour la portée des tests.
