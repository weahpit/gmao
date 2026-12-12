# CITRAC PROCESS — V95

Mise à jour cumulative sur V94, conservant les fonctions précédentes et la configuration des notifications e-mail. Le ZIP est une **mise à jour à fusionner**, pas une installation Symfony autonome : la configuration, bin/console, les dépendances serveur et les fichiers d’environnement de votre installation restent nécessaires.

## Fonctionnalités

- **Utilisateurs / Choices** : rôles sélectionnés, résultats, recherche et indicatif de recherche en noir gras.
- **État du compte unique** : Actif, Bloqué ou Inactif dans une seule liste. Les setters de l’entité désactivent l’état opposé. Une contrainte PostgreSQL empêche active=true et bloque=true. Les comptes précédemment doubles sont normalisés en Bloqué ; aucune réactivation automatique.
- **Inventaire PDR** : Excel natif .xlsx et PDF avec en-tête/logo CITRAC, date sélectionnée et nom de fichier daté. Les exportations utilisent la même extraction que le tableau, sans dupliquer les anciens mouvements ambigus et en conservant le périmètre PDR/AQ autorisé. Elles couvrent tous les articles autorisés, pas seulement la page affichée ; les filtres textuels/état à l’écran ne sont pas appliqués à l’export.
- **Opérations journalières PDR** : page réorganisée comme l’inventaire, date, recherche, filtre Entrées/Sorties/Anomalies, nombre d’opérations, détail article/référence/nature/quantité/service/bon/avant/après/heure/observation, exports Excel et PDF CITRAC. Les KPI comptent des opérations : ils n’additionnent pas des pièces ou unités différentes. Les anciens stocks avant/après inconnus restent vides.
- **Cloche** : menu des 50 alertes récentes et compteur des non lues ; contrôle par utilisateur, ouverture POST protégée CSRF, marquage lu et redirection. DA vers la liste adaptée aux droits DG/PDR/demandeur ; bons vers la liste autorisée ; réunion vers une fiche limitée, puis gestion complète réservée administrateur. Les alertes DA vont aux comptes DG/PDR et au créateur identifié ; bons aux DG/PDR ; réunions aux administrateurs et destinataires internes configurés pour la rubrique. Les participants externes sans compte ne reçoivent pas d’alerte de cloche. Chargement à l’arrivée sur la page et à l’ouverture du menu, **sans rafraîchissement périodique du navigateur**. Pas de reprise automatique des anciennes notifications.
- **Rapport DG de 20 h Abidjan** : nouveau journal transversal, résumé par module dans l’e-mail et détail PDF CITRAC joint. Destinataires : comptes actifs, non bloqués, habilités ROLE_DG (hiérarchie incluse), e-mail valide. Ne repose pas sur un interrupteur d’une rubrique existante. Éligibilité revérifiée avant envoi. Une clé quotidienne et un verrou PostgreSQL empêchent de préparer plusieurs éditions pour la même coupure.

## Périmètre réel du rapport

Le rapport couvre les **créations, modifications et suppressions d’entités enregistrées par l’ORM Doctrine depuis l’installation V95**, sur les modules de l’application. Date de journalisation, module, entité/référence, action, auteur et changements des champs métier autorisés sont consignés. Les détails RH sont restreints ; secrets, signatures, messages privés, salaires et données médicales ne sont pas exportés. Les chaînes détaillées sont limitées à 500 caractères au journal ; certaines collections/contenus complexes ne sont pas détaillés. Le PDF découpe les longues modifications en lignes de continuation.

