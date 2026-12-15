# CITRAC GMAO — V118 : routes, présence visuelle, IP/pays et toasts

## 1. Correction des erreurs d’ouverture
Les erreurs signalées provenaient de trois anciennes références de routes conservées dans base.html.twig : citrac_activites, citrac_personnes et citrac_presence_battement. La V118 supprime les anciens liens redondants et le bloc de présence obsolète. Le script global de présence n’est désormais chargé qu’une fois, avec une protection supplémentaire contre une initialisation double.

Les liens principaux utilisent citrac_journal_audit, citrac_presence et citrac_presence_signal. Les trois anciens noms restent aussi définis comme routes de compatibilité pour les liens déjà diffusés :
- citrac_activites → journal des activités ;
- citrac_personnes → présence ;
- citrac_presence_battement → signal POST authentifié/protégé par CSRF.

90 références de routes nommées statiques de base.html.twig ont été comparées aux attributs des contrôleurs, en tenant compte des préfixes de noms de classes. Cette vérification ne remplace pas le chargement du routeur Symfony installé.

## 2. Présence : couleurs et voyants
- Bandeau bleu/vert contrasté.
- Compteurs et badges verts pour les personnes connectées, orange pour les inactives et rouges pour les déconnectées.
- Voyant coloré avec libellé textuel : l’état ne repose pas uniquement sur la couleur.
- Recherche et tableau conservés ; défilement horizontal dans le tableau sur petit écran.
- Actualisation toutes les 30 secondes, avec mise à jour des compteurs, voyants, IP et pays.

Les compteurs portent sur les résultats filtrés affichés (500 maximum), pas nécessairement sur tout l’annuaire. Les règles de présence V117 restent inchangées : signal récent de moins de 2 minutes ; activité de moins de 5 minutes pour « connectée ».

## 3. IP publique et pays
L’IP est obtenue côté serveur avec Request::getClientIp(), puis validée comme adresse publique IPv4/IPv6. Les adresses privées, de boucle locale, réservées, multicast IPv4 et NAT partagé IPv4 sont écartées. Une IP inconnue/non publique est affichée « Non disponible ».

La table de présence conserve la dernière IP observée, le code pays, son nom et la source de géolocalisation. Pour un utilisateur ayant plusieurs sessions, la page sélectionne d’abord une session joignable puis la plus récente ; sinon elle affiche la dernière observation disponible. Ce n’est pas un inventaire des IP de toutes ses sessions.

### Configuration derrière un proxy
Si votre hébergement utilise un reverse proxy/CDN, configurez précisément les trusted_proxies et les en-têtes de confiance de Symfony pour vos propres proxys. Ne faites pas confiance à tous les clients Internet. Un X-Forwarded-For envoyé par un client non fiable n’est pas utilisé comme preuve d’IP. Sans configuration adéquate, l’IP du proxy peut être relevée à la place de celle de l’utilisateur.

### Géolocalisation : activation nécessaire
**Aucune IP n’est envoyée à un service tiers par défaut.** Tant qu’aucune source GeoIP n’est configurée, le pays affiche « Non déterminé » ; aucune valeur n’est inventée.

Option A — base locale (recommandée) :
- Installer une base de pays compatible MaxMind GeoLite2-Country, maintenue à jour, selon la licence du fournisseur.
- Installer le lecteur PHP `geoip2/geoip2` dans votre projet : `composer require geoip2/geoip2`.
- Définir la variable serveur **CITRAC_GEOIP_DATABASE** avec le chemin de votre fichier .mmdb accessible en lecture au processus PHP. Ne placez pas cette base dans un dossier public.

Option B — service externe activable :
- Définir la variable serveur **CITRAC_GEOIP_REMOTE=1**.
- Le composant Symfony HttpClient doit être installé (`composer require symfony/http-client` si nécessaire).
- Le serveur interroge alors `https://ipwho.is/<IP>` en HTTPS, avec un délai maximal de 2 secondes et sans redirection. Seule l’IP est transmise, pas le compte, son e-mail ni un jeton.
- Informer les utilisateurs, vérifier votre politique de confidentialité et les conditions/quotas du fournisseur avant l’activation. Un échec/quota laisse le pays non déterminé et ne bloque pas la connexion.

Les deux variables sont lues dans l’environnement du processus PHP ; vérifiez leur disponibilité réelle avec votre hébergeur. L’archive ne modifie pas votre .env ou votre configuration d’hébergement. Après activation/changement de source, une nouvelle connexion ou un changement d’IP provoque une nouvelle recherche ; le résultat est ensuite réutilisé pour cette IP de session.

Le pays d’une IP est approximatif : VPN, proxy, NAT, réseaux mobiles et bases GeoIP peuvent fausser le résultat. Il ne représente pas la position exacte de la personne. Les colonnes IP/pays restent visibles uniquement aux profils ROLE_ADMIN ou ROLE_DG, pas dans les toasts.

