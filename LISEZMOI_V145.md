# CitracGmao — Mise à jour V145

Cette archive est **fusionnable** à la racine du projet, sans supprimer ni remplacer globalement `public/` et `templates/`. Elle reprend les fichiers V144 nécessaires et ajoute les évolutions ci-dessous. Aucune migration de base n'est requise.

## Nouveautés V145

1. **Suppression des demandes d’intervention par l’administrateur**
   - Bouton « Supprimer » sur la fiche d’un dossier et dans la liste, visible uniquement avec `ROLE_ADMIN`.
   - Confirmation obligatoire, jeton CSRF et suppression transactionnelle des lignes, réservations, achats liés et alertes internes liées.

2. **Menu « Mes demandes maintenance »**
   - Le clic sur ce menu ouvre désormais directement la page **Signaler une demande** (`/maintenance/demande/nouvelle`).
   - Un nouveau lien **Suivi de mes demandes** ouvre la page personnelle de suivi et d’historique.

3. **Page dédiée « Suivi de mes demandes »**
   - Liste paginée des demandes émises par l’utilisateur connecté, avec recherche, compteurs par étape, cible machine/composant, techniciens, échéance et dernières étapes de l’historique.
   - Chaque demande reste accessible en détail.

4. **Notifications des demandes**
   - À la création, à l’ouverture (passage à « Acceptée ») et à chaque étape de suivi (changement d’état, qualification, planification, compte rendu, tâches, temps, frais, PDR, achat, document), l’émetteur reçoit un e-mail et une notification dans l’application.
   - Les responsables de la maintenance (`ROLE_RESPONSABLE_MAINTENANCE`, `ROLE_ADMIN`) et les responsables du service saisi sur la demande reçoivent également les notifications de création et d’évolution.
   - Les e-mails passent par la file d’envoi existante (`public.notification_mail`). Le cron `php bin/console app:notifications:envoyer` doit être actif pour l’envoi SMTP.
   - Les notifications internes utilisent la cloche existante ; leur ouverture dirige vers le dossier concerné.

5. **Maintenance responsive mobile**
   - Nouvelle feuille `public/css/gmao-responsive-v144.css`, chargée par le layout GMAO : en-tête, navigation, formulaires, filtres, tableaux, boutons, cartes de suivi et timeline adaptés aux petits écrans.
   - Les tableaux de synthèse deviennent des cartes empilées sur mobile ; les autres tableaux restent consultables par défilement horizontal.

## Installation

1. Sauvegarder la base et l’installation en production.
2. Fusionner le contenu de l’archive à la racine du projet.
3. Vider le cache :
   ```bash
   php bin/console cache:clear --env=prod
   ```
4. Vérifier que le cron d’envoi des notifications est actif :
   ```bash
   php bin/console app:notifications:envoyer --limit=50
   ```
5. Recharger l’interface avec `Ctrl+F5`.

> Ne jamais exécuter `doctrine:schema:update --force` sur la base de production.

## Points à confirmer après déploiement

Les contrôles statiques de syntaxe et de cohérence ont été effectués dans l’environnement de préparation. Aucun test PHP/PostgreSQL/navigateur réel n’a pu être exécuté ici. À valider sur l’hébergement cible : suppression d’une demande avec un compte admin, redirection du menu vers le formulaire, réception des e-mails et alertes internes pour le demandeur et les responsables, ouverture de la page de suivi, affichage mobile des pages maintenance.
