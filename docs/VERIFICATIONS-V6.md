# Vérifications de préparation V6

- 20 fichiers PHP ajoutés/modifiés analysés syntaxiquement par un parseur PHP ; aucune erreur syntaxique détectée lors de ce contrôle. Ce n'est pas `php -l` ni une exécution Symfony.
- 27 blocs/instructions PostgreSQL analysés ; 7 fonctions PL/pgSQL analysées syntaxiquement ; aucune erreur détectée. Les boucles de commentaires de types sont aussi présentes dans la migration et restent à appliquer réellement.
- Les noms des colonnes déclarées dans les six nouvelles entités sont présents dans les six tables de la migration.
- 16 noms de routes utilisés dans les nouvelles vues : déclarations trouvées dans le code livré.
- Dix pages compilées/rendues avec Twig.js et des fixtures fictives ; pas d'erreur signalée. Le moteur Twig PHP n'a pas été exécuté.
- Dix configurations ordinateur 1440 px et cinq configurations mobile 390 px mesurées dans un navigateur sur fixtures ; aucun débordement horizontal global des pages contrôlées. Les tableaux larges défilent dans leur zone locale.
- Revue visuelle des captures des dix pages, dont des régions du dossier et cinq vues mobiles. Pas de défaut bloquant relevé dans ces fixtures. Base réelle et styles installés non exécutés.
- 615 fichiers V5.9.1 inchangés conservés ; aucun fichier source supprimé.
- 17 tests PHPUnit fournis, non exécutés.

## Non vérifié en exécution

PHP, Symfony, Doctrine ORM, PostgreSQL réel, migration, requêtes DQL, droits réels/CSRF, transactions/concurrence réelles, uploads, QR générés/décodés, impression réelle et intégration au thème complet de votre installation.

Ce compte rendu de préparation ne remplace pas la recette `RECETTE-MAINTENANCE-V6.md`.
