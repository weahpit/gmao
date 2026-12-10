# Contrôles V100

## Réussis localement
- 550 fichiers PHP de src/ analysés syntaxiquement TOKEN_PARSE sous PHP 8.4 WASM.
- Huit requêtes SQL RH réelles exécutées sous PostgreSQL WASM/PGlite : décomptes, limites d’année, chevauchement d’absences, dates de contrats, formations annulées, services homonymes et absence de champs confidentiels sélectionnés.
- Service PHP réel avec doublures : zéro distinct d’indisponible, tables manquantes, références et journaux des huit blocs.
- Contrôleur PHP réel avec doublures : visiteur, ROLE_USER seul et ROLE_RH seul refusés ; ADMIN et DG authentifiés acceptés.
- Subscriber d’erreur PHP réel avec doublures : référence/heure corrélées, descriptifs sûrs de contraintes/schéma, aucune exception brute exposée dans les attributs de page, sous-requêtes exclues.
- Rendu des templates réels avec Twig.js : pages 403/413/500, référence, absence du texte technique secret ; onglet RH actif, statistiques et états indisponibles.
- Chromium sur fixtures : réduction/développement par clic et clavier, onglet RH, année, cartes statistiques, indisponibilité, absence de débordement global mobile.
- Cinq captures finales ordinateur/mobile examinées ; image de marque manquante corrigée sur les pages système et les deux vues concernées réexaminées. Pas de défaut bloquant observé sur ces fixtures.
- Tests d’accès Maintenance et Réclamations conservés et repassés ; 19 destinations post-connexion testées, dont le nouveau lien RH local.
- Comparaison et préservation des fichiers sensibles d’infrastructure, templates inclus et routes déclarées ; archive rouverte et empreintes vérifiées. .env* exclus.

## Limites
Pas de démarrage Symfony complet, de lint:container ou de lint:twig PHP sur l’installation réelle : config/, vendor/ et bin/ ne sont pas fournis dans la base. Le rendu Twig.js et les doublures ne remplacent pas ces vérifications. Pas de chaîne réelle kernel.exception/contrôleur d’erreur en production, ni de preuve de propagation de la référence à travers d’éventuels gestionnaires d’erreur personnalisés du serveur. Pas de migration ni de requête sur votre serveur PostgreSQL réel. Pas de test SMTP/cron et pas de validation des nombres sur vos données RH. Les vues examinées utilisent des données de test, pas vos employés.

Valider en préproduction selon LISEZ-MOI-V100.md avant déploiement.
