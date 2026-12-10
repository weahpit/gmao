# Contrôles V101 — 11 décembre 2026

## Exécutés

- Analyse syntaxique PHP 8.4.28 : **556 fichiers PHP** de l'archive cumulative, sans erreur détectée (`TOKEN_PARSE`).
- Exécution des vrais services PHP V101 dans un environnement PHP isolé : première définition des rubriques, valeurs de réunion, refus des versions périmées, gel permanent après ouverture, transition Relecture, correction/additif AQ, refus AQ après clôture, correction ADMIN après clôture, refus des autres rôles, préparation d'invitations personnelles et export PPSX réel. Doctrine, sécurité et notifications ont été remplacés par des doubles de test : ce n'est pas un démarrage de Symfony.
- PostgreSQL isolé : exécution du SQL réel de la migration V101 et des écritures SQL capturées des services. JSON, rubriques persistantes, incréments de révision, corrections, déclencheurs d'audit V99, masquage email/contenu, suppression en cascade et rollback vérifiés. Pas de test réseau PostgreSQL de production, ni de stress/concurrence multi-connexions.
- Rendus des vrais templates V101 avec un moteur Twig JavaScript : 30 champs par défaut, formulaire Valeur/Observation, participant figé, correction AQ en Relecture, AQ en consultation après clôture, ADMIN encore modifiable, email personnalisé et échappement du texte. Cela ne remplace pas `lint:twig` avec Twig PHP/Symfony.
- Navigateur Chromium : commande native Développer/Réduire (5 puis 30 rubriques), absence de textarea participant après gel, AQ fermé sans correction/upload, absence de débordement horizontal de la page sur ordinateur et sur une vue participant mobile. Les tableaux larges restent à défilement horizontal interne sur mobile.
- PPSX généré par le vrai exporteur PHP avec une image **de test non officielle** : ZIP valide, XML lisibles, 6 diapositives, textes présents et logo incorporé identique au fichier de test. Ce logo n'est pas livré dans l'application.
- Ouverture du PPSX dans LibreOffice Impress, conversion de contrôle en PDF : 6 pages, pas de page vide inattendue ; inspection visuelle des six diapositives et de quatre vues de préparation/direction/mobile. Pas de défaut critique de clipping, recouvrement ou texte illisible observé sur ces données de démonstration.
- Découpage de champs longs : reconstitution complète d'une valeur de 4 000 caractères après découpage, sans troncature. L'affichage dans PowerPoint reste à vérifier sur les données réelles, notamment les textes très longs.
- Revue du code : contrôles compte-rendu/WhatsApp ajoutés ; route WhatsApp corrigée pour ne pas doubler le préfixe ; opérations d'écriture historiques synchronisées avec les transitions par verrouillage de la réunion ; contrôles AQ réévalués après verrouillage ; nettoyage des documents privés après suppression validée ; noms explicites des colonnes V101 ; menus et commandes AQ après clôture alignés sur les droits serveur.
- Archive finale rouverte, intégrité ZIP et empreintes SHA-256 du manifeste vérifiées ; comparaison des fichiers de V100 pour confirmer la base cumulative et absence de fichiers supprimés.

## Non exécutés / limites

- Aucun démarrage complet Symfony : `config/`, `vendor/` et `bin/` ne font pas partie des sources fournies.
- Aucun `lint:container`/`lint:twig` Symfony, migration sur la base utilisateur, validation de la stratégie sécurité réelle, test multi-utilisateurs concurrent réel ou déploiement LWS.
- Aucun mail SMTP réellement envoyé, aucune réception Outlook/Gmail vérifiée ; aucun envoi WhatsApp confirmé ; aucun PowerPoint Microsoft ouvert.
- Le contrôle isolé des services n'est pas un test HTTP complet des contrôleurs, uploads et sessions. Vérifier les vrais comptes AQ/Admin, les règles `access_control`, CSRF, les limites d'upload, le stockage et les téléchargements sur l'installation complète.
- Les réunions historiques ne sont pas rétroconverties. La liste des destinataires est celle de REU_INVITATION à la création ; aucun écran d'ajout tardif d'invité, révocation de jeton ni changement de rubriques par défaut n'est fourni.
- Le logo officiel doit être fourni par l'utilisateur. Les documents chargés ne sont pas automatiquement rendus dans le diaporama. L'export est limité à 500 pages.

**Conclusion : archive finalisée et contrôlée en environnement isolé ; validation fonctionnelle en préproduction nécessaire avant mise en production.**
