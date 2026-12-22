# CitracGmao — Mise à jour V148 (web / API mobile)

Archive **fusionnable** à la racine du projet, par-dessus la V147. Aucune migration de base n'est requise. Ne jamais exécuter `doctrine:schema:update --force`.

## Corrections livrées

### Connexion mobile et double authentification (2FA)
La connexion mobile ne perd plus la session après validation du code. Les marqueurs `citrac_2fa_verified` et de session sont posés avant l'ouverture de session Symfony, comme sur le web ; l'effacement systématique en fin de requête a été supprimé.

### Maintenance mobile
- Filtres site / zone puis atelier dépendant du site et de la zone sélectionnés.
- Prise et envoi de la photo de la machine (multipart, 6 Mo maximum), avec nettoyage du fichier temporaire en cas d'échec.

### Embarquement
- Recherche des OT à nouveau fonctionnelle : requête protégée par des parenthèses et sans `COALESCE` sur les colonnes texte.
- Détail d'un OT : listes des photos d'empotage et des rapports, avec URL de téléchargement.
- Nouveaux points d'accès binaires pour consulter une photo (JPEG) et télécharger un rapport.
- Création d'un OT mobile : acceptation des alias historique `campagne` / `code_navire` et prise en compte du tonnage (kg) et du nombre de TC déclarés lorsqu'aucun conteneur détaillé n'est saisi.

## Fichiers livrés
- `src/Controller/Api/Mobile/ApiMobileAuthController.php`
- `src/Controller/Api/Mobile/ApiMobileMaintenanceController.php`
- `src/Controller/Api/Mobile/ApiMobileEmbarquementController.php`
- `src/Service/Logistique/EnregistrerEmbarquement.php`

## Installation
1. Sauvegarder la base et l'installation.
2. Fusionner le contenu de l'archive à la racine du projet.
3. Vider le cache : `php bin/console cache:clear --env=prod`.
4. Pour le rendu web, recharger avec Ctrl+F5.

## Contrôles
Contrôles statiques de syntaxe effectués (PHP/Twig/JS) dans l'environnement de préparation. Les tests réels PHP, PostgreSQL et navigateur doivent être confirmés après déploiement sur l'hébergement cible.
