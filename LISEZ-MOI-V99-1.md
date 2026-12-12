# CITRAC PROCESS — V99.1 : accès Maintenance

Cette mise à jour cumulative conserve V99. Le correctif d’accès porte seulement sur GmaoController et AppCustomAuthenticator.

## Diagnostic depuis le code fourni
Le contrôleur GMAO exigeait IS_AUTHENTICATED_FULLY pour toutes les pages, y compris les lectures. Une session « Se souvenir de moi » pouvait donc nécessiter une reconnexion. L’authentificateur ignorait la destination demandée et renvoyait toujours au tableau de bord. Cette combinaison peut expliquer le symptôme ; aucune trace HTTP de votre serveur ne confirme encore la cause exacte.

## Correctifs
- Consultation GMAO autorisée avec une session authentifiée « Se souvenir de moi ».
- POST et autres opérations non sûres : authentification complète toujours obligatoire.
- Après reconnexion : reprise de la destination Maintenance demandée, uniquement si locale et sûre. Les autres parcours conservent leur retour historique au tableau de bord.
- Aucun rôle métier, contrôle CSRF, droit de modification ou filtre d’accès aux dossiers supprimé.

## Installation
Sauvegarder puis fusionner avec l’installation existante, sans remplacer les secrets, config/, vendor/ ou uploads. Si V99 est déjà installé, les deux fichiers modifiés suffisent :
- src/Controller/Maintenance/GmaoController.php
- src/Security/AppCustomAuthenticator.php

Exécuter `php bin/console cache:clear --env=prod`, puis `php bin/console cache:warmup --env=prod`. Se déconnecter puis se reconnecter. Vérifier Pilotage maintenance, Dossiers, Équipements, Planning et Préventif. Tester aussi une consultation après reconnexion automatique « Se souvenir de moi » et une écriture exigeant la reconnexion complète.

Pas de nouvelle migration V99.1. La migration audit V99 reste nécessaire si V99 n’a pas encore été installé.

## Contrôles
547 fichiers PHP analysés syntaxiquement sous PHP 8.4 WASM. Méthode réelle de sélection de destination testée sur 11 cas (URL locale, origine externe, traversée, caractères de contrôle). Méthode réelle du contrôleur testée avec doublures : lecture remember-me, écriture authentification complète. Archive rouverte et empreintes vérifiées.

Aucun test complet sur votre Symfony/firewall de production. Si le retour au tableau de bord persiste, transmettre l’URL exacte avant/après le clic, le rôle du compte et l’extrait du journal prod.log au même instant, en masquant les secrets. Il faudra alors examiner aussi les règles access_control du security.yaml de votre installation, non fourni dans la base.
