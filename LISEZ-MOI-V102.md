# CITRAC PROCESS — V102

Base : le projet actualisé `CitracGmao.zip` transmis le 11 décembre 2026. Les fichiers de ce projet sont conservés ; seules les corrections listées dans le manifeste sont appliquées. Le guide V102 prévaut sur les anciennes notices pour ces corrections.

## 1. Diaporama cacao PPSX

**Défaut confirmé dans l’archive :** le dossier `assets/` et donc le thème `assets/reunions/theme-cacao-v101.pptx` sont absents, alors que l’exporteur tente de lire ce fichier. Cela peut produire une exception serveur lorsque les autres prérequis sont réunis. Le thème est réintégré.

**Autres protections ajoutées :**
- Export ZIP natif lorsque l’extension PHP ZIP existe ; solution de secours intégrée sans ZIP, utilisant zlib pour lire le thème livré.
- Validation de la lecture du thème, du logo et de l’écriture du fichier temporaire ; suppression du temporaire également après échec de lecture du thème.
- Absence de logo : réponse 422 avec message système demandant de charger une image PNG/JPEG dans « Rubriques, corrections et documents ».
- Référence de logo dont le fichier a disparu : proposition de rechargement au lieu d’une tentative de lecture défaillante ; les logos locaux existants restent recherchés.
- Migration Réunions incomplète : réponse 503 et indication de migration V101. Problème d’export attendu (stockage/thème) : réponse 503 contextualisée, pas une erreur 500 opaque.

Le logo officiel reste à fournir si votre installation n’en possède pas. Aucun faux logo n’est livré. Le diaporama reprend les valeurs, observations et additifs ; les documents chargés ne deviennent pas automatiquement des slides. Limite inchangée : 500 diapositives.

## 2. Suivi des invitations — tableaux SM

Dans la page « Préparation · Rubriques des participants », chaque participant dispose d’un panneau natif **Dérouler / Rabattre**, indépendant des autres.

Le panneau affiche **Rubrique / Valeur / Observation participant / Additif AQ/Admin**, en tableau compact SM, avec état de validation et date de correction lorsqu’elle existe. Les panneaux sont rabattus au chargement ; ils fonctionnent aussi au clavier sans JavaScript. Une invitation sans rubriques est explicitement signalée. Le tableau large se défile à l’intérieur du panneau sur téléphone ; il ne déborde pas de la page. Aucun droit de modification ni verrouillage V101 n’est changé.

## 3. Onglet RH — couleurs et graphiques

La page accessible depuis le tableau de bord Direction/Admin est entièrement restylée :
- En-tête bleu/bleu clair, onglet RH accentué.
- 11 indicateurs : bleu, vert, rouge, gris, orange et bleu clair, avec fonds légers et accents contrastés.
- Filtre année et bouton **SM, 31 px** ; tableaux détaillés également SM.
- Quatre graphiques en barres SVG, sans dépendance JavaScript ou bibliothèque extérieure : sexe des actifs, service, type de contrat actuel et étape des candidatures de l’année.
- Chaque graphique comporte les nombres, une échelle relative à son maximum et un tableau détaillé déroulable. Les longues listes sont à défilement interne, sans suppression de catégories.

Les requêtes statistiques existantes sont conservées. Les données absentes restent **Indisponible**, et non zéro. Effectif et contrats décrivent la situation actuelle ; mouvements, absences, formations et candidatures utilisent l’année sélectionnée. Les droits restent ADMIN/DG ; ni salaire individuel ni donnée médicale n’est ajouté.

## 4. Réclamations — erreur 500

**Défaut confirmé :** le layout appelle `importmap('v')`, alors que la configuration ne déclare pas ce point d’entrée. Il est remplacé par **`reclamations-v87`**, déclaré dans `importmap.php`. Les fichiers JavaScript et CSS correspondants, eux aussi absents du projet transmis, sont restaurés. Un point d’entrée `app` minimal et son CSS sont présents pour satisfaire la configuration existante ; les styles et scripts métier conservés dans `public/` ne sont pas remplacés.

Le contrôle d’installation vérifie désormais les **colonnes nécessaires**, pas seulement l’existence des quatre tables. Si les versions V81/V86/V87 ne sont pas complètes, une page 503 d’installation est présentée avant la requête métier ; les éléments manquants sont visibles à l’ADMIN. Aucun CREATE/ALTER ni migration n’est lancé à l’ouverture des réclamations.

Sans journal de l’installation, on ne peut pas affirmer que ces défauts constituent toutes les causes de vos erreurs 500. Ils sont corrigés dans les sources ; la recette sur votre base reste nécessaire.

## 5. Descriptif des erreurs — message système Symfony

