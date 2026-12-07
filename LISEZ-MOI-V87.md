# CITRAC — V87 cumulative : réclamations et SMTP LWS

Base : votre archive actualisée `CitracGmao.zip`, contenant les évolutions V86. Les modules, migrations et fichiers applicatifs reçus sont conservés, hormis les quatre fichiers d’environnement exclus pour la sécurité. Les résultats historiques V85/V86 ne sont pas des tests réexécutés V87.

## Réclamations : nouveau bureau de traitement

- Style vert forêt, en-tête du ticket, métadonnées, cartes de conversation, notes internes distinguées, fichiers joints et panneaux de réponse, statut et affectation.
- Présentation adaptée au bureau et au mobile ; styles limités aux réclamations. Historique et pagination existants conservés.
- Barre de mise en forme dans la description initiale, la réponse et le motif de traitement : gras, italique, souligné, titre, listes, numérotation, citation, code, retrait de mise en forme et aperçu. Raccourcis Ctrl/Cmd+B/I/U, compteur et limite de caractères.
- Éditeur léger basé sur du texte balisé avec aperçu, **pas un traitement de texte Word ni un éditeur HTML libre**. Les boutons insèrent des marqueurs et le rendu historique restitue les formats autorisés. Les marqueurs comptent dans les plafonds de 10 000/2 000 caractères.
- Aucun HTML utilisateur n’est exécuté. Le serveur échappe le texte avant de construire seulement des balises de mise en forme fixes, sans liens, images, événements ou styles utilisateur. L’aperçu local crée des nœuds texte, jamais du HTML brut.
- Les anciennes conversations restent en TEXTE ; les nouvelles compositions enrichies portent le format MARKDOWN. Sans JavaScript, saisie simple et envoi restent possibles.
- Les statuts proposés correspondent aux transitions du ticket ; l’autorisation serveur existante reste décisive. Les saisies de réponse/motif sont conservées lorsque le formulaire est réaffiché après une erreur, mais les fichiers doivent être sélectionnés à nouveau.

## Plusieurs fichiers côté client

Les formulaires client et interne acceptent plusieurs pièces jointes : jusqu’à 20, 20 Mo par fichier, avec liste des noms et tailles. Le serveur vérifie les fichiers reçus ; avec JavaScript actif, leur nombre attendu est envoyé pour détecter une troncature par PHP. Les anciens téléchargements simples, l’index de chaque pièce et l’isolation inter-client restent conservés. Le formulaire de création et celui de réponse utilisent le même contrôle.

Après un refus ou une interruption d’envoi, sélectionner à nouveau les pièces. Le navigateur ne peut pas rétablir automatiquement des fichiers locaux. Vérifier `upload_max_filesize`, `post_max_size`, `max_file_uploads` et les limites du proxy/hébergement. Pour accepter 20 documents de 20 Mo, le plafond total doit dépasser 400 Mo ; sinon envoyer moins de documents. Configurer par exemple max_file_uploads à 100 pour permettre au code de refuser proprement les sélections dépassant 20 plutôt que de les tronquer avant validation.

## LWS : configuration préparée, secret uniquement sur le serveur

Le worker de réclamations utilise désormais un transport dédié :

- Hôte : **mail.ndiasoft.com**
- Port : **465**
- Sécurité : **SSL/TLS implicite (smtps)**, validation des certificats conservée.
- Authentification : **support.citrac@ndiasoft.com**
- Expéditeur par défaut : **support.citrac@ndiasoft.com**.

Le vrai mot de passe est lu exclusivement dans `CITRAC_LWS_SMTP_PASSWORD` sur le serveur. Aucune valeur illustrative ou réelle n’est livrée. Le code encode automatiquement les caractères spéciaux pour construire le DSN en mémoire. Ne pas pré-encoder le mot de passe dans cette variable.

Configurer `CITRAC_LWS_SMTP_PASSWORD` via l’environnement PHP/console de l’hébergement, un secret Symfony déployé selon votre procédure ou un fichier `.env.local` **qui reste uniquement sur le serveur et hors de la racine publique**. Ne pas transmettre le secret en argument de commande, dans l’archive ou dans un compte rendu. Si votre gestionnaire de secrets Symfony n’expose pas le secret dans `$_ENV`/`$_SERVER`/getenv, l’injecter dans l’environnement effectif utilisé par le worker : le code dédié lit ces trois sources.

`RECLAMATIONS_MAIL_FROM` permet de remplacer l’expéditeur ; si absent, l’adresse support est utilisée. `RECLAMATIONS_NOTIFY_TO` conserve le rôle d’adresses internes supplémentaires, facultatif. Ne pas y placer de contacts d’autres clients.

