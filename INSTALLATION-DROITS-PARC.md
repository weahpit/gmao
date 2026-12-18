# Livraison — Droits par groupe et parc machines

## Contenu
- Matrice de droits par groupe et par menu : consulter, écrire, supprimer, imprimer, exporter.
- Administration élégante des accès : synthèse, filtres, application en masse, référentiel des menus.
- Parc machines hiérarchique : sites → ateliers → machines → organes → pièces de rechange.
- Fiche machine : photo, fiche technique, série, constructeur, année, criticité, état, documentation, typologies, étiquette QR.

## Mise en service
1. Sauvegarder la base de données.
2. Copier les fichiers de l’archive dans le projet.
3. Exécuter les migrations : `php bin/console doctrine:migrations:migrate --no-interaction`.
4. Vider le cache : `php bin/console cache:clear`.
5. Se connecter avec un compte `ROLE_ADMIN`, ouvrir **Droits d’accès**, puis accorder les droits aux groupes.
6. Vérifier que le dossier `public/uploads/machines` est accessible en écriture par PHP.

## Erreur « la colonne t0.ordre n’existe pas » ou « e0_.photo n’existe pas »
Ces deux erreurs signifient que le code est à jour mais que la base ne l’est pas : la migration n’a pas été exécutée sur la bonne base, ou elle a été marquée comme exécutée sans appliquer les colonnes.

À exécuter dans l’ordre :
```bash
php bin/console doctrine:migrations:status
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console cache:clear
```

La version `Version20261219120000` est une migration de réparation idempotente : elle ajoute les colonnes manquantes dans `public.menu` et `public.equipement`, recrée les tables du parc si nécessaire et ne supprime rien. Si `doctrine:migrations:status` indique que la migration initiale est déjà exécutée, lancez malgré tout `migrate` : la réparation sera appliquée.

Vérification SQL directe :
```sql
SELECT table_schema, table_name, column_name
FROM information_schema.columns
WHERE (table_schema = 'public' AND table_name IN ('menu', 'equipement'))
   OR (table_schema = 'maintenance' AND table_name IN ('site', 'atelier', 'machine_organe', 'machine_organe_piece', 'machine_document', 'typologie_maintenance', 'machine_typologie'))
ORDER BY table_schema, table_name, ordinal_position;
```

## Filtre de criticité
Le filtre du parc machines utilise désormais l’identifiant de la criticité et non son libellé. Cela évite l’erreur `invalid input syntax for type uuid: "CRITIQUE"` : la criticité est une relation UUID, pas un texte.

## Correctifs du 19/12/2026
- Dépôt de document sur une fiche machine : la taille, le type MIME et le nom d’origine sont désormais lus avant le déplacement du fichier temporaire. L’erreur `SplFileInfo::getSize(): stat failed` est corrigée.
- Page « Modèles documentaires » : le bouton « + Ajouter un type de document » fonctionnait sur un formulaire introuvable et supposait une liste déroulante. Le script cible maintenant le bon formulaire et ajoute une case à cocher sans effacer les choix existants.
- Production de lots : le champ « Propriétaire » est ajouté à la mise à jour groupée des lots cochés. Les lots dont le produit appartient à un autre propriétaire sont refusés avec un message explicite.

## Points de vigilance
- La migration accorde la consultation des menus aux groupes existants, sans accordement d’écriture, pour éviter toute rupture.
- Les routes historiques non rattachées à un menu restent accessibles ; les rattacher dans **Référentiel des menus** pour les protéger.
- Les suppressions de sites/ateliers sont bloquées lorsqu’ils contiennent des machines.
- Sauvegarder `public/uploads/machines` avec la base de données.

## Tests
Aucun test fonctionnel n’a pu être exécuté dans cet environnement (PHP, base PostgreSQL et navigateur indisponibles). La syntaxe PHP et Twig a été contrôlée ; les parcours réels restent à valider après migration.
