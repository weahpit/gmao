# Contrôles V106

## Réalisés

- Analyse syntaxique PHP 8.4.28 de 573 sources/tests.
- Exécution du véritable contrôleur de création avec doubles de framework/base : réunion conservée sans destinataire, Admin connecté via session mémorisée, dates invalides/inversées, lieu supérieur à 150 caractères, maintien de la saisie et migration absente.
- Régression V104 des contrôleurs : notification individuelle/globale, isolation du propriétaire, CSRF, inscription, historique, compte rendu chargé et suppression Admin/transaction/fichiers.
- Exécution du véritable contrôleur de téléchargement personnel avec service doublé : appartenance au compte, version non publiée refusée, en-têtes privés.
- Services réels de PDF et de stockage exécutés avec TCPDF 6.8.0 correspondant à composer.lock, doubles de framework/base : PDF UTF-8 réel, génération, publication, téléchargement, révision, dépublication lors de régénération, formulaire périmé refusé, rollback de stockage, AQ après clôture refusé, Admin autorisé, schéma manquant et intégrité SHA-256.
- Exemple réel de 1 page et PDF de 5 pages avec texte long : extraction vérifiée, accents/valeurs/additifs présents, les 220 paragraphes longs et l’additif final conservés. Revue visuelle de l’exemple et des deux premières pages du texte long : pas de clipping, chevauchement ou contenu illisible constaté sur ces pages.
- PostgreSQL isolé PGlite : migration V106, requête UPSERT réelle, octets PDF persistés, publication, remplacement/dépublication/révision, cascade et rollback.
- Véritables templates Twig rendus : saisie/échappement/limites de création, génération/publication/révision, lecture seule, migration absente, invitations tardives et bouton personnel réservé aux versions publiées.
- Régression V102/V103/V105 : services réunion, gel, rôles, pagination intégrale, couvertures, export PPTX/PPSX ZIP natif et repli, dates de production et classement des participants.
- Archive cumulative réouverte, intégrité ZIP et empreintes contrôlées ; fichiers V105 non modifiés conservés ; configuration privée, dépendances et caches exclus.

## Limites

Pas de conteneur Symfony complet, de DQL Doctrine ou de déploiement LWS exécuté ; les contrôleurs sont testés avec doubles. La cause du refus observé en production n’est pas prouvée par un journal serveur. Aucun envoi SMTP réel. La nouvelle action de programmation tardive des invitations est contrôlée par analyse structurelle et les services existants ; pas de test bout-en-bout sur la file de production. Le logo utilisé dans l’exemple PDF est un logo technique de test, pas un logo société inventé.

## Recette sur votre installation

1. Créer une réunion sans destinataire : succès et avertissement, pas d’annulation. Refaire avec destinataires actifs : invitations programmées. Vérifier la connexion Admin/AQ mémorisée, le CSRF et la conservation des valeurs en cas d’erreur.
2. Configurer un nouveau destinataire, programmer les invitations manquantes deux fois avant ouverture : pas de double invitation ni perte des liens/valeurs existants. Après ouverture, action refusée.
3. Saisir les contributions, générer et relire le PDF, vérifier tous les points et le logo officiel si disponible. Le PDF chargé doit rester présent.
4. Avant publication : aucun téléchargement participant. Après publication : lien dans Mes réunions ; un autre compte reste refusé.
5. Régénérer : nouvelle révision et dépublication, puis republier. Essayer un ancien formulaire de publication : refus explicite.
6. Après clôture : AQ lecture seule, Admin peut régénérer/publier. Supprimer la réunion : instantané supprimé en cascade.
