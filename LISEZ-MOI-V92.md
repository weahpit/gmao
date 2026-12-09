# CITRAC GMAO — V92 : e-mails HTML et gestion des utilisateurs

## Livraison cumulative
V92 complète V91.1 et conserve V91/V90, le rapport CV V89 et le chargement manuel V88.1. Archive à fusionner avec une application existante, pas une distribution autonome. Ne pas remplacer entièrement `public/`, ne pas écraser la configuration, les dépendances ou les secrets de votre serveur.

## 1. E-mails HTML intégrés
Le worker `app:notifications:envoyer` construit désormais une version **HTML et texte** pour chacune des 17 rubriques. Le HTML est le corps du message, pas une pièce jointe. Les PDF prévus par les règles restent joints comme auparavant.

- Bandeau CITRAC bleu foncé, intitulé de la rubrique et section du catalogue.
- Objet du message mis en valeur, contenu détaillé avec retours à la ligne.
- Carte de rappel de l’espace CITRAC et pied de page.
- Mise en page par tableaux et styles intégrés pour les messageries ; aucune dépendance à une police, un script ou une image distante.
- Texte métier échappé par Twig : les noms, références et contenus ne deviennent pas du HTML actif.
- Aucun secret SMTP, QR de sortie ou lien public avec jeton ajouté. Aucun domaine d’application n’est inventé ; le message invite à utiliser l’application habituelle, sans bouton vers une adresse supposée.
- Les e-mails déjà en attente bénéficieront du nouvel habillage lors de leur envoi, tout en conservant leur contenu texte enregistré.
- Les tests utilisent aussi le nouvel habillage ; ils continuent de préciser qu’il s’agit d’un test, avec variables de démonstration et sans vrai PDF.

Le template est `templates/emails/notifications/message.html.twig`. Le service `EmailHtmlNotifications` prépare son contenu ; le transport SMTP LWS demeure inchangé.

**Périmètre :** les 17 rubriques de la programmation e-mail. Les envois indépendants (chat, réclamations, envoi manuel du compte rendu aux participants, etc.) ne sont pas automatiquement reformatés.

## 2. Page des utilisateurs refaite
URL conservée : `/users`, route `app_users`.

La page est désormais **réservée à ROLE_ADMIN**, côté serveur, pour lecture et modifications. Les anciens scripts utilisateurs référencés par le template n’étaient pas présents dans l’archive cumulative ; la nouvelle page utilise un rendu serveur et ne dépend plus de ces scripts, de jQuery ni de Select2 pour fonctionner.

### Liste
- Titre renforcé, cartes statistiques (total, actifs non bloqués, bloqués).
- Recherche par nom, prénom, e-mail ou matricule.
- Filtre actif, inactif, bloqué ; pagination 25 comptes par page.
- Identité, photo ou initiales, contact, service/poste/groupe, état et rôles.
- Actions **Modifier** et **Mot de passe** par utilisateur.
- En-têtes gris et palette bleue ; cartes lisibles sur téléphone.
- Entrée Pièces jointes / Export ZIP conservée.
- Aucun polling, aucune actualisation automatique ajoutés.

### Création et modification
- Matricule, nom, prénoms, e-mail, mobile, groupe, service, poste, rôles.
- Actif, bloqué, administrateur et signataire DG.
- Photo JPEG/PNG/WebP, 200 Ko maximum, validation côté serveur ; sans nouveau fichier, photo conservée. Les anciens fichiers photo ne sont pas automatiquement supprimés.
- Le poste doit correspondre au service ; la direction est dérivée du service.
- E-mail contrôlé et comparaison insensible à la casse pour éviter les doublons. La contrainte existante en base reste également applicable.
- ROLE_USER est toujours conservé. Les cases Administrateur/Signataire ajoutent ROLE_ADMIN/ROLE_DG comme dans le circuit précédent. Pour retirer ces accès, retirer aussi les rôles explicites de la liste.
- Les rôles supplémentaires d’un compte existant sont conservés parmi les choix disponibles, même s’ils n’apparaissent plus dans la hiérarchie de rôles.
- L’administrateur ne peut pas bloquer/désactiver son propre compte ou retirer son rôle ROLE_ADMIN explicite depuis cette page. Aucun mécanisme global de « dernier administrateur » n’est ajouté.
- Enregistrement du profil d’un compte existant : **mot de passe inchangé**.
- Création : mot de passe initial et confirmation obligatoires. Aucun identifiant secret n’est envoyé par e-mail.
- La suppression définitive d’un utilisateur n’est pas ajoutée ; pour suspendre l’accès, utiliser blocage ou désactivation.

## 3. Changement de mot de passe
Dans la liste, cliquer **Mot de passe** sur le compte concerné. La fiche s’ouvre avec un formulaire dédié.

1. Confirmer le mot de passe de l’administrateur connecté (pas celui de l’utilisateur cible).
2. Saisir le nouveau mot de passe et sa confirmation.
3. Cliquer **Modifier le mot de passe**.

