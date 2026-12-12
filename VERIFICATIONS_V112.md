# Vérifications V112 — 11 décembre 2026

## Réussites locales

- Analyse syntaxique des 580 fichiers PHP de la livraison sous PHP 8.4.28 (runtime isolé) : aucune erreur de syntaxe détectée.
- Exécution des vrais services et contrôleurs V112 avec doublures de Doctrine, des repositories, de la session et des transports : inscription externe sans utilisateur, conservation de structure, email obligatoire, structure externe obligatoire, refus d’inscription après clôture, session de consultation, projection de présence sans contacts ni signatures.
- Sélection côté serveur : utilisateur actif/non bloqué, numéro de profil ivoirien normalisé, formats internationaux, rejet des numéros invalides, email normalisé, refus d’une sélection extérieure à la réunion, refus de destinataire absent ou sans email, contrôle de consentement extérieur pour l’API.
- File : programmation individuelle, soumission identique dédoublonnée, mailer simulé exécuté une fois, message accepté non renvoyé au passage suivant. Contrôleur AQ de diffusion après clôture, refus CSRF et refus d’autorisation simulés.
- Transport WhatsApp : désactivation sans paramètres et requête simulée au format officiel Meta avec template et token bearer. Aucune connexion à Meta.
- SQL réellement capturé depuis la migration et les services, exécuté dans PGlite (moteur PostgreSQL embarqué) : création des colonnes/tables/index, insertion de contact, programmation et mise à jour des statuts, contrainte de dédoublonnage, annulation transactionnelle et suppression en cascade.
- Rendu des trois fragments Twig nouveaux : diffusion AQ/Admin, invitations WhatsApp et liste de présence d’un inscrit. Vérification d’absence de cases précochées, désactivation email/numéro manquant, modes manuel/API, échappement et absence de coordonnées privées dans la liste publique.
- Trois aperçus Chromium contrôlés visuellement : pas de chevauchement, de texte illisible ou de débordement horizontal. CSS représentatif pour ces fragments, et non rendu de la véritable application Symfony. La liste de présence a également été rendue dans une largeur mobile de 390 px.
- Comparaison avec le dernier ZIP fourni : huit fichiers existants modifiés, dix fichiers applicatifs ajoutés, aucun fichier source supprimé. Les dossiers fournis sont conservés intégralement.

## Limites et validations restant à faire

La base fournie ne contient pas l’environnement Symfony complet. Aucune installation Symfony réelle, validation du conteneur/ORM, exécution sur PostgreSQL serveur, tâche LWS, envoi SMTP réel, consommation Messenger réelle ou livraison Meta n’a été testée. Les doublures vérifient les chemins fonctionnels mais pas les comportements complets du framework, des attributs de sécurité et de la connexion Doctrine.

Le SQL a été validé avec un schéma minimal de référence : vérifier la migration et le schéma existant sur votre environnement. Le rollback SQL local a été testé ; la transaction complète de clôture/flush/file sur votre Doctrine réel reste à valider.

La publication des CR et leurs droits existants ont été conservés. Tester les deux versions de PDF jointes sur serveur. Les interfaces globales préexistantes n’ont pas toutes été rendues ou retestées. Les aperçus ne constituent pas une validation du thème complet.

La confirmation d’acceptation ne signifie pas livraison ; aucun webhook Meta de livraison/lecture n’est livré. Les erreurs ou interruptions incertaines doivent être vérifiées chez le fournisseur avant une nouvelle demande. Aucun test réel de reprise après coupure réseau/processus n’a été effectué.

Les tests et les aperçus techniques ne sont pas inclus comme application de production. La documentation d’installation et la liste de changements sont incluses dans l’archive.
