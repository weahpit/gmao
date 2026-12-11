# Contrôles locaux V109

- Analyse syntaxique PHP 8.4.28 des sources et tests ; syntaxe du JavaScript contrôlée.
- Véritable service de recherche avec doubles de base/sécurité/routage : treize sources Admin, trois sources pour compte simple, modules non autorisés non interrogés, scopes réunion/maintenance/achats, contributions propres seulement, accents, caractères LIKE littéraux, URLs internes, UUID/catalogue invalides, compte bloqué et erreurs partielles.
- Véritable contrôleur de recherche avec doubles : JSON privé, fiche de consultation, 404 hors rôle, refus du compte bloqué.
- PostgreSQL isolé PGlite : les SQL émis par le véritable service exécutés sur treize tables de test ; bindings nommés, recherche sans accents, valeurs numériques/dates, scope utilisateur, propre contribution retrouvée et autre contribution refusée, visibilité Admin, jokers littéraux et projection sans jetons.
- Véritable contrôleur de notifications avec doubles : ouverture directe Admin/AQ, participant vers détail personnel, destinataire non inscrit vers consultation privée, notification d’autrui et CSRF refusés.
- Twig des pages de notification et fiche métier : informations attendues, absence de l’ancien bouton, nombres/dates de la fiche et texte échappé. Le moteur Twig de test JavaScript n’est pas le conteneur Symfony.
- Chromium avec le véritable bloc de recherche et son JavaScript/CSS, réponses réseau simulées : délai/minimum de saisie, groupes, clic clavier vers détail, rejet des liens externes/exécutables et affichage littéral, état vide/erreur, Échap et clic extérieur. Échap corrigé pour empêcher l’effacement natif du champ search de rouvrir la liste.
- Revue visuelle ordinateur et mobile de la liste : pas de chevauchement/clipping du contenu ou de texte illisible ; mesure navigateur sans débordement horizontal. L’habillage entourant le bloc est une démonstration, pas un tableau de bord Symfony réellement exécuté.
- Régression locale V104/V106/V107 : notifications, historique et téléchargements privés, création de réunion et suppression transactionnelle, ouverture/fermeture, tableau de bord.
- Régression V108 sur les services réels avec doubles et TCPDF : sauvegarde d’ordre, authentification mémorisée, préservation des originaux, CR complet, génération/publication/revision/rollback, police de secours et exports PPTX/PPSX antérieurs.
- Archive cumulative réouverte, contrôle CRC et empreintes des fichiers ajoutés/modifiés ; aucun fichier V108 supprimé. Configuration privée, dépendances et caches exclus.

## Limites

Pas de conteneur Symfony complet compilé, serveur LWS, SMTP réel ou session complète sur les données de votre installation. PostgreSQL utilise des tables synthétiques ; les champs projetés ont été rapprochés des entités et de la stratégie underscore mais doivent être vérifiés sur la base déployée. Le test Chromium utilise des réponses simulées, pas l’endpoint Symfony en production. Les performances sur une grosse base et les habilitations personnalisées de votre installation restent à valider. La recherche n’indexe pas les pièces jointes ni les modules hors catalogue.
