# CITRAC GMAO — V90 : programmation des notifications par e-mail

## Livraison
Mise à jour cumulative de V89 (donc V88.1 et le rapport d’apurement inclus). À fusionner dans l’application existante ; ce n’est pas une distribution autonome. Conserver la configuration, les bibliothèques, les secrets SMTP et les anciens fichiers publics de votre serveur.

## Page
- Administrateur : **Administration → Notifications par e-mail**.
- Direction Générale : entrée **Notifications par e-mail** dans sa navigation existante.
- URL : `/administration/notifications-email`.
- Protection serveur : connexion et rôle `ROLE_ADMIN` ou `ROLE_DG`, y compris pour l’enregistrement et les tests. Jeton CSRF obligatoire pour les POST.
- 8 rubriques réparties en deux sections, avec sélection de plusieurs utilisateurs, activation individuelle et bouton Tester.
- Aucun destinataire fictif n’est installé. Par défaut : rubriques désactivées, listes vides. La première sauvegarde crée les 8 règles.
- Sélectionner plusieurs utilisateurs avec Ctrl/Cmd sur ordinateur ; sélecteur natif multiple sur mobile.
- Une rubrique active nécessite au moins un utilisateur actif, non bloqué et avec un e-mail valide. Les comptes sans activation explicite (`active=true`), bloqués ou sans adresse valide ne reçoivent rien.
- Le formulaire vérifie toutes les lignes avant de sauvegarder ; les 8 lignes sont ensuite enregistrées dans une transaction. Une erreur de saisie conserve les valeurs à l’écran.
- Dernière modification : date et identifiant du compte enregistrés en base.

## Rubriques et déclenchements
| Section | Rubrique | Déclenchement |
|---|---|---|
| Demandes d’achats | Création de la demande d’achats | Après le premier enregistrement de la DA |
| Demandes d’achats | Réception DA | Au choix : premier enregistrement de la DA, ou passage au statut VALIDEE après validation DG |
| Demandes d’achats | Validation DA | Passage au statut VALIDEE après validation DG |
| Stocks PDR | Sur alertes stock | Après création, modification quantitative ou suppression d’un mouvement PDR, si le solde final est positif et inférieur ou égal au seuil de l’article |
| Stocks PDR | Sur rupture stock | Après ces mises à jour, si le solde final est nul ou négatif |
| Stocks PDR | Sur génération du bon de sortie | Premier enregistrement de l’entité BonSortie (bon PDR) |
| Stocks PDR | Sur validation du bon de sortie par DG | Passage du bon au statut VALIDE |
| Stocks PDR | Sur clôture du bon de sortie à la guérite | Passage du bon au statut CLOTURE |

La réception DA « après enregistrement » correspond ici à la création/enregistrement initial de la DA, et non à la livraison d’articles achetés ni à la soumission ultérieure du magasinier. Le réglage est exclusif : un seul des deux moments déclenche la rubrique Réception DA.

Les rubriques Création DA, Réception DA et Validation DA ont des destinataires indépendants. Si un même utilisateur est sélectionné dans deux rubriques déclenchées simultanément, il peut recevoir deux messages, un par rubrique. Dans une rubrique, les e-mails identiques sont dédupliqués. L’auteur reçoit également le message s’il est sélectionné : aucun utilisateur choisi n’est exclu au seul motif qu’il a effectué l’opération.

## Stock PDR
Le listener observe les mouvements de `MouvementEquipement`, partagés par les écrans/API PDR et la maintenance. Il calcule le solde final par article avec le service de calcul d’inventaire V88 : somme des entrées moins somme des sorties, quantités physiques et dates d’opération jusqu’au jour courant.