Protections :
- ROLE_ADMIN obligatoire, POST uniquement, utilisateur cible contrôlé, jeton CSRF lié à son identifiant.
- Vérification de l’administrateur via `UserPasswordHasherInterface`.
- Nouveau secret : au moins 12 caractères, au maximum 72 octets pour rester compatible avec les anciens comptes bcrypt ; pas de caractère de contrôle, pas uniquement des espaces. Les accents peuvent occuper plusieurs octets.
- Confirmation exacte, sans trim silencieux du secret ; refus du mot de passe déjà utilisé par la cible.
- Stockage du hash via le hasher Symfony configuré, jamais du secret en clair.
- 5 tentatives au maximum par fenêtre de 5 minutes et par session pour la confirmation administrateur. Ce garde-fou par session ne remplace pas un limiteur global au niveau serveur ; une nouvelle session possède un nouveau compteur.
- Événement de succès dans les journaux avec les identifiants acteur/cible, jamais le mot de passe, son hash ou les données du formulaire.
- Aucun mot de passe dans les URL, la liste, les flashes ou les e-mails ; champs secrets vides après envoi.

La révocation immédiate de toutes les sessions et de tous les tokens mobiles n’est pas ajoutée. Le comportement de reconnexion dépend de la sécurité Symfony et des mécanismes de tokens de votre instance ; vérifier en recette. Cette fonction est une action administrative, pas un parcours utilisateur « mot de passe oublié » ni un changement libre-service.

**Anciennes API :** les endpoints `ApiUsersController` sont conservés pour compatibilité. Ils ne sont pas utilisés par la nouvelle page et n’ont pas été globalement refondus. Leur politique de sécurité, leurs validations et leurs éventuels clients mobiles restent à auditer séparément. La nouvelle politique de mot de passe s’applique à la page V92 et à sa route dédiée, pas rétroactivement à toutes les anciennes API de création de compte.

## 4. Installation
Aucune nouvelle migration V92. Si V91/V91.1 est déjà installée avec migrations appliquées :

1. Sauvegarder et fusionner le code, templates et fichiers publics de cette archive.
2. Vérifier que l’autowiring découvre les nouveaux services. `UserPasswordHasherInterface`, Twig, les paramètres et la hiérarchie de rôles doivent être correctement configurés sur l’instance.
3. Le paramètre existant `photo_users` doit désigner le stockage photo et correspondre à l’accès public habituel `data/users/photos/`. Adapter cet accès si votre installation diffère.
4. Vider le cache et vérifier :

```bash
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates/admin/users/index.html.twig templates/emails/notifications/message.html.twig
php bin/console debug:router app_users
php bin/console debug:router app_users_password
```

5. Recharger le navigateur avec Ctrl+F5. En cas d’installation antérieure à V91, suivre d’abord les migrations et la planification décrites dans `LISEZ-MOI-V91.md`.
6. Tester une rubrique de notification puis lancer le worker habituel pour contrôler le mail reçu et les pièces jointes.

## 5. Vérifications réalisées
- Syntaxe des fichiers PHP ajoutés/modifiés analysée avec un parseur compatible PHP 8.4 ; aucun PHP réel exécuté.
- Rendu de 17 e-mails HTML sur des données de démonstration ; variables résolues, contenu échappé et absence de scripts/contenu actif.
- 5 scénarios Twig utilisateurs : liste, création, édition et mot de passe, résultat vide, texte échappé.
- Contrôles structurels des protections de la nouvelle route : rôle, POST, CSRF, vérification du mot de passe acteur et hashing.
- Navigateur : liste, création, modification et formulaire de mot de passe ; champs secrets vides ; pas de débordement horizontal à 1440 px et 390 px.
- Inspection des formulaires, listes et exemples d’e-mail sur ordinateur/mobile, sur fixtures hors thème complet de production.
- Tests PHPUnit fournis, **non exécutés ici** :

```bash
php bin/phpunit tests/Unit/NotificationsHtmlEtMotDePasseTest.php
```

**Non testés en exécution :** Symfony/PHP, Doctrine/PostgreSQL, persistance, contrôle réel des rôles/CSRF, upload et stockage des photos, hashing/connexion, SMTP, clients Gmail/Outlook et génération des PDF. Le rendu des e-mails peut varier selon la messagerie. Les aperçus ne sont pas des messages réellement envoyés.

## 6. Recette serveur avant activation générale
- Compte non administrateur : refuser `/users` et POST mot de passe. Rejeter CSRF absent/invalide et identifiant cible erroné.
- Créer un compte avec phrase de passe conforme ; tester e-mail invalide/dupliqué, confirmation erronée et photo trop volumineuse ou format interdit.
- Modifier un profil sans changer son hash de mot de passe ; conserver sa photo et ses rôles ; contrôler groupe/service/poste et direction.
- Vérifier recherche + filtre + pagination, compte bloqué/inactif et protection du propre compte administrateur.
- Mot de passe administrateur erroné : aucun changement cible ; tester limitation des tentatives.
- Confirmation différente, secret trop court ou trop long : aucun changement cible.
- Succès : connexion avec nouveau secret, refus de l’ancien ; vérifier reconnexion des sessions, tokens mobiles et journaux sans secret.
- E-mail test : version HTML et texte présentes, retours à la ligne corrects, pièces jointes des vrais événements conservées ; tester Gmail/Outlook et mobile.
- Contrôler continuité des rapports CV V89, des notifications V91 et du chargement manuel V88.1.
