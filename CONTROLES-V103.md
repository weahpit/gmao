# Contrôles V103

## Réalisés

- Analyse syntaxique de 559 fichiers PHP sous PHP 8.4.28.
- Exécution des tests de services V102 : rubriques initiales/récurrentes, validation, conflits de révision, gel permanent, relecture AQ, administrateur après clôture, rôles, notifications personnalisées simulées et contrôles des autres correctifs V102.
- Deux participants simples : deux diapositives, deux tableaux natifs à quatre colonnes, toutes leurs rubriques regroupées.
- 30 rubriques et textes longs multicolonnes : 12 diapositives de test, sans mélange des participants.
- Reconstruction exacte des valeurs, observations et additifs depuis les fragments ; accents, caractères XML et retours à la ligne préservés.
- Hauteur cumulée des lignes inférieure ou égale à la zone de tableau autorisée.
- Suites et totaux par participant ; rejet sans participant et au-delà de 500 pages.
- Exports avec ZipArchive et avec ArchivePpsxV102 forcé : création et intégrité ZIP confirmées.
- Lecture XML des exports simples ; quatre cellules par ligne, table, logo et motifs présents.
- Conversion LibreOffice : exports simple et volumineux ouverts, respectivement 2 et 12 pages.
- Revue visuelle : deux pages simples puis pages 1, 5 et 12 du cas volumineux. Pas de chevauchement ni de contenu illisible constaté sur ces pages.

## À réaliser sur l’installation

- Recette Symfony/LWS et droits d’écriture du stockage d’exports.
- Vérification avec le véritable logo officiel et ouverture dans Microsoft PowerPoint.
- SMTP et environnement PostgreSQL de production non testés dans cette version.

Le test autonome tests/reunion/tableaux_v103.php vérifie la pagination et la conservation des champs avec PHP, sans dépendances externes.