- Une notification maximum par article et rubrique dans un même flush, même si plusieurs lignes de mouvement sont enregistrées.
- Après une autre mise à jour, une nouvelle notification peut être programmée si l’article demeure en alerte/rupture. Ce n’est donc pas uniquement une notification au franchissement du seuil.
- Alerte et rupture sont exclusives : un article en rupture ne reçoit pas simultanément une alerte faible-stock.
- Sans seuil renseigné : pas d’alerte positive, mais rupture à 0 ou en dessous.
- Les mouvements incomplets/invalides provoquant un bilan anomalique font ignorer la notification de cet article avec avertissement serveur ; ils restent à corriger dans l’inventaire.
- Les mouvements sans lien à un article `Equipement` n’ont pas de seuil article exploitable et ne déclenchent pas ces rubriques. Les mouvements futurs sont exclus du solde du jour ; cette livraison ne programme pas un recalcul automatique lors de l’arrivée de leur date.
- Les écritures SQL/DQL directes qui contournent Doctrine et les changements de seuil seuls ne déclenchent pas ce listener. L’import historique de DA/bons via Doctrine peut, en revanche, être vu comme une création : désactiver les règles pendant un import de reprise.

Les bons des autres stocks (`SortieStock`, cacao, déchets, etc.) ne sont pas ajoutés aux notifications des bons **PDR** de cette demande.

## E-mails et file d’attente
- Les messages contiennent la rubrique et une référence métier, sans jeton de suivi, QR de sortie, pièce jointe ni lien public donnant accès au dossier. Les messages stock indiquent l’article, le solde calculé et le seuil.
- Un message distinct est envoyé à chaque adresse : les destinataires ne voient pas les adresses des autres utilisateurs.
- Outbox ORM : la mise en file est incluse dans le flush et la transaction de l’opération métier. Un rollback ne doit donc laisser aucun message à envoyer.
- Aucun appel SMTP dans la requête métier, aucun polling et aucun `setInterval` ajouté.
- Clé unique événement/rubrique/adresse et vérification des événements déjà enregistrés : évite le rejeu normal d’une création ou d’une validation. Les alertes stock sont de nouveaux événements à chaque mise à jour.
- Avant envoi, les destinataires et l’activation sont revérifiés : retrait d’un destinataire, compte désactivé/bloqué, adresse changée ou rubrique désactivée entraînent l’abandon du message concerné. Un message abandonné n’est pas réactivé automatiquement si la rubrique est réactivée plus tard.
- Échec SMTP : nouvelle tentative différée avec délai progressif, maximum 24 heures entre tentatives ; erreur générique uniquement, sans exception SMTP ni secret dans la table.
- Les règles sont consultées lors du traitement ; une modification concurrente peut ne devenir visible qu’au lot d’envoi suivant.
- Comme toute file avec envoi SMTP puis confirmation en base, un arrêt brutal après acceptation SMTP mais avant confirmation peut occasionner un doublon de livraison. La file n’est pas une garantie SMTP « exactement une fois ».

Le transport est celui de V87/LWS existant, avec le secret `CITRAC_LWS_SMTP_PASSWORD` configuré **uniquement sur le serveur** et l’expéditeur déjà prévu par cette configuration. Aucun nouveau secret ni écran de mot de passe SMTP n’est fourni.

### Tests depuis la page
Le bouton **Tester** utilise la configuration **déjà enregistrée**, pas les modifications encore présentes dans le formulaire. Enregistrer d’abord si vous venez de changer des destinataires. Il ajoute des e-mails de test dans la file sans effectuer d’opération métier. Le message de succès indique une mise en file, pas une livraison confirmée.

### Envoi
Sur votre serveur :
```bash
php bin/console app:notifications:envoyer --limit=50 --env=prod
```
Planifier cette commande toutes les minutes avec le planificateur de votre hébergement (cron). Exemple à adapter au dossier d’installation et à votre exécutable PHP :
```text
* * * * * /chemin/vers/php /chemin/vers/application/bin/console app:notifications:envoyer --limit=50 --env=prod
```
Ne pas lancer de commande de planification depuis cette archive tant que la migration et SMTP ne sont pas configurés. Sans planificateur, lancer la commande manuellement ; les messages restent autrement en attente. La commande de réclamations V86 demeure séparée et inchangée.

