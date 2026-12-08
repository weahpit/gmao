# CITRAC GMAO — V91 : notifications étendues et modèles e-mail

## Livraison cumulative
Cette archive complète V90 et conserve V89 (rapport CV) ainsi que V88.1 (chargement manuel, sans polling ajouté). Il s’agit d’une mise à jour à fusionner avec l’application existante, pas d’une installation autonome. Les documents V90 décrivent la version précédente ; ce document fait autorité pour les changements V91.

## Page de programmation
Accès : Administration / Direction Générale → Notifications par e-mail, URL `/administration/notifications-email`.

- **17 rubriques, 5 sections** : demandes d’achats (3), stocks PDR (5), stocks déchets et refonte (5), embarquements (2), réunions (2).
- Sélecteurs **Choices 11.1.0** : recherche par nom/e-mail, ajout sans Ctrl/Cmd, suppression via les pastilles. Bibliothèque fournie localement avec sa licence. La référence Choices du template de base utilise également ces fichiers locaux.
- Colonnes plus lisibles, destinataires plus larges, texte contrasté, cartes adaptées aux écrans étroits, listes déroulantes non coupées.
- Chaque rubrique propose **Voir le modèle e-mail** : objet et contenu standard. Ces modèles sont aussi dans `docs/MODELES-EMAIL-V91.md`.
- Les modèles standard sont consultables, pas éditables depuis la page. Les variables sont remplacées par les données métier ; aucun nom ou destinataire fictif n’est créé.
- Le test utilise les destinataires **déjà enregistrés**, montre le modèle avec ses variables et ne joint aucun vrai document.
- Les 8 règles V90 existantes sont conservées. Les 9 nouvelles règles apparaissent désactivées et sans destinataires ; elles sont créées lors de l’enregistrement.
- Protections ROLE_ADMIN/ROLE_DG, CSRF, validation des destinataires et contrôle avant envoi conservés.

## Réunions — correction intégrée
| Rubrique | Déclenchement | Destinataires |
|---|---|---|
| Envoi Invitation Réunion | Après création | Utilisateurs sélectionnés dans cette rubrique |
| Partage du compte rendu | Après clôture de la réunion | Utilisateurs sélectionnés dans cette rubrique |

L’invitation indique titre, objet, début, fin et lieu. Elle ne diffuse aucun jeton/code d’accès public.

À la clôture, le partage est placé en file avec une référence au compte rendu. Le worker joint le PDF présent sur la réunion au moment de l’envoi. Si le PDF n’est pas encore chargé, est absent ou invalide, le message attend avec nouvelle tentative. Si la réunion est rouverte, le partage attend de nouveau sa clôture. Les destinataires choisis sont réputés autorisés au partage par l’administrateur/DG ; ce partage ne dépend pas du drapeau de publication aux participants. L’envoi manuel existant aux participants reste indépendant et peut occasionner un second e-mail si les listes se recoupent.

Une re-clôture ne programme pas une nouvelle campagne pour la même réunion et les mêmes destinataires déjà traités. Les invitations ne sont pas automatiquement renvoyées lors d’une modification de date ou de lieu.

## Déchets et refonte
- Bon généré : création de SortieStock avec référence du bon, ou premier ajout de la référence sur une sortie ancienne.
- Validation DG : transition vers VALIDE.
- Clôture guérite : passage de `clotureAt` de vide à renseigné, et non un statut CLOTURE inexistant sur cette entité.
- Initialisation : premier enregistrement de l’inventaire physique InitialisationStock.
- Classification : libellé de rubrique contenant « déchet » (accents normalisés) ou « refonte ». Les autres types de stock ne déclenchent pas ces notifications. Si votre référentiel utilise d’autres appellations, adapter cette classification avant activation.

### Rapports de stock
- Quotidien : détail par rubrique, nature et unité, avec stock initial, entrées, sorties et stock final.
- Hebdomadaire : consolidation par rubrique et unité.
- Source : même service de calcul que la consultation des stocks, inventaires actifs et mouvements postérieurs. Les kg et litres restent séparés. Les règles existantes de ce service concernant les autres unités restent inchangées.
- Ce sont des **photographies du stock courant**, et non uniquement les mouvements de la journée/semaine. Le détail signifie ici détail par nature, pas journal ligne par ligne des transactions. Les éventuels mouvements futurs sont traités selon le service existant de consultation ; aucune nouvelle règle de datation n’est introduite.

## Embarquements
- Après une mise à jour Doctrine d’un dossier ou de ses documents, l’avancement est recalculé avec les documents du flush courant.
- À 100 %, un marqueur métier global empêche une nouvelle campagne pour le même dossier, même si son avancement baisse puis remonte ou si les destinataires changent. Au moins un document attendu est nécessaire, conformément au calcul existant.
- Aucun rattrapage automatique à l’activation : un dossier ancien déjà à 100 % sera considéré lors d’une prochaine mise à jour Doctrine du dossier/documents, s’il n’a pas encore de marqueur et si la rubrique possède des destinataires actifs.
- Le marqueur est créé uniquement si la rubrique possède des destinataires éligibles. Le marqueur représente une **programmation**, pas une réception SMTP garantie.
- Les mises à jour SQL/DQL directes contournant Doctrine ne sont pas observées.
- Rapport hebdomadaire : 4 PDF dans un e-mail individuel — OT détaillé, OT consolidé, CV détaillé (rapport V89), CV consolidé. Ils couvrent l’état courant de tous les dossiers/CV de la base, pas uniquement ceux créés dans la semaine.

