# Contrôles V95

- 539 fichiers PHP de src/ analysés sans erreur de syntaxe par php-parser (grammaire PHP 8.3). Ce n’est pas php -l ni une exécution Symfony.
- Syntaxe JavaScript des trois scripts V95/inventaire validée par Node.
- Équilibre des blocs Twig des gabarits modifiés/ajoutés et routes cibles V95 présentes dans les contrôleurs.
- Fixtures navigateur : recherche/sélection Choices noir gras, liste d’état unique, width mobile, date d’export synchronisée au changement et à la soumission, opérations filtrées/date, cloche ouverte et compteur, formulaires POST-CSRF, chargement initial puis à l’ouverture (sans intervalle).
- Inspection visuelle desktop/mobile des modales et opérations, menu cloche : aucun chevauchement, texte illisible ou contenu inattendu observé dans ces fixtures.
- Conservation des scripts V93/V94 et du transport SMTP LWS existant, exclusion des fichiers d’environnement et des secrets.
- ZIP cumulatif contrôlé après création : intégrité, présence des fichiers requis et concordance SHA-256 avec les sources finalisées.

Non exécutés : PHP natif/Symfony/Doctrine, migrations PostgreSQL, export réel Excel/PDF, conteneur DI, génération DG/cron et SMTP. Consulter LISEZ-MOI-V95.md pour la recette serveur, les limites du journal et la planification 20 h Abidjan. Les fixtures utilisent exclusivement des données fictives et ne sont pas livrées dans le projet.
