# CITRAC — Migrations V75 pour hébergement mutualisé LWS

## Solution sans SSH ni import SQL
Cette archive est un **correctif à fusionner avec votre application V74 existante**, pas une application vide à installer. Elle fournit quatre migrations Doctrine complètes pour les évolutions V70/V72/V74/V75 et un écran administrateur temporaire qui les exécute depuis Symfony.

La nouvelle V75 répare `production.journaliser_ot_lot_v70()` même si la V70 est déjà enregistrée comme exécutée. Les anciennes migrations V70/V72/V74 sont remplacées par des variantes protégées pour traiter le cas où elles sont encore en attente ou si du SQL a été appliqué manuellement sans enregistrer les versions. Les autres migrations de votre projet sont conservées et ne sont pas exécutées par cet écran.

**PostgreSQL reste obligatoire.** Un hébergement « mutualisé » ne renseigne pas le moteur de votre base. Si votre offre LWS ne propose que MySQL/MariaDB, le correctif refuse de s'exécuter ; convertir le SQL ne suffit pas à convertir tout CITRAC. Il faudrait une base PostgreSQL accessible par PHP et le pilote PostgreSQL déjà utilisé par votre application.

## A. Mise en place par FTP ou gestionnaire de fichiers LWS
1. Sauvegarder la base et les fichiers depuis vos outils habituels. Tester sur une copie de votre installation. Prévoir une fenêtre de maintenance sans écritures des autres utilisateurs.
2. Décompresser l'archive sur votre ordinateur.
3. Dans la **racine Symfony** de l'installation (celle qui contient `src`, `templates`, `bin` et `config`, pas uniquement le dossier `public`), copier les fichiers en conservant leur chemin :
   - remplacer `src/Migrations/Version20261202170000.php` ;
   - remplacer `src/Migrations/Version20261203120000.php` ;
   - remplacer `src/Migrations/Version20261203180000.php` ;
   - ajouter `src/Migrations/Version20261203220000.php` ;
   - ajouter `src/Controller/Administration/MiseAJourLwsController.php` ;
   - ajouter `templates/administration/mise_a_jour_lws_v75.html.twig`.
4. **Ne pas remplacer** vos autres dossiers, `public`, `.env.local`, `vendor`, `config`, ni vos fichiers utilisateurs. Aucune modification d'identifiant ou mot de passe n'est demandée. Les mappings PHP corrigés en V73/V74 doivent rester installés.
5. Si Symfony conserve les anciennes routes/services en cache, vider le **contenu de `var/cache/prod`** avec le gestionnaire de fichiers, pendant la maintenance, après sauvegarde. Ne pas effacer `var/log`, les sessions ou les fichiers utilisateurs. Le cache se reconstruit à la prochaine requête ; le compte PHP doit pouvoir écrire dans `var/cache`. Si vous disposez d'un terminal, préférer `php bin/console cache:clear --env=prod`.
6. Se connecter normalement à CITRAC avec un compte `ROLE_ADMIN`.
7. Ouvrir sur votre domaine la route :

   `/administration/mise-a-jour-lws-v75`

8. Contrôler le suivi affiché. Cocher la confirmation de sauvegarde et saisir **MIGRER V75**, puis cliquer une seule fois sur **Appliquer les migrations manquantes**.
9. Attendre le résultat. Le message de réussite n'apparaît qu'après l'exécution et la vérification des quatre versions enregistrées dans le suivi Doctrine.
10. Retester l'opération OT qui échouait, l'historique des lots, les réunions, les sites/refoulés et les campagnes.
11. Après validation, retirer le contrôleur temporaire et son template, puis vider le cache de production pour retirer la route. **Conserver les quatre fichiers de migration** dans le projet.

La page utilise les routes par attributs et les services Symfony existants, comme les contrôleurs de votre projet. Elle n'est pas un fichier PHP autonome à déposer dans `public` et ne nécessite pas un nouvel accès à la base.

## B. Si vous disposez d'un terminal
La page administrateur est facultative. Après avoir copié les quatre migrations :

```powershell
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:list --env=prod
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261203220000' --up --dry-run --env=prod
```

Une simulation affiche le SQL, mais ne teste pas les contrôles qui nécessitent de l'exécuter. Sur une copie de la base, puis en production après validation :

```powershell
php bin/console doctrine:migrations:migrate --env=prod
```

**Attention :** `migrate` exécute aussi les autres migrations en attente de votre projet. Si vous n'êtes pas certain de leur état, utiliser l'écran fourni : il se limite aux quatre versions de l'archive. Ne pas rejouer une version déjà exécutée avec `execute --up`. Ne pas ajouter manuellement des versions avec `--all` et ne pas lancer `doctrine:schema:update --force`.

## C. Ce qui est appliqué
- V70 : codes des réunions et limitation des essais, parent de scission, historique des lots, déclencheurs lot/OT et correction des références ambiguës ;
- V72 : site de déchargement, indicateur refoulé, index ;
- V74 : campagnes et sous-campagnes, périodes, campagne courante unique, rattachements des lots et dossiers ;
- V75 : consolidation des structures précédentes et remplacement de la fonction OT corrigée, y compris si V70/V72/V74 avaient déjà été exécutées.

Les variables de la fonction sont renommées et les deux recherches OT utilisent explicitement :

