# CITRAC GMAO — V93 cumulative

## Contenu
Bannière cacao et logo officiel identique au fichier fourni, livré dans `public/images/CITRAC.png`. Les 17 rubriques utilisent le même gabarit HTML ; le texte brut reçoit également le lien sécurisé. Le logo est chargé en HTTPS : certains clients de messagerie demandent d’autoriser les images.

Liens fixes vers `https://gmao.ndiasoft.com/notifications/consulter/{code}` : connexion complète obligatoire puis redirection vers une liste métier existante, avec ses contrôles de droits conservés. Aucun jeton de suivi public, mot de passe ou URL de validation dans les messages ; aucune modification métier via le lien. Il s’agit de liens vers les listes, pas de liens vers un enregistrement individuel. Les listes DA et bons PDR sont adaptées au profil connecté. Les liens réunions mènent à l’administration des réunions et exigent ROLE_ADMIN ; les destinataires sans ce rôle recevront un refus d’accès. Les accès participants existants ne sont pas modifiés.

Programmation : cinq panneaux par module, ouverts initialement. Utilisateurs : liste, édition/création et changement de mot de passe dépliables lorsqu’ils sont présents. Titres accessibles au clavier, commandes Tout dérouler/Tout rabattre, ouverture lors d’une erreur de champ ou d’un lien vers un formulaire. Sans JavaScript, les panneaux individuels restent utilisables. Les contrôles CSRF et de mot de passe restent inchangés.

## Installation
Fusionner l’archive dans le projet existant, sans remplacer entièrement `public/` et sans supprimer les fichiers de configuration, bibliothèques ou images déjà installés. Cette livraison est cumulative par rapport au dossier V92 fourni, pas une installation Symfony autonome. Conserver les acquis V88.1 (sans polling), V89 (rapports CV), V90/V91 et V92.

Aucune nouvelle migration V93. Si V90/V91 ne sont pas installées, suivre leurs guides existants. Vérifier que le chargement des routes par attributs couvre `src/Controller/Notifications/`. Puis vider le cache de production : `php bin/console cache:clear --env=prod`. Conserver la commande cron d’envoi existante `app:notifications:envoyer`. Ne pas changer les secrets SMTP.

## Vérifications sur le serveur
1. `php bin/console lint:twig templates/admin/notifications/programmation.html.twig templates/admin/users/index.html.twig templates/emails/notifications/message.html.twig`
2. `php bin/console lint:container` et `php bin/console debug:router app_notification_consulter`.
3. Ouvrir un lien hors session, vérifier la demande de connexion et le retour après connexion (ce retour dépend de l’authentificateur et de la configuration du serveur). Tester un compte autorisé et un compte sans droits. Code inconnu : 404 après connexion.
4. Tester pliage au clavier, recherches, enregistrement des destinataires, création/édition utilisateur et changement de mot de passe après rabattement.
5. Envoyer un test depuis une rubrique active, lancer le worker puis vérifier logo, bouton, texte brut et pièces jointes.

## Limites des tests locaux
Contrôles structurels : 17 codes couverts, noms des routes cibles présents, logo identique, fichiers V92 non ciblés conservés. Vérification visuelle d’un e-mail exemple et essais des panneaux sur des fixtures HTML (pas sur Symfony). PHP, PostgreSQL et SMTP indisponibles dans cet environnement : pas de test d’exécution PHP/Twig/Symfony ni d’envoi réel ; validation serveur nécessaire.
