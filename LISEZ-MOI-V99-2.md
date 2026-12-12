# CITRAC PROCESS — V99.2 : accès Réclamations Clients

Version cumulative : conserve V99 et le correctif Maintenance V99.1.

## Diagnostic dans le code
La consultation interne des réclamations appelait exigerInterne(), qui imposait une authentification complète. La destination post-connexion n’était restaurée que pour Maintenance depuis V99.1, et restait ignorée pour Réclamations. Cette combinaison peut provoquer le retour au bureau ; aucune trace HTTP de votre serveur ne confirme encore la cause exacte.

## Correctifs
- Consultation des listes, détails, formulaires GET et pièces jointes avec une session authentifiée « Se souvenir de moi », uniquement pour les rôles métier déjà autorisés.
- Création, réponse, statut et affectation : authentification complète toujours obligatoire, y compris dans les services. Le mode d’accès par défaut du service reste celui des écritures.
- Après reconnexion, restauration d’une destination locale sûre de Maintenance, Réclamations internes ou administration des comptes portail clients. Les autres parcours gardent leur retour historique au bureau.
- Aucun rôle ajouté ; contrôle ROLE_ADMIN des comptes portail conservé ; contrôles CSRF conservés. Portail externe et isolation des comptes clients inchangés. SMTP, notifications, pièces jointes et tâches cron inchangés.

## Installation
Si V99.1 est installé, remplacer les trois fichiers suivants par ceux de cette archive :
- src/Service/Reclamation/GestionReclamations.php
- src/Controller/Reclamation/ReclamationsController.php
- src/Security/AppCustomAuthenticator.php

Si V99.1 n’est pas installé, fusionner également son correctif Maintenance ou le contenu de cette archive cumulative, sans supprimer les fichiers de l’installation. Conserver config/, vendor/, bin/, uploads et .env*. Le guide V99 reste applicable ; cette livraison ne contient pas une installation autonome complète.

Puis exécuter :
`php bin/console cache:clear --env=prod`
`php bin/console cache:warmup --env=prod`

Se déconnecter puis se reconnecter. Tester Réclamations Clients avec un compte habilité, puis avec « Se souvenir de moi », et vérifier qu’un compte sans rôle ne peut pas accéder au module. Une écriture doit toujours demander une connexion complète si la session a été restaurée automatiquement.

Aucune nouvelle migration V99.2. La migration audit V99 reste nécessaire pour une première installation de V99.

## Vérifications locales
- Syntaxe de 547 fichiers PHP sous PHP 8.4 WASM.
- 17 cas exécutés sur la méthode réelle de sélection de destination : modules autorisés, origine externe, traversée, caractères de contrôle et chemins non autorisés.
- Méthode réelle d’accès Réclamations avec doublures Security : lecture remember-me pour les 11 rôles existants, écriture refusée en remember-me, visiteur et ROLE_USER seul refusés, écriture administrateur pleinement connecté acceptée.
- Correctif Maintenance conservé et retesté : consultation remember-me, écriture authentification complète.
- Comparaison à V99.1 : exactement trois fichiers source modifiés ; archive rouverte, empreintes SHA-256 vérifiées, secrets .env* exclus.

Pas de test complet avec le firewall/configuration de votre production. Si la redirection persiste, transmettre l’URL exacte demandée et celle du bureau, le rôle du compte et la trace prod.log correspondante, en masquant les secrets. Vérifier alors aussi access_control et les éventuels gestionnaires de refus dans config/packages/security.yaml de votre installation, absent de l’archive fournie.
