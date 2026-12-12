# Vérifications V114 — 12 décembre 2026

## Contrôles locaux réussis

- Analyse syntaxique de **586 fichiers PHP** de l'archive cumulative, sous PHP 8.4.28 isolé.
- Exécution des vraies méthodes PHP modifiées et nouvelles, avec doublures des dépendances Symfony/Doctrine :
  - Structures : saisie, sélection/réutilisation, création d'un libellé supplémentaire, normalisation des espaces, doublons insensibles à la casse, longueur et caractères de contrôle, obligation de précision sous Autres et effacement lors du retour à CITRAC.
  - Filtres employés : Actif en l'absence de paramètre, Tous les statuts explicite et sélection d'un autre statut. Défaut des contrats contrôlé dans le fichier contre la constante existante En cours.
  - Types de pièces : création, réutilisation et refus d'un libellé historique en double ; code personnalisé conservé, libellé porté par le document, maintien des types historiques et remise à zéro du libellé lors du changement de type.
  - Recrutement : sélection d'un candidat existant sans réécriture ni duplication du dossier, rejet des candidats non libres, identifiants invalides, offres non publiées et doublons candidat/offre ; création classique d'un nouveau candidat maintenue.
  - Vivier : enregistrement effectif d'un dossier spontané sans offre ni recrutement ; contrôles CSRF et accès RH.
  - Référentiels : création via le contrôleur, contrôles CSRF et accès RH.
  - Migration : SQL capturé depuis la vraie migration et garde de retour arrière testée.
- Exécution des migrations V113 puis V114 dans **PGlite**, moteur PostgreSQL embarqué : préservation des anciens employés/documents, nouvelles colonnes nulles par défaut, structures personnalisées, libellés des types, unicité par famille insensible à la casse et aux espaces, contraintes de famille/libellé, rollback transactionnel et maintien du libellé sur le document indépendamment du référentiel.
- Nouvelle exécution de la recette PHP V113 : états configurables, contraintes métier, journaux, géométrie et conflits du plan, structures principales, calculs CV et priorité apurement. Le scénario de modification Autres a été adapté pour fournir la précision maintenant obligatoire.
- Compilation de **22 templates avec Twig.js**, rendu de **15 pages** depuis les vrais templates, vérification des libellés et options : structure Autres, postulant sélectionné, types, dépôt documentaire et vivier sans offre notamment.
- Contrôles Chromium : postulant existant sélectionné, formulaire de candidature valide sans identité saisie lorsque le dossier est réutilisé, valeur/liste de structures et absence de débordement horizontal du formulaire de candidature à 390 px.
- Contrôle visuel de six captures finales : formulaire employé Autres, candidature, types, dépôt documentaire, postulant spontané et candidature mobile. Aucun chevauchement, contenu manquant ou texte illisible observé.
- Inventaire comparatif de la V114 avec la V113 et vérification binaire de chaque entrée de l'archive finale. Aucun fichier de la V113 supprimé. Les fichiers ajoutés/modifiés sont dans CHANGEMENTS_V114.txt ; INTEGRITE_V114.sha256 couvre la livraison.

## Limites et vérifications restantes

Les tests PHP emploient des doublures, pas le conteneur Symfony réel, les repositories complets ou les métadonnées Doctrine réelles. Twig.js est une vérification locale complémentaire et ne remplace pas la compilation PHP Twig en production.

PGlite a exécuté le SQL avec un schéma de test minimal, pas votre PostgreSQL serveur ni vos données. La concurrence entre sessions, la découverte effective des migrations et les adaptations propres à votre installation doivent être testées sur le serveur.

Les aperçus emploient Bootstrap et une base allégée ; ils ne reproduisent pas toutes les surcharges de la navigation et du thème de production. Le formulaire de structure montre la précision Autres en permanence, sans dépendance à un script : elle est contrôlée côté serveur seulement lorsque ce choix est utilisé.

Les téléchargements réels, l'optimisation des pièces téléversées, le stockage de production et le générateur PDF employé n'ont pas été exécutés. Les données du PDF emploient le libellé de structure existant, désormais personnalisé, mais le PDF final reste à vérifier sur l'application.

Aucune installation Symfony/LWS, connexion PostgreSQL de production ou recette avec les comptes et fichiers réels n'a été réalisée. La procédure et les scénarios serveur figurent dans INSTALLATION_V114.md. Les documents V113 sont conservés comme historique ; leurs assertions portent sur la version V113, non sur une nouvelle recette serveur V114.
