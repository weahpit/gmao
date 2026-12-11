# Contrôles V104

## Tests locaux réalisés

- Analyse syntaxique PHP 8.4.28 : 562 fichiers (561 fichiers source et 1 test autonome V103).
- Exécution des nouveaux contrôleurs et services PHP avec doubles de framework/base : lecture individuelle, lecture globale, propriétaire, répétition, CSRF ; accès par preuve d’inscription de session ; projection des participants sans contacts ni jetons ; historique lié au compte et refus d’un autre compte ; PDF publié/non publié.
- Suppression : admin avec authentification mémorisée, retour 303 à la liste ; ordre verrouillage/suppression/flush/commit ; échec au commit et conservation du fichier ; CSRF avant transaction ; rôle AQ refusé.
- PostgreSQL isolé PGlite : requêtes réelles de marquage individuel/global, conservation de la première date et isolation par propriétaire. Migration V101, suppression en cascade des invitations et présences, rollback vérifiés.
- Régression des tests V102/V103 : services de réunion, conflit de révision, gel, rôles, diagnostics, correctifs RH/réclamations, export PPSX native ZIP et repli ZIP ; 30 rubriques, textes longs, préservation exacte et limites de pagination.
- Rendu des vrais nouveaux templates Twig : historique, détails, tables dépliables ; visibilité du PDF uniquement publié ; échappement des textes.
- Chromium : clic individuel puis global et mise à jour du badge avec réponses API simulées ; ouverture des tableaux ; tailles compactes, bleu Maintenance, maintien du rouge danger ; affichages mobiles sans débordement horizontal de page.
- Revue visuelle de six captures : notifications, détail, historique, Maintenance et deux vues mobiles. Pas de chevauchement ou contenu illisible constaté. L’aperçu Maintenance utilise la vraie feuille de style sur une structure représentative, pas une application Symfony exécutée.

## Limites

Pas de déploiement ou de recette sur Symfony/LWS réel ; aucune confirmation du motif exact de la redirection signalée en production. Les tests de contrôleurs utilisent des doubles ; le conteneur Symfony et le DQL Doctrine n’ont pas été compilés/exécutés en environnement réel. Pas d’envoi SMTP, pas de validation Microsoft PowerPoint.

## Recette sur l’installation

1. Notifications : deux comptes distincts, marquage individuel/global, badge, rechargement et conservation des dates ; tentative sur une notification d’un autre compte refusée.
2. Suppression : admin connecté normalement puis via « Se souvenir de moi », réunion ouverte et clôturée ; mauvais CSRF refusé ; vérifier cascades et nettoyage des fichiers. AQ refusé.
3. Inscription : avant inscription, aucun détail d’un autre participant ; après inscription, tableaux accessibles puis toujours accessibles après rechargement du même navigateur. Code d’accès toujours requis.
4. Historique : e-mail identique, casse et espaces de bord ; présence sans e-mail absente ; détail d’une autre personne refusé ; PDF non publié refusé même via URL directe.
5. Maintenance : bandeaux, cartes, tables et boutons sur les écrans réels, sur ordinateur/mobile, après actualisation du cache.