La période est **[20 h la veille, 20 h aujourd’hui[**, heure Africa/Abidjan (UTC+0). Les activités après 20 h paraissent le lendemain. Le premier rapport peut être partiel selon l’heure d’installation. Aucune reconstitution des jours antérieurs. Les lectures/connexions, écritures SQL directes, mises à jour DQL en masse et changements de collections sans modification de l’entité ne sont pas garantis dans ce journal. Les écritures différées non encore validées à l’heure de lecture peuvent manquer au rapport ; ce n’est pas un audit exhaustif des transactions. Un jour entièrement manqué ne fait pas l’objet d’un rattrapage automatique historique.

## Installation — ordre impératif

1. Sauvegarder base et fichiers. Passer temporairement en maintenance et arrêter les tâches qui écrivent en base.
2. Fusionner src/, templates/ et public/. **Ne pas supprimer les bibliothèques, photos ou documents existants.** Préserver config/, bin/, vendor/, fichiers .env, secrets SMTP et paramètres de production. Choices et le logo CITRAC sont fournis ; les autres dépendances restent celles du serveur.
3. Vérifier que votre configuration Doctrine découvre les entités Notification et les migrations dans src/Migrations sous DoctrineMigrations. Les services/listeners V95 doivent être autowirés/autoconfigurés comme les précédents. La configuration serveur n’était pas incluse dans l’archive reçue : elle doit être conservée et vérifiée, pas recréée arbitrairement.
4. Vérifier les migrations V90/V91 déjà installées (tables notification_mail, notification_evenement et règles e-mail), puis appliquer la V95 **avant la reprise des écritures**. Le nouveau listener nécessite ses tables dès son premier flush.

Depuis la racine de votre application, à adapter à votre hébergement :

```sh
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261209200000' --up --env=prod
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates/base.html.twig templates/admin/users/index.html.twig templates/inventaires/index.html.twig templates/mouvements_stock/operations_jour.html.twig templates/notifications --env=prod
php bin/console doctrine:schema:validate --env=prod
php bin/console debug:container 'App\Service\Notifications\RapportDgV95' --env=prod
php bin/console debug:container 'App\EventListener\ActivitesEtAlertesV95Listener' --env=prod
```

Ne pas exécuter aveuglément toutes les anciennes migrations si votre installation contient déjà leurs changements. Ne pas utiliser doctrine:schema:update --force pour remplacer la migration. La migration refuse un serveur non PostgreSQL ou une identification ambiguë de la table utilisateur. Elle crée deux tables public et une contrainte utilisateur ; rollback supprime le journal/alertes, sans restaurer les anciens comptes incohérents.

5. PHP doit disposer de zip pour Excel, mbstring et des bibliothèques FPDF déjà utilisées dans votre projet. Le dossier var/cache/citrac-exports doit être inscriptible ; les fichiers temporaires Excel sont supprimés après lecture.
6. Vérifier les rôles DG, e-mails et SMTP LWS, installer les tâches planifiées ci-dessous, puis reprendre les écritures.

## Planification serveur — nécessaire pour l’envoi à 20 h

La livraison fournit les commandes ; elle **n’installe pas le cron de votre hébergement**. Le fuseau d’Abidjan n’a pas de changement été/hiver. Programmer la première exécution à **20:00 UTC/Abidjan**. Si le planificateur utilise un autre fuseau, convertir l’heure ; ne pas supposer que l’option CRON_TZ est prise en charge.

Les chemins ci-dessous sont des exemples à remplacer par ceux de votre installation, avec le bon exécutable PHP. Les journaux doivent être protégés et leur rotation configurée.

```cron
# Préparation quotidienne à 20 h UTC, puis tentative d'envoi.
0 20 * * * /CHEMIN_PHP/php /CHEMIN_APPLICATION/bin/console app:citrac:rapport-dg --env=prod >> /CHEMIN_APPLICATION/var/log/rapport-dg.log 2>&1 && /CHEMIN_PHP/php /CHEMIN_APPLICATION/bin/console app:notifications:envoyer --limit=200 --env=prod >> /CHEMIN_APPLICATION/var/log/notifications.log 2>&1
# Reprise de la préparation si un incident ponctuel survient : même clé, pas de double édition.
*/5 20-23 * * * /CHEMIN_PHP/php /CHEMIN_APPLICATION/bin/console app:citrac:rapport-dg --env=prod >> /CHEMIN_APPLICATION/var/log/rapport-dg.log 2>&1
# Worker commun : seulement si aucune tâche équivalente n'est déjà installée.
* * * * * /CHEMIN_PHP/php /CHEMIN_APPLICATION/bin/console app:notifications:envoyer --limit=200 --env=prod >> /CHEMIN_APPLICATION/var/log/notifications.log 2>&1
```

La commande de préparation ne crée pas de nouvelle édition avant 20 h. Le worker traite aussi les notifications existantes et retente les échecs SMTP avec temporisation. Une file importante, une panne SMTP ou un serveur indisponible peuvent retarder la réception : 20 h est l’heure de préparation/première tentative, pas une garantie de remise e-mail à la seconde.

## Recette sur le serveur

1. Vérifier les trois états, les couleurs de lignes et le rejet d’un état invalide, y compris un ancien compte simultanément actif/bloqué après migration. Tester les API legacy : la contrainte doit empêcher un double état.
2. Vérifier Choices noir gras, recherche, sélection/retrait de rôles et visibilité mobile.
3. Comparer inventaire écran/Excel/PDF pour plusieurs dates, la date du nom/en-tête et les références. Tester historiques ambigus, anomalies, stock nul/faible, périmètre AQ et refus d’un compte sans droits. Ouvrir le XLSX dans Excel/LibreOffice ; les titres sont CITRAC, pas des formules importées. Pour les longs libellés, ajuster la hauteur de ligne dans le tableur si nécessaire. Inspecter logo, pagination PDF et lignes de continuation sur un export long.
4. Tester opérations : dates, recherche/nature, quantités, stocks avant/après inconnus, exports datés et droit d’accès.
5. Créer une DA/réunion de test : cloche, compteur, ouverture et retour au bon module. Vérifier qu’un autre compte ne peut lire/ouvrir l’identifiant d’une alerte, CSRF invalide refusé, comptes bloqués exclus. Configurer les destinataires REU dans Notifications par e-mail si des comptes internes non administrateurs doivent être alertés.
6. Produire quelques activités de test dans plusieurs modules puis, après 20 h Abidjan, lancer app:citrac:rapport-dg puis app:notifications:envoyer. Vérifier réception DG, PDF joint, période et confidentialité. Relancer la préparation : aucune nouvelle édition. Tester la désactivation d’un DG entre préparation et envoi : son message doit être ignoré.
7. Contrôler les journaux cron le lendemain et la conservation des fonctions V93/V94. Ne pas supprimer l’historique de notifications pour forcer un nouvel envoi de test.

## Contrôles locaux et limites

Syntaxe PHP vérifiée avec un analyseur statique, JavaScript et structure Twig contrôlés. Fixtures navigateur testées : Choices noir gras, état unique, synchronisation date d’export, filtres/date des opérations, cloche/compteur/formulaires POST-CSRF et absence d’intervalle réseau ; rendus desktop/mobile inspectés. **Symfony/PHP natif, PostgreSQL, générations Excel/PDF réelles et SMTP non exécutés ici**. Le cron, les droits réels, le conteneur Doctrine et la remise e-mail restent à valider sur le serveur. Les fixtures ne sont ni des captures de votre base ni des tests Symfony.