Le mailer global et les transports Messenger des autres modules ne sont pas redirigés vers LWS. Le worker utilise le SMTP synchrone dédié pour ne pas confondre dépôt dans Messenger et acceptation SMTP.

### Test puis envoi automatique

Après installation et configuration du secret, effectuer sur le serveur un seul test vers une adresse de recette autorisée :

```
php bin/console app:reclamations:test-mail-lws --env=prod --to=ADRESSE_DE_RECETTE
```

Remplacer ADRESSE_DE_RECETTE par votre adresse. Un succès signifie uniquement acceptation SMTP ; contrôler la réception, les indésirables et SPF/DKIM/DMARC.

Configurer une tâche planifiée LWS, idéalement chaque minute :

```
php bin/console app:reclamations:envoyer-notifications --env=prod --limit=50
```

Le mot de passe doit être accessible aussi au PHP utilisé par la tâche planifiée. La file PostgreSQL V86 est conservée : un nouveau message public notifie les contacts actifs du client et les collaborateurs habilités ; une note interne ne notifie pas le client ; l’auteur réel est exclu et les adresses dédupliquées. Création, statut, affectation et événements automatiques sont également des messages et peuvent générer des notifications distinctes. Les erreurs SMTP restent en attente avec nouvelles tentatives. Garantie au moins une fois : un arrêt entre acceptation SMTP et commit peut produire un doublon. Il n’y a pas d’envoi réel tant que le secret et la tâche planifiée ne sont pas configurés.

## Déploiement

1. Sauvegarder base, code, configurations et fichiers privés, puis tester sur copie.
2. Fusionner le ZIP, **sans remplacer intégralement** `assets/`, `public/` ni `config/`. La source reçue contient des configurations mais pas `public/`, `vendor/`, `bin/console` ni les assets historiques ; conserver les éléments existants sur votre installation.
3. Vérifier les versions réellement installées avec Composer et les prérequis de votre lock. Aucun changement de dépendances Composer n’est imposé par V87.
4. Installer les migrations antérieures manquantes, notamment V86. Nouvelle migration : `DoctrineMigrations\Version20261208170000`, ajout de `format_contenu` avec défaut TEXTE et contrainte TEXTE/MARKDOWN. Prévisualiser puis appliquer selon la procédure Doctrine habituelle. Aucune conversion/destruction des messages anciens.
5. Vérifier l’enregistrement automatique des services, filtre `rc_rich`, nouvelles commandes et mapping. Exécuter `php bin/console lint:container --env=prod`, `php bin/console lint:twig templates/reclamations --env=prod` et `php bin/console doctrine:schema:validate --env=prod`.
6. Déployer `assets/reclamations-v87.js` et `.css`, puis `php bin/console asset-map:compile --env=prod` selon votre déploiement. Conserver les assets historiques nécessaires à l’importmap. L’entrée `reclamations-v87` est ajoutée sans retirer les entrées existantes. Pas de CDN pour cet éditeur. Vérifier la politique CSP de l’installation : autoriser l’importmap Symfony selon sa configuration et les modules locaux, sans ajouter de gestionnaires inline ni de wildcard injustifié.
7. Vider le cache, recharger le navigateur ; tester français/anglais, mobile, formulaires et pièces jointes, rôles et CSRF, envoi/réception LWS et cron.

## Vérifications de cette livraison

Voir `CONTROLES-V87.json` et `RECETTE-V87.md` pour le détail exact.

Réalisé ici : inventaire/diff source, analyse syntaxique structurelle PHP (parseur, sans interpréteur), syntaxe JavaScript par Node, structures Twig ciblées, YAML, vérification du branchement des formats et téléchargements, sept tests navigateur sur maquette de recette utilisant le CSS/JS livrés, revue visuelle bureau/mobile, intégrité et empreintes du ZIP, exclusion des fichiers d’environnement et contrôle des DSN avec identifiants. Cinq tests PHPUnit de formatage sont fournis, non exécutés.

Non réalisé ici : `php -l`, exécution PHP/Symfony, vrai rendu/lint Twig, mapping Doctrine, migration/requêtes PostgreSQL, droits/CSRF HTTP réels, tests PHPUnit, upload serveur, compilation AssetMapper, SMTP LWS et réception, configuration du serveur/cron et déploiement. Les screenshots de recette ne sont pas des captures de votre base de production. **Configuration LWS préparée dans le projet ; pas installée ou testée sur votre serveur.**
