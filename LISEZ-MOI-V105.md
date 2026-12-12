# CITRAC PROCESS — V105 cumulative

Cette version conserve V104 et ses correctifs précédents : notifications lues, suppression Admin, consultation des inscrits, Maintenance bleue, historique personnel, pagination des tableaux et filigranes cacao.

## Présentation de la réunion

Les actions proposent désormais une présentation modifiable **.pptx** et un diaporama **.ppsx**. Les deux commencent par une couverture avec le logo société sélectionné, le titre, le début, la fin prévue, le lieu et l’objet de la réunion. Les horaires sont affichés dans le fuseau Africa/Abidjan. Les informations absentes sont signalées.

Un objet long se poursuit sur des couvertures supplémentaires, avant les tableaux de participants, sans suppression de caractères. Le logo PNG/JPEG reste obligatoire et apparaît sur toutes les pages. Le plafond de 500 diapositives inclut les couvertures. L’export fonctionne avec ZIP natif ou avec le repli existant.

## Ordre de passage par défaut

Dans **Rubriques, corrections et documents**, l’Admin/AQ peut attribuer un numéro de 1 à 9999 à chaque invité et enregistrer l’ordre par défaut. Il est mémorisé dans le profil associé à l’e-mail : il est donc réutilisé dans les prochaines réunions. Il s’applique également aux réunions existantes et à leurs futurs exports ; ce n’est pas un ordre figé propre à chaque réunion.

- Numéro le plus petit en premier.
- À égalité, tri alphabétique puis e-mail.
- Une case vide supprime le rang : ces participants suivent les participants numérotés, par ordre alphabétique.
- Après clôture, seul l’Admin peut modifier ; l’AQ consulte.
- Formulaire protégé par CSRF, contrôle de rôle, validation et transaction.
- Aucun changement des rubriques, valeurs, observations ou additifs par cette action.

Les écrans utilisant la liste centrale des invitations et les exports suivent ce classement. Les listes d’inscrits et l’historique de présences conservent leur comportement V104.

## Lots : période de production

Les champs **Production du** et **Production au** filtrent la date réelle de production `date_prod`, avec bornes incluses. Les bornes peuvent être utilisées séparément et combinées aux autres filtres existants. Liste, nombre de lots et cumuls utilisent la même requête de filtrage. La période est conservée dans la pagination et après les actions du formulaire.

Une date inexistante, un format invalide ou des bornes inversées produisent un message explicite et aucune ligne/cumul de lot au lieu de présenter des résultats non filtrés. Sans période, les lots sans date de production restent visibles ; avec une borne, ils sont exclus.

## Installation

1. Sauvegarder la base, les fichiers et la configuration de l’installation.
2. Fusionner le projet, sans supprimer les documents publics existants. L’archive exclut `.env*`, dépendances et caches : conserver la configuration serveur et installer les dépendances selon votre procédure habituelle.
3. Appliquer les migrations Doctrine, notamment le prérequis Réunions V101 puis `DoctrineMigrations\Version20261211150000` (V105) :

```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console cache:clear --env=prod
```

La migration V105 ajoute le rang nullable et une contrainte 1–9999. Elle est réversible ; le retour arrière supprime les rangs mémorisés. En son absence, la saisie de rang est désactivée et le tri alphabétique reste disponible.

4. Actualiser le navigateur et vérifier que le logo officiel de la société est sélectionné dans les documents de réunion.
5. Recetter les deux formats, les rangs sur deux réunions et les bornes de période sur la base réelle.

## Tests autonomes livrés

```bash
php tests/reunion/v105.php
php tests/reunion/tableaux_v103.php
```

Les contrôles locaux détaillés sont décrits dans CONTROLES-V105.md. Ils ne remplacent pas une recette sur Symfony/LWS/SMTP ou Microsoft PowerPoint réels.
