# CitracGmao — Mise à jour V149 (web / API mobile)

Archive **fusionnable** à la racine du projet, par-dessus la V148. Aucune migration de base n'est requise. Ne jamais exécuter `doctrine:schema:update --force`.

## 1. Recherche d'un dossier d'embarquement (référence 5d1d85334d)
La requête de recherche utilisait `LOWER(d.numero_bl)` dans le langage Doctrine. Or le champ Doctrine de l'entité Dossier s'appelle `numeroBl` ; la requête levait donc une erreur de champ inconnu, capturée avec le message « Recherche momentanément impossible » et une référence. La requête utilise désormais `LOWER(d.numeroBl)`. La recherche par OT, booking, BL, client, propriétaire ou produit est rétablie.

## 2. Notifications dans la barre du téléphone
- Les alertes internes (`AlertesInternesV95`) déclenchent maintenant aussi une notification push Firebase vers les appareils des utilisateurs concernés.
- Les demandes d'intervention maintenance (`NotificationsDemandesMaintenance`) envoient une notification push en plus de l'e-mail et de l'alerte interne.
- La messagerie envoyait déjà ses notifications ; comportement conservé.
- Côté application mobile, le message reçu en arrière-plan affiche une notification locale même si le serveur n'envoie que des données (data-only), et le point d'entrée est enregistré dès le démarrage.

## 3. Techniciens de maintenance : courrier et visites masqués
- Le menu web masque Courrier et Visites pour un technicien de maintenance sans profil d'encadrement (les rôles ADMIN et DG conservent l'accès).
- Les rôles d'accès des API courrier et visites mobiles ne donnent plus ce droit aux techniciens.
- Les mêmes restrictions sont appliquées dans le menu de l'application mobile (archive mobile V149).

## Fichiers livrés
- `src/Controller/Api/Mobile/ApiMobileEmbarquementController.php`
- `src/Controller/Api/Visite/ApiVisiteMobileController.php`
- `src/Controller/Courrier/CourrierApiController.php`
- `src/Controller/Courrier/CourrierMobileApiController.php`
- `src/Security/VisitesVoter.php`
- `src/Service/Notifications/AlertesInternesV95.php`
- `src/Service/Gmao/NotificationsDemandesMaintenance.php`
- `templates/base.html.twig`

## Installation
1. Sauvegarder la base et l'installation.
2. Fusionner le contenu de l'archive à la racine du projet, par-dessus la V148.
3. Vider le cache : `php bin/console cache:clear --env=prod`.
4. Vérifier que la configuration Firebase du serveur (`CITRAC_FCM_PROJECT_ID` et `CITRAC_FCM_COMPTE_SERVICE`) est présente dans `.env.local`.

## Vérification
1. Rechercher un dossier d'embarquement depuis l'application : la liste doit s'afficher sans référence d'erreur.
2. Envoyer un message depuis un autre compte, application mobile en arrière-plan ou fermée : la notification doit apparaître dans la barre du téléphone.
3. Déclencher une alerte ou une demande de maintenance : la notification doit arriver sur les appareils des utilisateurs concernés.
4. Avec un compte ayant uniquement le rôle technicien de maintenance, vérifier que Courrier et Visites ne sont pas visibles et que les API répondent par un refus d'accès.

## Contrôles
Contrôles statiques de syntaxe effectués dans l'environnement de préparation. Les envois Firebase réels, les tests PostgreSQL et le rendu navigateur restent à confirmer après déploiement sur l'hébergement cible.