## 4. Toasts de connexion/déconnexion
Les utilisateurs authentifiés dont une page reste ouverte reçoivent un petit message quand **un autre utilisateur** se connecte ou se déconnecte explicitement.
- Vérification toutes les 15 secondes depuis les pages visibles ; ce n’est pas une diffusion WebSocket instantanée.
- Initialisation sur les événements courants, sans rejouer les anciennes connexions au chargement de chaque page.
- Curseur numérique et déduplication ; jusqu’à 50 événements par lecture, sur les 5 dernières minutes.
- Toast vert pour la connexion, rouge pour la déconnexion ; nom et heure UTC seulement.
- Fermeture manuelle ou automatique après 9 secondes ; 4 toasts maximum à l’écran.
- Texte échappé ; aucune adresse IP, pays, e-mail ou clé de session envoyé aux autres utilisateurs.
- Ses propres événements ne sont pas retournés à l’utilisateur.

Les événements correspondent aux connexions/déconnexions de sessions, pas à une garantie que toutes les sessions d’un même utilisateur soient fermées. Un utilisateur ayant plusieurs sessions peut donc produire une notification de déconnexion tout en ayant une autre session joignable.

La fermeture d’onglet, la perte réseau et l’expiration estimée du signal n’émettent pas de faux événement de déconnexion explicite : l’état de présence évolue après le délai V117, mais aucun toast « logout » n’est fabriqué. Les événements anciens ou survenus pendant une longue absence peuvent ne pas être montrés. Les échecs de connexion ne sont pas diffusés publiquement.

## 5. Migration et installation
Cette archive est cumulative et conserve V115, V116 et V117.

1. Sauvegardez le projet et PostgreSQL.
2. Fusionnez public/, src/ et templates/ avec le projet installé. Remplacez bien base.html.twig et les contrôleurs livrés ; ne supprimez pas les configurations, dépendances ou médias existants.
3. Vérifiez `php bin/console doctrine:migrations:status`.
4. Appliquez les migrations en attente : `php bin/console doctrine:migrations:migrate --no-interaction`.
   La nouvelle migration est **DoctrineMigrations\Version20261215190000**, après la V117 Version20261215180000.
5. Videz le cache : `php bin/console cache:clear`. Actualisez les navigateurs (Ctrl+F5).
6. Vérifiez les routes avec `php bin/console debug:router` : citrac_journal_audit, citrac_presence, citrac_presence_signal, citrac_presence_notifications et les trois alias de compatibilité doivent exister.
7. Configurez une source GeoIP si vous souhaitez renseigner les pays, puis reconnectez les utilisateurs pour actualiser leurs observations.
8. Faites une recette avec deux utilisateurs/navigateurs, une connexion et un logout explicite ; vérifiez aussi les droits d’accès et l’IP relevée derrière votre éventuel proxy.

La migration ajoute les colonnes de localisation et la table citrac_notice_v118 (séquence d’événements). Les données existantes ne sont pas géolocalisées rétroactivement. Aucun poids/stock ou mouvement métier n’est modifié. Le retour arrière est refusé si des données V118 sont présentes.

La table de notifications n’a pas de déclencheur d’audit ; les sondages de présence/notifications sont exclus des événements HTTP afin de ne pas remplir le journal artificiellement. La conservation de cette table et des IP est à définir avec votre politique de confidentialité ; aucune purge arbitraire n’est imposée.

## 6. Vérifications effectuées
- Syntaxe de 595 fichiers PHP, scripts JavaScript publics et scripts rendus de test.
- Régression PHP V115/V116/V117 ; validation des IP publiques IPv4/IPv6, normalisation pays, enregistrement/feed des notifications et garde de migration V118.
- PostgreSQL embarqué/PGlite : migrations V99/V117/V118, présence multi-session, stockage/sélection IP-pays, feed ordonné et exclusion des événements personnels, absence de champs privés dans le feed, audit transactionnel et rollback.
- Quatre rendus Twig.js ; route-name inventory de base.html.twig ; unicité du script et du bloc de signal.
- Chromium : couleurs/voyants, IP/pays et compteurs après actualisation, toasts de deux types, fermeture/expiration/déduplication, texte utilisateur échappé, absence de double signal, comportement mobile, absence d’erreurs JavaScript.
- Revue visuelle de la présence bureau/mobile avec toasts et du journal ; empreintes et intégrité de l’archive.

**Non vérifiés ici :** conteneur/routeur Symfony complet, événements de sécurité et permissions sur une installation réelle, migrations Doctrine sur votre PostgreSQL/LWS, IP réelle derrière votre proxy et géolocalisation réelle avec votre base ou le service distant. Les tests PHP utilisent des doubles et les captures des données fictives/base simplifiée. Les exemples d’IP/pays dans les captures ne sont pas vos connexions.

L’archive source fournit public/, src/ et templates/ : la livraison se fusionne avec votre projet, elle ne remplace pas un projet Symfony autonome ni sa configuration.
