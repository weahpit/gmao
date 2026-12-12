# CITRAC GMAO — V112

## Fonctionnalités

- Inscription des participants CITRAC et des personnes d’une autre structure sur le lien public existant, sans compte utilisateur. Email obligatoire pour toute nouvelle présence ; nom de structure obligatoire pour les externes. Signature et contrôle de la session d’inscription conservés.
- Liste de présence consultable par les inscrits depuis le navigateur utilisé pour leur inscription : nom, service ou structure, heure d’arrivée. Pas d’emails, de téléphones ni de signatures dans cette liste. L’inscription est reconnue par la session du navigateur, pas par un espace utilisateur externe permanent.
- AQ/Admin sélectionnent explicitement les présents à contacter dans « Clôture et diffusion aux présents ». Les emails manquants des anciennes présences sont corrigibles dans cet écran. Aucun destinataire coché par défaut ; aucune diffusion automatique à tous les invités.
- Clôture et programmation des mails dans une transaction, avec verrouillage de la réunion. Pour les réunions à rubriques, fermer les inscriptions vers Relecture avant de clôturer. L’AQ peut programmer les mails après clôture sans obtenir un droit de modification des rubriques clôturées.
- Un mail individuel par adresse sélectionnée ; dédoublonnage des adresses. Texte d’accompagnement et compte rendu facultatif, uniquement s’il est publié (CR généré ou PDF chargé, maximum 15 Mo). Le lien envoyé ne dispense pas des contrôles d’accès existants.
- WhatsApp : sélection d’utilisateurs actifs/non bloqués, numéro `User.mobile`, et contacts extérieurs rattachés à la réunion. Les numéros de profils ivoiriens de dix chiffres commençant par zéro sont préfixés par 225 ; les contacts saisis doivent utiliser l’indicatif international.
- Invitation extérieure distincte de la présence : ajouter un contact ne crée pas une présence et ne signe pas à sa place.
- Mode manuel : un lien WhatsApp par destinataire, envoi à confirmer dans WhatsApp. Mode automatique : API officielle Meta, modèle approuvé, consentement explicite, traitement de la file.

## Périmètre de livraison

Archive cumulative basée sur le dernier `CitracGmao.zip` fourni, et non sur l’archive V111 précédemment livrée. Elle contient les dossiers `assets/`, `src/`, `templates/` de cette base et les changements V112. Le fichier `CHANGEMENTS_V112.txt` identifie les différences.

L’archive source ne contient pas `composer.json`, `config/`, `vendor/`, la configuration du serveur ni les fichiers de production. La livraison n’est donc pas une installation Symfony autonome : fusionner les dossiers dans l’application existante, sans supprimer ses autres fichiers, ses configurations, médias, secrets ou bibliothèques. Les fonctionnalités préexistantes (réunions dans Mon espace, publication privée des CR, recherche à périmètre contrôlé) ne sont pas remplacées par un accès global.

## Installation

1. Sauvegarder la base PostgreSQL et les fichiers ; prévoir une courte maintenance.
2. Fusionner le contenu de l’archive dans l’application existante.
3. Vérifier les services Symfony usuels : Doctrine ORM/DBAL/Migrations, Mailer, HttpClient, Console, Twig et Security. Le projet doit disposer d’un `HttpClientInterface` injectable. Si ce composant n’est pas installé, l’ajouter dans votre propre projet : `composer require symfony/http-client`. Ne pas remplacer votre configuration ou votre composer par un fichier supposé.
4. La migration doit être découverte sous le namespace `DoctrineMigrations`, dans `src/Migrations`, comme les migrations précédentes. Depuis la racine de votre application :

```bash
php bin/console doctrine:migrations:status
php bin/console doctrine:migrations:migrate --no-interaction --env=prod
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates/reunion --env=prod
```

Vérifier les migrations en attente avant `migrate`, car cette commande applique toutes les migrations en attente. Si les versions antérieures sont déjà en place et que vous souhaitez exécuter uniquement V112 :

```bash
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261211190000' --up --no-interaction --env=prod
```

La migration ajoute `structure` et `externe` à `participant_reunion`, ainsi que les tables privées `reunion_contact_v112` et `reunion_message_v112`. Ne pas réexécuter une migration déjà appliquée. Vérifier que la version apparaît dans le statut Doctrine.

5. Conserver vos paramètres existants `mail_from`, `reunion_signatures`, `reunion_comptes_rendus`, les permissions des répertoires et le transport `MAILER_DSN`. L’archive ne remplace pas ces paramètres.

## Activer l’envoi des mails

La programmation ne déclenche pas l’envoi immédiatement. Lancer d’abord manuellement :

```bash
php bin/console app:reunions-diffuser --limite=20 --env=prod
```

Puis configurer une tâche planifiée, par exemple toutes les minutes. Exemple à adapter au chemin réel de votre application et au binaire PHP de votre hébergeur :

