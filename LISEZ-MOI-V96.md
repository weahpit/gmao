# CITRAC PROCESS — V96

Mise à jour cumulative sur V95. Fusionner avec votre installation : ce ZIP n’est pas une installation Symfony autonome et ne contient pas vos fichiers d’environnement, secrets SMTP, configuration serveur ni toutes les dépendances installées.

## 1. Correction du blocage de compilation

La méthode privée `ExportsPdrV95Controller::file()` entrait en collision avec la méthode protégée `AbstractController::file()` de Symfony. Elle est renommée **exportResponse()**, avec les deux appels Excel/PDF actualisés. La méthode héritée reste intacte ; on ne tente pas de corriger seulement sa visibilité, ce qui laisserait une signature incompatible.

Le nom de classe V95 et ses routes sont conservés pour ne pas casser les liens. Copier le contrôleur corrigé puis vider le cache de production. Si PHP OPcache conserve l’ancien fichier, redémarrer le processus PHP ou utiliser le mécanisme de réinitialisation proposé par l’hébergeur.

## 2. E-mails métier détaillés

Les nouveaux messages sont enrichis **au déclenchement du traitement métier**, avant mise en file. Le même détail figure dans la version texte et la version HTML échappée.

- **DA création, réception et validation** : référence, demandeur, service, motif, état, auteurs et dates de création/soumission/validation, commentaire DG, traitement, fournisseur, commande/service et bon de sortie si renseignés. Toutes les lignes enregistrées sont reprises, y compris une ligne refusée : code, désignation, quantité demandée, quantité proposée ou validée, stock à la demande, disponibilité, décision, à commander et observation. L’unité est affichée si elle existe ; aucune unité n’est inventée. Les valeurs proposées avant validation DG ne sont pas présentées comme une validation définitive.
- **Bons de sortie PDR** : demandeur/service, référence, état, auteurs/dates des étapes et refus/contrôle ; lignes avec quantité sortie, stock avant/après et mention.
- **Alertes PDR** : article/code/modèle/type, stock enregistré et seuil, en plus du stock calculé et de la date déjà inclus. Le stock enregistré n’est pas assimilé au stock calculé.
- **Déchets/refonte** : agent/service/emplacement, rubrique/nature, quantité/unité, motif, dates, état et contrôle disponibles. Initialisation : inventaire, stock théorique, écart et auteur.
- **Dossiers à 100 %** : références OT/BL, client, propriétaire, produit, destination, tonnage, conteneurs, navire/booking, dates, CV et campagne renseignés.
- **Réunions** : titre, objet, lieu, horaires Abidjan, état, création/clôture et nombre de participants. Les comptes rendus restent en pièce jointe comme précédemment.
- **Rapports périodiques et rapport DG** : leurs tableaux/PDF détaillés et leur circuit existant sont préservés.

Les champs absents sont signalés « Non renseigné ». Pas de limite arbitraire au nombre d’articles exportés dans le corps. Les identifiants techniques, jetons, mots de passe, signatures et fichiers privés ne sont pas copiés par introspection. Les conversations privées/réclamations restent volontairement des avis de disponibilité : leur contenu ne doit pas être diffusé à des listes de destinataires par ce changement général.

**Messages déjà envoyés ou déjà préparés avant V96 :** leur corps ancien n’est pas réécrit et aucun e-mail n’est rejoué automatiquement. Créer une nouvelle DA ou déclencher une nouvelle étape pour constater le nouveau contenu. Les détails sont un instantané, pas une lecture des données au moment de la réception. Les destinatataires sont ceux déjà configurés ; vérifiez qu’ils sont autorisés à recevoir ces informations détaillées.

La page de test des notifications utilise un exemple de DA fictive. Ses champs non remplacés illustrent le modèle ; ce test ne représente pas une demande réelle.

## 3. Nom d’expéditeur

Lorsqu’un message utilise l’adresse **support.citrac@ndiasoft.com**, son en-tête From reçoit le nom **Support CITRAC**. Le changement s’applique au worker de notifications métier, au worker réclamations, au test LWS et aux envois compte rendu/alerte de connexion lorsqu’ils utilisent cette même adresse. Les autres expéditeurs restent inchangés. Identifiants SMTP, mot de passe, expéditeur technique et Reply-To ne sont pas modifiés.

Les messageries affichent généralement ce nom dans la liste des messages. **L’adresse réelle reste visible dans les détails/en-têtes, et certains clients affichent le nom et l’adresse** : il n’est pas possible de la cacher totalement ni de forcer le rendu du carnet d’adresses du destinataire.

## 4. Pages système CITRAC

Pages HTML indépendantes du gabarit applicatif, pour fonctionner sans menus, compte connecté ou lecture de la base : logo, code, message sans détail d’exception, accueil, connexion et contact Support CITRAC.

Codes spécifiques : **400, 401, 403, 404, 405, 410, 419, 422, 429, 500, 502, 503 et 504**, plus un gabarit générique et une page informative **302**.

