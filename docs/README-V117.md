# CITRAC GMAO — V117 : journal des activités et présence

## Livraison cumulative
Cette version reprend la V116 (modification des lots) et toutes les évolutions antérieures de l’archive CitracGmao.zip actualisée. Le journal transactionnel V95/V99 est conservé et enrichi. Aucun historique ancien d’accès ou de présence n’est inventé.

## 1. Journal des activités
Menu Administration : **Journal de toutes les activités**, route `/administration/journal-audit`. Accès réservé aux profils ROLE_ADMIN ou ROLE_DG.

Événements disponibles :
- CREATION, MODIFICATION, SUPPRESSION : événements métier transactionnels issus des déclencheurs PostgreSQL existants ; ils sont annulés avec la transaction si celle-ci est annulée.
- LECTURE : requête de lecture d’une page/route applicative.
- OPERATION : requête non sûre (ex. POST, PUT, DELETE), avec son code HTTP. Cela représente une requête, pas nécessairement une modification métier réussie. Une opération peut donc avoir un événement HTTP et plusieurs changements transactionnels.
- CONNEXION, DECONNEXION, ECHEC_CONNEXION : événements de sécurité.
- ACCES_REFUSE : réponse 401/403 ; ERREUR : réponse 5xx.

Filtres par module, action, auteur interne, objet/identifiant et dates. Pagination de 50 événements. Les détails restent repliables. Le lien vers la présence est disponible sur cette page.

L’auteur est identifié sous la forme « Utilisateur UUID », sans recopier l’adresse e-mail dans le journal. Les nouveaux événements HTTP ne stockent que le nom technique de la route, la méthode et le code HTTP. Aucune URL complète, query string, valeur de formulaire, mot de passe, jeton, cookie, adresse IP ou corps de requête n’est enregistré. Les valeurs sensibles des changements métier restent masquées selon les règles V99.

### Portée réelle
Le journal couvre les routes applicatives traitées par Symfony et les tables métier existantes équipées des déclencheurs d’audit, notamment les schémas public et maintenance. V117 ajoute les déclencheurs aux tables admissibles présentes au moment de la migration lorsqu’ils manquent.

Sont exclus : les fichiers statiques, sous-requêtes, routes internes de diagnostic, requêtes OPTIONS, signaux de présence et lectures GET AJAX automatiques réussies (badges, rafraîchissements). Les erreurs/refus AJAX sont journalisés. Les futures tables créées après la migration devront recevoir un déclencheur d’audit. Les messages internes, les flux hors Symfony et les appels directs à des services externes ne sont pas un inventaire exhaustif de toutes les actions possibles.

Une erreur de stockage des nouveaux événements ne bloque pas l’utilisateur ; un avertissement est envoyé au journal technique existant. Le journal n’est pas une preuve inviolable face à un administrateur de base de données. Aucun journal antérieur manquant n’est reconstitué.

## 2. Présence des personnes
Menu **Présence des utilisateurs**, route `/administration/personnes-connectees`, également réservé à ROLE_ADMIN/ROLE_DG. La page présente les comptes existants, y compris ceux jamais observés, avec recherche par nom/e-mail et filtre par état. Maximum 500 comptes par affichage ; restreignez la recherche pour les grands annuaires.

États calculés côté serveur :
- **Connectée** : au moins une session ayant envoyé un signal dans les 120 dernières secondes et ayant une activité dans les 5 dernières minutes.
- **Inactive** : une session est toujours joignable mais sans activité récente.
- **Déconnectée** : déconnexion explicite, absence de signal depuis plus de 120 secondes, ou compte jamais observé.

Le nombre de sessions joignables et les dernières connexion, activité, signal et déconnexion explicite sont affichés. Heures UTC. Si plusieurs sessions existent, la déconnexion de l’une ne déconnecte pas les autres. Les onglets d’une même session partagent la même ligne de présence.

Un signal est envoyé toutes les 30 secondes depuis les pages authentifiées visibles. Les interactions clavier/pointeur/défilement/tactile servent à mesurer l’inactivité, sans enregistrer les touches ou leur contenu. Un rafraîchissement automatique ne maintient pas artificiellement l’activité humaine. La page de présence se rafraîchit toutes les 30 secondes et conserve ses dernières données en signalant un échec réseau.