```sql
SELECT d.numero_ot INTO v_numero_ot
FROM logistique.dossier AS d
WHERE d.id = v_dossier_id;
```

Les codes existants et historiques sont conservés ; aucun lot ancien n'est affecté arbitrairement à une campagne. L'initialisation d'un nouveau journal décrit seulement l'état courant, sans inventer un historique antérieur.

Le script exige notamment `public.reunion`, `public.stock_dechargement_cacao`, `production.lot`, `logistique.dossier` et une liaison Lot/OT identifiable par les clés étrangères. Un type, index critique, contrainte ou déclencheur incompatible peut faire arrêter l'exécution au lieu de forcer une conversion ou de supprimer des données. Si les tables métier sont dans un autre schéma que celui des migrations d'origine, une adaptation ciblée est nécessaire.

## D. Protections de l'écran
- Accès contrôlé côté serveur par `ROLE_ADMIN`, même si quelqu'un connaît l'adresse.
- Lecture du suivi uniquement sur GET ; modifications uniquement sur POST avec jeton CSRF, sauvegarde confirmée et phrase de confirmation.
- Liste blanche des quatre versions : aucun champ pour saisir du SQL ou une commande.
- Aucune commande système, aucun accès shell, aucun lancement de Composer par HTTP.
- Verrou PostgreSQL pour empêcher deux lancements concurrents de cette mise à jour.
- Exécution transactionnelle « tout ou rien » des versions sélectionnées et suivi assuré par Doctrine. La création/mise à niveau de sa table de suivi peut précéder cette transaction ; elle ne crée pas les tables métier manquantes.
- Les erreurs complètes sont journalisées côté serveur. La page affiche une référence et, lorsque disponible, le SQLSTATE, sans publier les identifiants de connexion.

La page ne sauvegarde pas votre base et ne met pas automatiquement le reste de l'application en maintenance. Les autres utilisateurs doivent cesser les écritures pendant l'opération.

## E. Limites du mutualisé et diagnostic ciblé
Cette méthode évite SSH et l'import SQL, **mais ne contourne pas les permissions PostgreSQL ni les limites LWS**. Le compte de l'application doit pouvoir créer/modifier les tables, index, fonctions et déclencheurs concernés, ainsi que les objets temporaires. Si le compte n'est pas propriétaire des objets ou si ces permissions manquent, demander à l'hébergeur la permission ou l'exécution autorisée ; le code ne peut pas l'accorder tout seul.

Les migrations imposent une attente de verrou limitée et une durée SQL limitée. LWS peut imposer une durée HTTP/PHP plus courte. Pour une base volumineuse, une exécution via terminal, tâche autorisée ou assistance LWS peut rester nécessaire. Ne pas multiplier les clics lors d'un délai d'attente : laisser l'opération se terminer et vérifier le suivi après reconnexion. Un timeout du navigateur n'est ni une preuve de réussite ni une preuve d'annulation immédiate côté serveur.

En cas de problème, transmettre uniquement :
- le message exact de l'écran ou l'erreur HTTP ;
- la référence d'erreur et les lignes correspondantes dans `var/log/prod.log` (ou la destination configurée de vos journaux) ;
- une capture du suivi des quatre versions après actualisation.

Masquer les mots de passe, adresses de connexion et données personnelles. Ne pas transmettre `.env` ou `.env.local`.

Une erreur 404 après copie peut indiquer un cache de routes non renouvelé ou un dossier d'installation incorrect. Une erreur de service Doctrine peut indiquer une configuration des migrations différente : vérifier que le chemin existant associe le namespace `DoctrineMigrations` à `src/Migrations`, sans remplacer vos autres chemins de migration. Une erreur SQLSTATE 42501 indique des droits insuffisants ; 42P01 peut indiquer une table métier antérieure absente. Ne pas masquer ces erreurs en créant une table vide au hasard.

## F. « Complète » : portée exacte
Les fichiers sont des migrations **autonomes et complètes pour les évolutions couvertes** : le SQL est intégré dans les classes, sans fichier SQL externe à importer.

Ce n'est **pas le schéma complet de tous les modules CITRAC**, ni une migration depuis une base vide. Le schéma actuel et le suivi réel des anciennes migrations ne sont pas disponibles ici. Les autres modules et migrations antérieures restent tels qu'ils sont dans votre projet. Pour une synchronisation globale, il faudra l'export de structure PostgreSQL et le suivi Doctrine, pas vos identifiants.

## G. Vérifications et retour arrière
Les quatre migrations et le contrôleur ont été contrôlés avec un analyseur syntaxique PHP ; le SQL extrait de chaque migration et ses fonctions/blocs PL/pgSQL ont été analysés par un parseur PostgreSQL. Les transactions sont gérées par Doctrine, sans `BEGIN`/`COMMIT` imbriqués dans les requêtes. Les tables temporaires peuvent être recréées entre migrations regroupées.

**PHP/Symfony/Doctrine et PostgreSQL n'ont pas été exécutés ici. Aucun test réel sur LWS n'a été effectué.** La compilation du conteneur, les permissions, les durées et les résultats métier restent à valider sur votre copie de base. Les contrôles de syntaxe ne remplacent pas cette recette.

Les migrations sont volontairement irréversibles par `down` : supprimer les journaux, codes et campagnes serait destructeur. Un retour arrière exige une restauration planifiée et cohérente de la base et de la version applicative sauvegardées.
