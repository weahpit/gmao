# CITRAC GMAO — V77 : suivi documentaire groupé et clôture protégée

Cette version est construite sur la V76 appliquée à votre archive actualisée. Elle conserve les évolutions déchargements, campagnes et historique des lots. Voir MANIFESTE-V77.json pour les modifications V76 → V77.

## 1. Enregistrement documentaire en masse
Dans le suivi documentaire d’un dossier ouvert :
1. Choisir les fichiers pour les lignes souhaitées (une ligne par document).
2. Sélectionner l’approbation : Conserver, APPROUVÉ, NON APPROUVÉ ou POUR APPROBATION.
3. Cocher « Marquer transmis » si la transmission doit être enregistrée maintenant.
4. Cliquer « Envoyer / enregistrer la sélection en masse ».

Un choix de fichier, d’approbation ou de transmission sélectionne automatiquement la ligne. « Tout sélectionner » et « Tout désélectionner » restent disponibles. Les lignes non sélectionnées ne sont pas modifiées. Le serveur refuse un fichier choisi pour une ligne non cochée afin de ne pas l’ignorer silencieusement.

Les chargements, approbations et transmissions peuvent être envoyés ensemble ou par étapes. Une nouvelle version remet l’approbation en attente et annule l’ancienne transmission, puis les choix explicites de la même ligne sont appliqués. Il est donc possible de charger + approuver + transmettre en un enregistrement.

**La transmission est un enregistrement de remise documentaire effectuée hors application, pas un envoi de courriel.** Aucune adresse destinataire ou configuration SMTP n’était fournie. Cette évolution ne prétend pas livrer automatiquement les fichiers au client ou à la banque.

Les contrôles serveur imposent un fichier pour approuver, et un fichier chargé/approuvé pour transmettre. Sans nouvelle version, une pièce déjà transmise ne peut pas être requalifiée. Réenregistrer une transmission déjà enregistrée ne change pas sa date. L’appartenance des documents au dossier est vérifiée sous verrou.

Le lot est traité dans une transaction tout-ou-rien : une ligne invalide annule la validation du lot, et les fichiers nouvellement stockés sont nettoyés après échec. Les anciennes versions ne sont nettoyées qu’après validation, si elles ne sont plus référencées. Les formats privés et limites de 20 Mo par fichier sont conservés.

### Limites LWS
- Maximum applicatif : 100 lignes et 100 Mo de fichiers par envoi.
- Les limites PHP/LWS peuvent être inférieures : vérifier upload_max_filesize, post_max_size, max_file_uploads, max_input_vars, temps de traitement et stockage disponible.
- Le marqueur de fichier attendu permet de signaler certains fichiers absents de la requête (notamment une limite max_file_uploads), au lieu de modifier silencieusement l’ancien document.
- Si un lot est trop volumineux, le répartir en plusieurs envois. Ne pas augmenter aveuglément les limites du serveur.
- En cas d’erreur ou de délai dépassé, actualiser le suivi et vérifier les journaux avant de renvoyer le lot.

## 2. Retirer une ligne du dossier
Chaque ligne d’un dossier ouvert possède une case « Confirmer le retrait » puis un bouton « Retirer la ligne ».

Le document est détaché de ce dossier : il disparaît de sa liste, de ses compteurs et de son avancement. Le modèle documentaire n’est pas modifié. Pour préserver les informations, la ligne technique, ses métadonnées et son fichier restent en stockage privé ; le téléchargement d’un document détaché est refusé par le contrôleur. L’action est journalisée avec dossier, OT, document et auteur. Ce n’est pas une purge définitive du fichier.

Le recalcul utilise le service existant de l’application : total des étapes + documents actifs, réalisé des étapes + documents transmis. Retirer un document non transmis peut augmenter le pourcentage ; retirer un document transmis peut le diminuer. La règle existante d’une liste vide/non initialisée empêchant d’atteindre artificiellement 100 % reste inchangée.

Modifier ensuite le dossier ne réinitialise plus automatiquement une liste documentaire vidée volontairement. La réinitialisation depuis le modèle reste une action explicite du suivi.

## 3. Dossier clôturé : administrateur seul pour réouvrir
- Le bouton de réouverture n’est présenté qu’au ROLE_ADMIN.
- Le contrôleur refuse aussi les demandes de réouverture d’un autre profil, même fabriquées manuellement.
- Le service métier applique à nouveau les droits sous verrou de dossier.
- Le formulaire indique explicitement « cloturer » ou « rouvrir » : un double envoi du bouton Clôturer ne bascule pas involontairement le dossier en ouvert.
- La clôture reste disponible aux profils DL et Shipping, et à l’administrateur.
- Un dossier clôturé reste en lecture seule pour le suivi : pas de chargement, approbation, transmission ni retrait, même pour l’administrateur avant réouverture.

## 4. Installation
1. Sauvegarder la base ET les fichiers, puis tester sur une copie avant production.
2. Fusionner les fichiers `src/`, `templates/` et les assets `public/` livrés avec votre installation ; ne pas remplacer ou effacer tout votre dossier public. Conserver les images, téléversements, bibliothèques et index.php.
3. Conserver .env.local, composer.json/composer.lock, vendor et votre configuration.
4. Vider le cache de production selon la procédure habituelle, puis Ctrl+F5 pour les assets.
5. V77 ne contient aucune nouvelle migration SQL. Elle suppose les migrations métier/V76 installées. Si vous venez d’une version antérieure, suivre LISEZ-MOI-V76.md et effectuer la mise à niveau V76 sur la copie d’abord.

Avec accès console, vérifier notamment :
```bash
php bin/console lint:container --env=prod
php bin/console lint:twig templates --env=prod
php bin/console debug:router --env=prod
php bin/console cache:clear --env=prod
```

## 5. Recette sur votre copie
- Deux documents : charger leurs fichiers, approuver et transmettre en un seul envoi ; vérifier fichiers, dates et auteur.
- Charger sans approuver, puis approuver/transmettre dans un second envoi.
- Sélectionner une pièce sans fichier pour approbation : le lot doit être refusé sans validation partielle.
- Charger une nouvelle version d’une pièce transmise : vérifier la remise à zéro de son état, puis la nouvelle approbation/transmission.
- Retirer une ligne non transmise, puis une ligne transmise : vérifier liste, compteurs et avancement dans le suivi, la liste OT et la fiche dossier.
- Retirer toutes les lignes puis modifier le dossier : la liste ne doit pas réapparaître automatiquement.
- Clôturer en Shipping/DL : aucun bouton de réouverture. Une requête directe de réouverture doit aussi être refusée. En administrateur : réouverture disponible.
- Vérifier chargement groupé avec les limites réelles du compte LWS.

## 6. Vérification réalisée / limites
Syntaxe statique de 490 fichiers PHP analysée ; 199 instructions SQL des migrations conservées analysées ; JavaScript vérifié syntaxiquement. Rendus Twig.js et tests navigateur du formulaire groupé : fichiers, approbation, transmission, sélection automatique, absence de formulaires imbriqués, lecture seule et affichage des boutons selon les rôles. Les principaux écrans ont été inspectés visuellement.

PHP/Symfony/Doctrine et PostgreSQL n’ont pas été exécutés ici. Les vérifications navigateur utilisent un contexte de recette, pas un serveur Symfony réel. L’exécution transactionnelle, les fichiers réellement téléversés et les droits métier de bout en bout doivent être validés sur votre copie avant mise en production.