### Limites de la présence
Il s’agit d’une estimation, pas d’un accès à la liste exacte des sessions du serveur. Fermer un navigateur, masquer un onglet, perdre le réseau ou suspendre un appareil conduit à l’état déconnecté après expiration du délai. Aucun événement de déconnexion explicite n’est inventé pour ces cas. Les API sans session navigateur et les clients sans JavaScript ne peuvent pas être considérés comme durablement joignables. Une session signalée joignable ne garantit pas que son expiration d’authentification soit synchronisée à la seconde.

## 3. Sécurité et stockage
Le signal est un POST authentifié, protégé par CSRF, et ne permet pas de choisir l’utilisateur cible. Une clé aléatoire propre à la session et à l’utilisateur est conservée dans la session ; seule son empreinte SHA-256 est stockée dans la table de présence. Le véritable identifiant de session et les jetons CSRF ne figurent ni dans cette table ni dans le journal.

La nouvelle table `public.citrac_presence_v117` n’est pas auditée par les déclencheurs, afin d’éviter une boucle et une accumulation de milliers de signaux dans le journal. Les données des pages sont échappées et les données dynamiques sont insérées comme texte, sans HTML actif. Les réponses administratives et de présence sont privées et non mises en cache.

Aucune suppression automatique d’historique ni durée de conservation arbitraire n’est imposée. Définissez votre politique de conservation, les sauvegardes, les habilitations et l’information des utilisateurs avant la production ; surveillez le volume du journal et des anciennes sessions.

## 4. Installation
1. Sauvegardez le projet installé et la base PostgreSQL.
2. Fusionnez public/, src/ et templates/ avec le projet existant sans supprimer configurations, dépendances et médias.
3. Vérifiez `php bin/console doctrine:migrations:status`.
4. Appliquez les migrations en attente avec `php bin/console doctrine:migrations:migrate --no-interaction`. La migration V117 est `DoctrineMigrations\Version20261215180000`. Elle exige les migrations du journal V95/V99 et la table `public."user"`.
5. Exécutez `php bin/console cache:clear`, actualisez les navigateurs avec Ctrl+F5.
6. Vérifiez que l’autoconfiguration habituelle des services App est active, comme pour les abonnés existants du projet. Aucun remplacement de votre configuration Symfony n’est fourni.
7. Recette : deux utilisateurs/différents navigateurs ; connexion, activité, inactivité, fermeture navigateur puis délai ; déconnexion d’une seule session ; accès interdit avec un profil non autorisé ; filtres du journal ; modification métier et rollback.

La migration ajoute une table et des index, et équipe les tables métier admissibles. Le retour arrière est refusé si des lignes de présence existent, pour éviter de supprimer cet historique. Les déclencheurs métier ajoutés restent utiles à l’audit et ne sont pas retirés par le retour arrière V117.

L’archive source contient public/, src/ et templates/ uniquement : la livraison se fusionne avec votre installation ; elle n’est pas un projet Symfony autonome avec toutes ses dépendances.

## 5. Vérifications et limites de recette
- Analyse syntaxique de 593 fichiers PHP et de tous les scripts JavaScript publics.
- Tests PHP isolés de présence : empreinte stable, changement d’utilisateur, âge d’inactivité borné, métadonnées autorisées, absence de clé de session dans le journal, déconnexion ciblée, garde de retour arrière. Régression V115/V116 conservée.
- PostgreSQL embarqué/PGlite : migration V99/V117, calcul des trois états, comptes jamais observés, sessions multiples, filtres, déconnexion explicite, absence de déclencheur de présence, audit transactionnel de production et rollback.
- Twig.js : quatre rendus (journal et présence, avec et sans installation).
- Chromium : signal POST avec jeton, âge d’inactivité, rafraîchissement à 30 secondes, détails du journal, texte utilisateur échappé, absence d’erreurs JavaScript, contrôle du débordement horizontal bureau/mobile.
- Revue visuelle de quatre vues et vérification des empreintes/intégrité du ZIP.

Non exécutés ici : démarrage du conteneur Symfony complet, dispatcher de sécurité réel, authentification/logout réels, Twig PHP réel, migrations Doctrine sur votre serveur PostgreSQL et hébergement LWS. Les tests PHP utilisent des doubles de dépendances et les rendus une base simplifiée. Les contrôles d’accès/CSRF sont présents dans le code mais doivent être testés en intégration sur votre installation.