```cron
* * * * * /chemin/php /chemin/application/bin/console app:reunions-diffuser --limite=20 --env=prod >> /chemin/application/var/log/reunions-diffusion.log 2>&1
```

Ne pas conserver les chemins d’exemple. Sur LWS, utiliser le planificateur disponible dans votre offre ; vérifier le PHP CLI et les permissions. Aucun paramétrage réel LWS/SMTP n’a été effectué dans cette livraison.

Si Symfony Mailer passe par un transport Messenger asynchrone, son consommateur doit également tourner ; `ACCEPTE` peut alors signifier accepté dans cette seconde file, et non livré au destinataire.

## WhatsApp automatique — optionnel

Le mode manuel fonctionne sans token Meta. Pour l’automatique, renseigner dans l’environnement privé de l’application :

```dotenv
CITRAC_WHATSAPP_TOKEN=remplacer_par_un_token_prive
CITRAC_WHATSAPP_PHONE_ID=123456789012345
CITRAC_WHATSAPP_VERSION=vXX.0
CITRAC_WHATSAPP_TEMPLATE=invitation_citrac
CITRAC_WHATSAPP_LANGUAGE=fr
```

Remplacer `vXX.0` par une version Graph API actuellement prise en charge par votre compte (l’exemple n’est volontairement pas une valeur activable). L’ID est celui du numéro WhatsApp Business, pas le numéro destinataire. Le modèle doit être approuvé pour la langue choisie, sans paramètre d’en-tête ni bouton, avec exactement un paramètre texte dans son corps : `{{1}}` contient l’invitation complète (titre, date, lieu, code et lien). Vérifier que sa catégorie et son contenu respectent les règles Meta ; maximum 1 024 caractères pour ce paramètre. La facturation, l’approbation et la disponibilité des numéros relèvent de Meta.

Ne jamais mettre le token dans Twig, le navigateur ou l’archive publique. Confirmer le consentement des utilisateurs sélectionnés ; chaque contact extérieur doit avoir son consentement enregistré pour l’envoi API. La sélection doit rester explicite. Le processus `app:reunions-diffuser` traite aussi WhatsApp.

## États et reprise

- `EN_ATTENTE` : programmé, non traité.
- `EN_COURS` : pris en charge par un processus, grâce au verrou `FOR UPDATE SKIP LOCKED`.
- `ACCEPTE` : accepté par le transport, pas une preuve de réception ou de lecture.
- `ECHEC` : validation/configuration ou refus explicite du fournisseur.
- `INDETERMINE` : erreur de transport, interruption, réponse Meta ambiguë ou traitement resté en cours plus de quinze minutes. Vérifier le fournisseur et les journaux avant tout nouvel envoi.

Aucune relance automatique d’un message `ECHEC` ou `INDETERMINE` afin de limiter les doublons. Après vérification, recharger l’écran et soumettre une nouvelle sélection si nécessaire. La même soumission est dédoublonnée ; une nouvelle soumission après rechargement constitue une nouvelle demande. Aucune garantie d’envoi exactement une fois ne peut être donnée entre la base et un fournisseur externe.

Les tables contiennent des contacts et éventuellement une copie du PDF destiné à être joint : restreindre les accès, protéger les sauvegardes et définir une durée de conservation appropriée. La suppression de la réunion supprime ses contacts et messages par cascade. L’historique affiche les cent derniers envois, sans payload ni token. Aucun webhook Meta de livraison/lecture n’est ajouté.

## Recette à réaliser sur votre serveur

- Un externe choisit « Autre structure », renseigne structure, nom, téléphone, email, signe et s’inscrit ; le navigateur affiche ensuite la liste de présence sans contacts privés.
- Refus si email manquant/invalide, structure externe vide, signature invalide ou réunion clôturée.
- Un utilisateur non inscrit, un autre navigateur et un utilisateur sans rôle AQ/Admin ne doivent pas obtenir la liste privée ou les écrans administratifs.
- Fermer les inscriptions vers Relecture ; sélectionner deux présents avec email ; clôturer/programmer ; exécuter la commande ; contrôler les deux mails individuels. Une personne non sélectionnée ne reçoit rien.
- Vérifier la correction d’email ancien, l’absence de sélection implicite et le refus d’un participant d’une autre réunion.
- Vérifier qu’un CR non publié est refusé ; tester séparément le CR généré publié et le PDF chargé publié.
- Tester les invitations manuelles sur téléphone ; tester ensuite l’API avec modèle et consentements réels. Contrôler aussi les numéros de profils, les utilisateurs bloqués et la sélection extérieure.
- Vérifier SMTP, Messenger le cas échéant, cron, Twig et injection des services sur la véritable installation avant ouverture aux utilisateurs.

## Vérifications effectuées ici

Voir `VERIFICATIONS_V112.md`. Ces vérifications locales ne remplacent pas une recette réelle Symfony/PostgreSQL/LWS/SMTP/Meta.
