# Contrôles V99

## Réussis localement
- Analyse syntaxique TOKEN_PARSE de 547 fichiers PHP de src/, sous PHP 8.4 WASM.
- Exécution des services PHP réels avec doublures Doctrine : préfixes, attribution, enregistrement matériel et local valides, doublons, annulation transactionnelle, EntityManager fermé, messages sûrs, calculs et options CV.
- PostgreSQL WASM/PGlite : SQL réel des déclencheurs de migration ; INSERT/UPDATE/DELETE, auteur, absence de double événement et de modification vide, annulation atomique, secrets/RH masqués, SQL direct, exclusion des files techniques et suppression des déclencheurs à la désinstallation.
- Rendu des fragments Twig réels avec Twig.js : matériel, local, messages, tableau CV et plan ; valeurs conservées, libellés, échappement. Rendu du journal et sélection conditionnelle du thème Maintenance également contrôlés.
- Contrôles structurels des templates modifiés, inclusions, références des nouvelles routes et services ; préservation des fichiers SMTP/cron et des générateurs d’exports V98.
- Navigateur Chromium sur fixtures : erreurs visibles, choix auto/manuel, préfixe dynamique, défilement vertical 400 px, barres SVG jointives, séparation des parents, impression sans hauteur limite, commandes SM 31 px/14 px, plein écran et repli/Échap, consultation des locaux, absence d’erreur JavaScript, absence de débordement global mobile.
- Huit captures ordinateur/mobile contrôlées visuellement, sans défaut bloquant observé. Ces captures sont des fixtures, pas des vues de la production.
- Archive cumulative rouverte : intégrité ZIP, empreintes SHA-256, absence de .env* et conservation des fichiers de la base hors exclusions de secrets.

## Non exécutés / limites
- Pas de démarrage complet de Symfony avec votre configuration et vendor : config/, vendor/ et bin/ ne sont pas fournis dans l’archive source. Pas de lint:container ni lint:twig PHP complet sur cette installation.
- Pas de migration sur votre serveur PostgreSQL, ni de contrôle de vos droits, données existantes ou performances. PGlite ne remplace pas une validation multi-utilisateur sur serveur réel.
- Pas de connexion SMTP/LWS ni d’exécution des tâches cron de production. Le fichier de rédaction du rapport DG est ajusté pour décrire le nouveau périmètre, pas ses destinataires ou sa planification.
- Le graphe SVG de repli a été testé ; pas de validation du rendu du moteur ApexCharts chargé par CDN sur votre serveur.
- Les générateurs PDF/XLSX V98 sont préservés et leurs libellés contrôlés ; pas de génération des exports complets depuis vos données et dépendances de production.

Consulter LISEZ-MOI-V99.md avant toute fusion ; appliquer la migration audit V99 avec les nouveaux fichiers et tester en préproduction.