Les surcharges TwigBundle sont placées dans `templates/bundles/TwigBundle/Exception/`. Le rendu dépend de votre configuration Symfony/TwigBundle de production. Aucun subscriber n’intercepte toutes les réponses : les réponses JSON/API, les redirections, en-têtes de sécurité et codes HTTP restent gérés normalement.

**302 n’est pas une erreur** : les redirections de connexion, de formulaire ou de notification continuent de fonctionner. La page 302 est un gabarit informatif de secours/aperçu, pas un écran forcé sur chaque redirection. Les erreurs 502/503/504 émises directement par Apache/Nginx/LWS avant Symfony nécessitent un paramétrage séparé de l’hébergeur ; ces gabarits ne peuvent pas s’exécuter si PHP ne démarre pas.

Aperçu administrateur disponible depuis **Administration → Pages système CITRAC**, ou la route `citrac_pages_systeme_apercu` avec le code souhaité. L’aperçu renvoie volontairement HTTP 200 et est protégé ROLE_ADMIN ; les pages réelles d’exception conservent leur statut. Ne pas créer volontairement une panne en production pour tester la page 500.

## 5. Deux thèmes ajoutés

- **Gris très clair dégradé** : fond blanc/gris doux, menu clair et textes foncés.
- **Motif simple** : petits points discrets sur fond clair ; cartes de contenu blanches pour garder une bonne lisibilité.

Les 7 thèmes précédents restent disponibles. Les nouveaux choix figurent dans le sélecteur, la liste autorisée serveur et l’initialisation ; le choix utilise le mécanisme de sauvegarde existant (compte utilisateur et navigateur). Pas de migration de schéma V96. Le sélecteur devient défilable pour rester accessible sur les petites hauteurs.

## Installation

1. Sauvegarder et fusionner **src/, templates/ et public/**. Ne pas remplacer entièrement public/ ni supprimer photos/documents/dépendances. Conserver config/, bin/, vendor/, .env et secrets SMTP.
2. Vérifier que les services V96 sont autowirés/autoconfigurés comme ceux du projet.
3. Si la migration V95 n’avait pas pu être appliquée à cause du blocage de compilation, l’appliquer après copie du correctif, selon LISEZ-MOI-V95.md. **Ne pas la rejouer si elle est déjà enregistrée.** Elle reste nécessaire aux alertes et au journal DG V95.
4. Depuis la racine de votre application :

```sh
php bin/console cache:clear --env=prod --no-debug
php bin/console lint:container --env=prod --no-debug
php bin/console lint:twig templates/systeme templates/bundles/TwigBundle/Exception templates/base.html.twig templates/emails/notifications --env=prod --no-debug
php bin/console debug:router citrac_pages_systeme_apercu --env=prod
php bin/console debug:container 'App\Service\Notifications\DetailsObjetsEmailsV96' --env=prod
```

Si un autre composant applicatif bloque encore la compilation, conserver le message exact et ne pas supprimer les migrations ou modifier les secrets pour contourner l’erreur. Recharger complètement le navigateur pour les nouveaux CSS/JS.

## Recette serveur

- Charger inventaire/opérations ; vérifier que le cache se compile puis tester Excel/PDF datés.
- Créer une DA de test comportant plusieurs articles, un stock nul, une ligne à commander et une validation partielle. Vérifier les mails création/réception/validation et les quantités demandées/validées, sans confusion avec la livraison.
- Contrôler le nom « Support CITRAC » dans une boîte destinataire, puis vérifier l’adresse technique dans les détails. Les contacts déjà enregistrés par le destinataire peuvent imposer leur propre libellé.
- Tester une URL inexistante en **prod avec APP_DEBUG=0** : HTTP 404 et page CITRAC. En développement, Symfony peut afficher sa page de diagnostic. Vérifier que les endpoints JSON restent JSON et que les redirections de connexion/formulaire restent fonctionnelles.
- Choisir chacun des nouveaux thèmes, recharger la page et reconnecter le compte ; contrôler textes de menu, cartes et sélecteur sur mobile.
- Conserver les tâches V95 du rapport DG à 20 h Abidjan et les workers e-mail déjà configurés. V96 ne crée aucune nouvelle tâche planifiée.

## Vérification effectuée

542 fichiers PHP analysés par le moteur PHP 8.3.37 WebAssembly avec TOKEN_PARSE. Tests isolés exécutés sur les vraies entités DA/BonSortie et les services de détail/modèles : trois lignes, quantité décimale, validation partielle, ligne refusée et corps des trois mails DA. Collision avec la méthode héritée vérifiée avec un double du contrôleur Symfony ; nom d’expéditeur vérifié avec un double de Mime Address. Ces doubles ne remplacent pas lint:container ni un test de la version Symfony installée.

Fixtures navigateur et inspection visuelle : pages système/logo desktop-mobile, deux thèmes et sélecteur, e-mail DA détaillé et échappement HTML. Le rendu Twig des fixtures utilise Twig JS, pas le moteur serveur. **Pas de test complet Symfony/PostgreSQL/SMTP ni de réception réelle**. Le changement est vérifié isolément ; la recette serveur ci-dessus demeure nécessaire.