Les erreurs interceptées par Symfony comportent un encadré **Message système · Symfony**, avec une explication contextualisée : rendu Twig/modules, Doctrine/base, incompatibilité de type ou export. Pour les erreurs serveur, le type d’exception est affiché, ainsi que la référence ERR et l’heure corrélées au journal privé.

Le message brut, la requête SQL, les chemins serveur, tokens, mots de passe et traces ne sont jamais insérés dans la page. Le détail technique complet reste dans les journaux Symfony. Le panneau ne prétend pas exposer le message brut de l’exception : il en donne une interprétation sûre. Les erreurs gérées directement par LWS/Nginx/Apache avant Symfony ne peuvent pas être enrichies par ce correctif. Une page manuelle sans exception n’obtient pas de référence fictive.

Ne pas activer `APP_DEBUG=1` en production pour obtenir davantage de détails.

## Mise à jour

1. Sauvegarder fichiers et base ; tester d’abord en préproduction.
2. Fusionner le contenu de `CitracGmao_V102` avec l’installation existante, sans supprimer ce qui existe déjà. Conserver vos `.env*`, `vendor/`, `bin/`, données, uploads et réglages locaux. Les `.env*` sont volontairement exclus de l’archive livrée. `config/` vient de votre projet actualisé : comparer avant fusion si vous avez modifié ces fichiers sur le serveur depuis l’envoi.
3. Pas de nouvelle migration V102. Vérifier les migrations historiques Réclamations V81/V86/V87 et Réunions V101. Ne pas forcer la réexécution d’une migration déjà appliquée. Le contrôle de schéma aide à repérer une installation partielle.
4. La règle publique `/presence/rubriques/<jeton>` est ajoutée à votre sécurité avant le refus par défaut. Elle couvre uniquement les jetons personnels de 64 caractères ; les contrôles applicatifs restent actifs. La règle AQ/Admin des réunions est conservée. Les autres routes et hiérarchies de rôles ne sont pas ouvertes.
5. Sur l’installation Symfony complète :
   ```bash
   php bin/console doctrine:migrations:status --env=prod
   # Si des migrations requises sont encore en attente, après sauvegarde :
   php bin/console doctrine:migrations:migrate --no-interaction --env=prod
   php bin/console lint:twig templates --env=prod
   php bin/console lint:container --env=prod
   php bin/console cache:clear --env=prod
   php bin/console cache:warmup --env=prod
   php bin/console importmap:install --env=prod
   php bin/console asset-map:compile --env=prod
   ```
   `importmap:install` peut nécessiter un accès réseau pour les dépendances déclarées. Garder les paramètres et dépendances de votre installation. Ne pas remplacer l’ensemble de `public/` ou ses assets compilés par un dossier incomplet.
6. Vérifier que le compte PHP peut lire le thème et le logo, et écrire dans le stockage temporaire des réunions ; utiliser la racine web `public/`. PHP 8.4, mbstring, fileinfo et zlib attendus ; ZIP natif recommandé mais non obligatoire pour ce nouvel export. Ne pas appliquer de permissions globales 777.
7. Recharger le navigateur sans cache (Ctrl+F5).

## Recette sur votre serveur

- AQ/ADMIN : ouvrir une réunion, dérouler/rabattre plusieurs participants ; comparer toutes leurs valeurs et observations aux fiches de préparation.
- Charger le logo officiel ; cliquer sur PPSX ; ouvrir dans PowerPoint et vérifier logo, caractères, valeurs et pagination. Tester une réunion sans logo : indication explicite, sans erreur 500 opaque.
- ADMIN/DG : ouvrir RH depuis le tableau de bord, vérifier les couleurs, les contrôles SM, les quatre graphiques et leurs tableaux, puis changer d’année. Comparer les nombres avec votre base.
- Ouvrir les réclamations : afficher la liste, filtrer et ouvrir un ticket ; vérifier les fichiers CSS/JS compilés et l’éditeur sur Nouveau/Détail. Si une page d’installation apparaît, appliquer seulement les migrations réellement manquantes.
- En préproduction uniquement : provoquer une exception contrôlée et vérifier le panneau Symfony, le type et la référence identique dans le journal. Ne pas provoquer une erreur artificielle sur la production.

## Limites des contrôles

Les corrections ont été testées en environnement isolé (PHP, SQL PostgreSQL, rendus Twig JavaScript, Chromium, PPSX et LibreOffice). Aucun démarrage de votre installation Symfony, envoi SMTP, accès à votre base, test LWS ou ouverture Microsoft PowerPoint n’a été réalisé. Voir `CONTROLES-V102.md` et `MANIFESTE-V102.json`.
