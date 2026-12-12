# CITRAC PROCESS — V100 cumulative

Base : V99.2, incluant les correctifs d’accès Maintenance et Réclamations Clients.

## 1. Pages d’erreur : descriptif et Développer / Réduire
Les pages système partagées affichent maintenant une section « Descriptif de l’erreur », ouverte par défaut, avec une commande native Développer / Réduire utilisable au clavier, sans JavaScript. Le descriptif est adapté au code HTTP ; le code 413 (envoi trop volumineux) est ajouté.

Une référence ERR et une heure UTC sont ajoutées lorsqu’une exception traverse le traitement Symfony et sont corrélées aux journaux serveur. Les erreurs de contrainte, rattachement et schéma de base reçoivent un descriptif sûr. Le message brut, SQL, trace, mot de passe et contenu du formulaire ne sont jamais insérés dans la page par ce correctif. Le détail technique complet reste dans les journaux privés serveur, à protéger et à transmettre uniquement à une personne habilitée.

Le correctif ne change ni les statuts HTTP ni les gestionnaires de sécurité. Les redirections normales ne sont pas des pages d’erreur. Les erreurs générées directement par LWS/Nginx/Apache avant Symfony ne peuvent pas être enrichies par ce code. Les aperçus administrateur ou réponses manuelles sans exception n’ont pas de référence ERR ; aucune référence fictive n’est fabriquée.

L’image de marque absente de l’archive source est remplacée sur la page système par un titre CITRAC, pour éviter une image cassée et une dépendance à un fichier manquant.

## 2. Nouvel onglet RH — Direction/Admin
Un onglet RH apparaît sur le bureau pour ROLE_DG et ROLE_ADMIN, avec un lien de menu « RH · Statistiques Direction ». Route : direction_statistiques_rh, adresse /direction/statistiques-rh.

Le contrôle serveur exige une session authentifiée et ROLE_DG ou ROLE_ADMIN. Le rôle RH seul n’autorise pas cette nouvelle vue Direction. Le module RH métier existant et ses droits ne sont pas modifiés.

Indicateurs agrégés : effectif actif/suspendu, entrées et sorties, contrats en cours/échéances à 60 jours/à régulariser, demandes d’absence à valider/validées, formations et formations terminées. Répartitions : sexe, service, type de contrat, étape de candidature. Filtre année et date d’actualisation ; pas de cache partagé de la réponse.

Lecture des indicateurs :
- Effectif et contrats : état actuel, indépendamment de l’année sélectionnée.
- Entrées/sorties : dates d’embauche/sortie dans l’année.
- Absences : nombre de demandes chevauchant l’année, pas nombre de jours ni taux d’absentéisme.
- Formations : début dans l’année, hors annulations.
- Candidatures : date de soumission dans l’année.
- Contrats/absences/candidatures sont des enregistrements et ne doivent pas être assimilés à des personnes uniques.

Aucun salaire individuel, donnée médicale, motif d’absence ou nom d’employé affiché. Les données non disponibles sont signalées comme indisponibles avec une référence RH ; elles ne sont pas remplacées par zéro. Les services homonymes sont comptés séparément par identifiant.

## Installation
1. Sauvegarder fichiers et base ; valider d’abord en préproduction.
2. Fusionner le contenu du dossier CitracGmao_V100 avec l’installation existante, sans suppression. Garder config/, vendor/, bin/, uploads et secrets .env*. L’archive n’est pas une installation Symfony autonome complète.
3. Pas de nouvelle migration propre à V100. Les migrations RH existantes doivent être installées, et les prérequis V99 restent applicables, notamment la migration du journal audit.
4. Exécuter `php bin/console cache:clear --env=prod` puis `php bin/console cache:warmup --env=prod` et recharger le navigateur sans cache.
5. Sur l’installation complète : `php bin/console lint:twig templates`, `php bin/console lint:container`, puis `php bin/console debug:router direction_statistiques_rh`.
6. Tester l’onglet avec ADMIN et DG ; vérifier le refus avec un autre rôle. Vérifier une page 403/404 et une erreur contrôlée en préproduction, le bouton Développer/Réduire et la corrélation de référence dans les journaux. Ne pas provoquer une erreur de production pour tester.
7. Vérifier les totaux RH sur votre base et les noms des tables/colonnes si votre stratégie Doctrine a été personnalisée.

Les paramètres SMTP/LWS, les destinations et fréquences cron, les générateurs PDF/XLSX CV et les données existantes restent inchangés. Voir CONTROLES-V100.md et MANIFESTE-V100.json.
