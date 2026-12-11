# Vérifications V110

## Résultats locaux

- PHP 8.4.28 : analyse syntaxique des 579 fichiers PHP de l’application et des tests.
- Service et contrôleur de recherche réels exécutés avec doubles du framework et de la base : 18 sources, habilitations, comptes bloqués, portée réunion/maintenance/DA, contributions personnelles, accents, échappement des jokers SQL, destinations internes, erreurs de source et réponses privées.
- AQ : recherche PDR avec condition de famille EPI ; visites autorisées ; informatique non autorisé. Technicien informatique : accès IT reconnu.
- PostgreSQL local émulé par PGlite : exécution des requêtes produites par le service sur 18 sources ; paramètres nommés, données numériques/dates, portée des propriétaires et contributions ; jointure visiteur ; EPI visible, autre famille refusée.
- Régressions V104–V109 : notifications, détails personnels, refus intercomptes, CSRF, téléchargement privé des CR publiés, création et ouverture des réunions ; doubles du framework, pas une instance Symfony en production.
- Régressions métiers V103–V108 : contributions originales/corrigées, droits AQ/Admin et clôture, révisions, export PPTX/PPSX, génération/publication/dépublication du CR, conflit de révision, retour arrière transactionnel, contrôle SHA-256.
- Génération PDF réelle avec FPDF 1.8.6 et CitracPdf : TCPDF non chargé dans cette exécution. CR complet de 2 pages et texte long de 7 pages. Extraction PDF : valeurs originales et corrigées, additif et avertissement historique présents ; les 220 lignes d’observation et le dernier additif sont conservés.
- Contrôle visuel : deux pages du CR complet et recherche sur ordinateur/mobile ; aucune superposition ou coupure visible.
- Chromium : en-tête et script de recherche réels ; délai de saisie, modules regroupés, navigation clavier/clic, texte non interprété comme HTML, refus des URL externes/exécutables, états vides/erreurs, Échap/clic extérieur, absence de débordement horizontal sur mobile. Les réponses utilisées sont des fixtures.
- Rendu des modèles de consultation : échappement des textes et valeurs conservés.
- Archive cumulative : fichiers V109 conservés, liste des changements et empreintes SHA-256 vérifiées.

## Limites

Aucun test sur votre hébergement LWS, votre base PostgreSQL réelle, SMTP, configuration de rôles ou cache Symfony de production. Les visuels de recherche utilisent des données de démonstration. Le logo historique CITRAC n’est pas dans la base d’archive reçue : son maintien sur le serveur est nécessaire. FPDF peut translittérer les caractères hors Windows-1252. Les écrans collectifs de gestion n’offrent pas tous une sélection individuelle ; leur ouverture et leurs filtres doivent être validés sur votre installation.