## Installation
1. Sauvegarder code et base. Suspendre les opérations pendant la fusion et les migrations.
2. Fusionner `src/`, `templates/`, `public/` et éventuellement `tests/`. **Ne pas remplacer entièrement public/**. Conserver votre configuration, dépendances et secrets SMTP. Aucun secret n’est ajouté à cette livraison.
3. Appliquer les migrations V90 (si nécessaire) et V91. Vérifier la déclaration du répertoire `src/Migrations` et du namespace DoctrineMigrations dans votre installation.

```bash
php bin/console doctrine:migrations:migrate --no-interaction --env=prod
```

La migration ajoutée est `DoctrineMigrations\Version20261209150000` : colonne JSON des pièces jointes et table des événements uniques. V90 doit être appliquée avant V91.

4. Vérifier le conteneur, le template et les mappings :

```bash
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates/admin/notifications/programmation.html.twig
php bin/console doctrine:schema:validate --env=prod
```

5. Ouvrir la page, sélectionner les utilisateurs réels, activer uniquement les rubriques utiles puis enregistrer.
6. Vérifier le paramètre existant `reunion_comptes_rendus`, les permissions de lecture des PDF, le moteur PDF et la configuration SMTP LWS.

## Planification des PDF et des envois
Deux commandes distinctes :

```bash
php bin/console app:notifications:rapports --heure=18 --jour=1 --timezone=Africa/Abidjan --env=prod
php bin/console app:notifications:envoyer --limit=50 --env=prod
```

Valeurs par défaut : édition quotidienne à partir de 18 h, édition hebdomadaire le lundi à partir de 18 h, fuseau Africa/Abidjan. Adapter l’heure, le jour ISO (1 lundi à 7 dimanche) et le fuseau au site. Ces horaires sont réglés dans la commande planifiée, pas dans la page.

Configurer la commande de rapports toutes les 15 minutes et la commande d’envoi toutes les minutes sur votre hébergement. Les commandes peuvent aussi être lancées manuellement. Le planificateur est idempotent par date/semaine et utilise un verrou transactionnel PostgreSQL pour sérialiser les éditions concurrentes. Le jour hebdomadaire retenu doit être celui du cron. Il n’y a pas de rattrapage des jours/semaines manqués ; une édition en retard ne porte pas sur une photographie historique.

Les PDF planifiés sont figés dans la file (contenu base64 dans la colonne JSON), pour que les nouvelles tentatives gardent la même édition. Prévoir la taille de la base, la mémoire du worker et la limite des pièces jointes SMTP, surtout pour de grandes bases. Aucune purge automatique de l’outbox n’est ajoutée. Le compte rendu de réunion, lui, est lu lors de l’envoi : un remplacement avant envoi entraîne le partage du nouveau fichier.

## Vérifications réalisées et limites
- Analyse syntaxique des fichiers PHP V91 avec un parseur PHP 8.4, sans exécution PHP.
- 4 scénarios de rendu Twig sur données de démonstration : 17 rubriques et modèles, destinataires conservés, saisie conservée après erreur, état indisponible et échappement des noms.
- Test navigateur de Choices : recherche, ajout, retrait et correspondance des options sélectionnées du formulaire.
- Contrôle de débordement horizontal sur ordinateur et mobile ; inspection des 5 sections et de Réunions sur mobile.
- Contrôle de conservation des fichiers cumulatifs V90 et d’intégrité ZIP.
- Tests unitaires du catalogue V90 mis à jour pour les 17 rubriques et modèles ; ils sont fournis mais non exécutés ici.

**Non vérifiés en exécution : PHP/Symfony, PostgreSQL, migrations, génération des PDF sur le moteur installé, SMTP et réception des messages.** Aucun PDF de production ni e-mail réel n’a été généré ici. À valider sur votre serveur avant activation générale.

La file conserve les limites habituelles du SMTP : si le serveur accepte un message puis que le worker s’arrête avant la confirmation en base, une nouvelle tentative peut occasionner un doublon de livraison. La règle « une seule fois à 100 % » empêche une nouvelle campagne métier, pas ce cas de doublon transport. Une collision de deux mises à jour simultanées du même dossier à 100 % peut être refusée par la clé unique de son marqueur : vérifier ce cas en recette et relancer l’opération métier si nécessaire.

## Recette serveur recommandée
- Migration V90 puis V91, conteneur, sécurité GET/POST et CSRF ; sauvegarder/recharger 17 lignes.
- Créer une réunion : invitation aux utilisateurs sélectionnés, pas à tous les participants par défaut.
- Clôturer avec compte rendu : vérifier PDF reçu ; clôturer sans compte rendu puis charger le PDF et vérifier la reprise. Tester réunion rouverte et PDF remplacé.
- Déchets/refonte : génération du bon, signature DG, clôture guérite, inventaire. Vérifier exclusion des stocks cacao/PDR ordinaires.
- Dossier à 100 % par modification de la dernière étape puis par transmission du dernier document ; rester à 100 % et baisser/remonter sans nouvelle campagne.
- Forcer un rollback métier : ni e-mails ni marqueur 100 % persistés.
- Programmer quotidien/hebdomadaire, vérifier quantités et quatre PDF OT/CV, puis relancer le planificateur : aucune nouvelle édition pour la même période.
- Deux planificateurs concurrents, deux mises à jour dossier concurrentes ; contrôler la gestion des conflits.
- SMTP coupé puis rétabli, destinataire retiré/désactivé, limite de taille des PDF.
- Confirmer rapport CV V89 et chargement manuel V88.1.

```bash
php bin/phpunit tests/Unit/NotificationsRubriquesTest.php
```

Adapter le lanceur PHPUnit à votre installation.