## Installation — ordre important
1. Sauvegarder la base et le code installé. Prévoir un court créneau de maintenance : les listeners utilisent les nouvelles tables.
2. Fusionner `src/`, `templates/`, `public/` et, si souhaité, `tests/`. Ne pas remplacer entièrement `public/` et ne pas écraser `.env` ni les secrets.
3. Appliquer la migration V90 **avant de rouvrir les opérations métier** :
```bash
php bin/console doctrine:migrations:migrate --no-interaction --env=prod
```
Pour une installation où les migrations précédentes sont déjà appliquées et dont le chemin de migrations est confirmé :
```bash
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261209120000' --up --no-interaction --env=prod
```
La nouvelle migration est fournie dans `src/Migrations/Version20261209120000.php`, comme les migrations récentes de l’archive. Confirmer que ce répertoire et ce namespace sont bien déclarés dans la configuration de votre installation.
4. Vider le cache et vérifier le conteneur/routes/template :
```bash
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates/admin/notifications/programmation.html.twig
php bin/console debug:router admin_notifications_email
```
5. Ouvrir la page avec un profil administrateur/DG, sélectionner les utilisateurs réels, activer les rubriques voulues puis enregistrer.
6. Tester une rubrique et lancer la commande d’envoi ; vérifier le courrier reçu et la file. Configurer ensuite le cron.
7. Confirmer que V89 (apurement CV) et V88.1 (chargement manuel) restent utilisables.

## Vérifications réalisées ici
- Analyse syntaxique PHP des 10 fichiers PHP ajoutés avec un parseur compatible PHP 8.4.
- Contrôle des champs/méthodes utilisés contre les entités DA, bons PDR, utilisateurs et mouvements de la base de travail.
- Template rendu sur données de démonstration : 8 rubriques, sélection multiple enregistrée, choix de déclenchement DG, saisie après erreur, texte échappé et état indisponible.
- Vérification navigateur du formulaire sur démonstration et aperçus ordinateur/mobile ; aucune donnée réelle ni appel SMTP.
- Intégrité de l’archive cumulative et conservation des fichiers V89 hors menu modifié.
- Tests PHPUnit ajoutés sur le catalogue, les moments possibles, les seuils, la déduplication des destinataires et les clés de file ; **non exécutés ici**.

**Limite : PHP, Symfony, PostgreSQL et SMTP ne sont pas exécutables dans cet environnement.** La migration, le listener `onFlush`, l’atomicité réelle des rollback, la sécurité effective, les envois et la réception e-mail restent à valider sur votre serveur. Les aperçus sont alimentés par des données de démonstration ; aucun utilisateur fictif n’est inséré en base.

### Recette serveur à réaliser
- Refuser GET/POST à un compte sans ROLE_ADMIN/ROLE_DG ; rejeter un jeton CSRF invalide.
- Enregistrer plusieurs destinataires puis recharger et vérifier la persistance ; refuser une rubrique active sans destinataire éligible.
- DA créée : déclencher Création DA et, si sélectionné, Réception DA après enregistrement.
- DA validée : déclencher Validation DA et, si sélectionné, Réception DA après validation DG. La simple soumission/refus ne déclenche pas ces deux notifications.
- PDR : entrée/sortie/correction/suppression, stock positif bas, stock nul, seuil absent, plusieurs mouvements pour un article dans le même flush.
- Bon PDR : création, signature DG, clôture guérite ; ne pas notifier une simple consultation ou une validation déjà effectuée.
- Forcer un rollback métier en environnement de test : aucun e-mail de cette transaction ne doit apparaître dans la file après rollback.
- Suspendre SMTP puis le rétablir : vérifier la tentative différée et la livraison ; désactiver un destinataire avant l’envoi : message ignoré.
- Deux commandes simultanées : vérifier le verrouillage `FOR UPDATE SKIP LOCKED` et l’absence de traitement simultané du même message.

Tests unitaires sur votre installation : `php bin/phpunit tests/Unit/NotificationsRubriquesTest.php` (adapter à votre lanceur).

## Fichiers V90
- Entités `RegleNotification` et `MailNotification`.
- Repository `RegleNotificationRepository`.
- Services `CatalogueNotifications`, `ProgrammationNotifications`.
- Listener `NotificationsRubriquesListener`.
- Contrôleur `ProgrammationNotificationsController`.
- Commande `EnvoyerNotificationsCommand`.
- Migration `Version20261209120000`.
- Template `admin/notifications/programmation.html.twig` et style `notifications-email.css`.
- Menu `templates/base.html.twig` modifié.
- Test `NotificationsRubriquesTest.php`.
