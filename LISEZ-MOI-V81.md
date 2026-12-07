# CITRAC PROCESS — V81 : réclamations clients et portail tickets

## Contenu livré

Module métier relié aux dossiers d’embarquement, cumulatif depuis V80. Cette archive est une mise à jour de votre application existante, pas une installation Symfony autonome.

- Création d’un ticket avec numéro aléatoire unique, dossier/OT, société cliente, objet, catégorie et description.
- Réponses et pièce jointe facultative : un fichier par message, 20 Mo maximum (limites PHP/LWS à vérifier).
- Statuts Ouvert, En cours, En attente du client, Résolu, Clôturé ; priorité Normale/Haute/Urgente ; affectation à un collaborateur habilité.
- Notes et affectations internes invisibles aux clients, y compris leurs pièces jointes.
- Historique des échanges et statuts, pagination serveur : 25 tickets par page, 50 messages par page, plus récents en premier. Recherche ticket/objet/OT et filtre statut.
- Liens depuis les dossiers d’embarquement et menu Réclamations clients.
- Portail CITRAC PROCESS distinct de l’interface interne ; comptes contacts administrés par CITRAC, rattachés à une société. Les contacts d’une société voient tous les tickets de cette société, pas uniquement leurs propres créations.
- Changement/réinitialisation de mot de passe et désactivation d’accès : les sessions précédentes sont révoquées par version d’accès. Expiration après 1 h d’inactivité ou 8 h depuis connexion ; limitation des échecs via le mécanisme existant.

## Déploiement obligatoire

1. Sauvegarder la base, le code, les secrets et `var/documents_export/`. Prévoir une fenêtre de maintenance.
2. Fusionner `src/`, `templates/`, `tests/` et les fichiers `public/` fournis. Ne pas effacer vos ressources publiques, documents, images ni bibliothèques. Conserver `.env.local`, `config/` et les secrets. Les fichiers antérieurs V80 sont conservés.
3. Vérifier l’autoconfiguration des nouveaux contrôleurs/services et la découverte des entités du namespace `App\Entity`. Les migrations sont livrées dans `src/Migrations/`, namespace `DoctrineMigrations`.
4. Ajouter manuellement la règle de sécurité du portail décrite ci-dessous à votre configuration existante. Aucune configuration de sécurité n’était fournie ; elle n’est donc pas remplacée dans cette archive.
5. Recharger le cache pour découvrir les nouvelles routes ; ne pas rouvrir aux utilisateurs avant la migration.
6. En administrateur, ouvrir **`/administration/mise-a-jour-lws-v81`**, confirmer la sauvegarde puis saisir **MIGRER V81**. Vérifier la ligne « V81 — réclamations clients et portail CITRAC PROCESS ».
7. Vérifier la réussite, vider à nouveau le cache, lancer les contrôles et effectuer la recette multi-clients avant ouverture.

La migration **`DoctrineMigrations\Version20261205120000`** crée trois tables dans le schéma public : `reclamation_compte_client`, `reclamation_ticket`, `reclamation_message`, leurs clés étrangères, contraintes et index. Elle ne crée aucun compte ni ticket fictif. Les tables `logistique.client`, `logistique.dossier` et `public.user` doivent exister. Le client d’un ticket est figé à sa création ; ne pas réaffecter un dossier à une autre société sans examiner les réclamations historiques.

L’écran LWS reste cumulatif : toutes les migrations manquantes de sa liste sont appliquées, y compris V81. Les anciennes adresses V80/V79/V76 sont conservées avec leur confirmation respective mais utilisent désormais cette liste cumulative. Aucun SQL sur GET, uniquement après POST administrateur confirmé, protection CSRF, transaction et verrou existants. Aucun retour arrière destructif automatisé.

### Configuration de sécurité du portail

Dans `config/packages/security.yaml`, insérer la règle suivante **avant** la règle générale qui impose la connexion interne. Adapter les éventuelles règles de votre installation sans les supprimer :

```yaml
security:
    access_control:
        # À intégrer au début de la liste existante, pas à remplacer en bloc.
        - { path: '^/portail-tickets(?:/|$)', roles: PUBLIC_ACCESS }
        # Conserver ici toutes les autres règles de votre installation.
```

PUBLIC_ACCESS permet d’atteindre la connexion du portail. Il ne donne pas accès aux tickets : chaque page privée vérifie séparément le compte client, son activation et sa session. Les comptes contacts ne sont pas des utilisateurs internes et ne reçoivent jamais ROLE_USER. Ne pas créer un utilisateur interne pour donner un accès portail à un client. Le firewall couvrant ces routes doit être avec session, pas `stateless: true`. Ne pas ajouter de règle PUBLIC_ACCESS sur les routes logistiques ou administratives.

HTTPS obligatoire en production. Vérifier cookies de session Secure/HttpOnly/SameSite=Lax, `framework.csrf_protection`, stockage privé des sessions et réglages des proxies de confiance. Désactiver le cache CDN/proxy pour le portail et les téléchargements ; les réponses privées portent `private, no-store`. Les nouveaux contrôleurs doivent être découverts par le chargement existant des routes par attributs.

### Contrôles terminal (sur votre installation)

```bash
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:list --env=prod
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261205120000' --up --dry-run --env=prod
# Seulement après contrôle et si les prérequis sont déjà appliqués :
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261205120000' --up --env=prod
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates --env=prod
php bin/console doctrine:schema:validate --env=prod
php bin/console debug:router portail_tickets_liste --env=prod
php bin/console debug:router reclamations_liste --env=prod
php bin/console debug:router admin_mise_a_jour_lws_v81 --env=prod
# Si PHPUnit est installé dans votre environnement de test :
php bin/phpunit tests/Reclamation
```

Ne pas utiliser `doctrine:schema:update --force`. En cas de migration signalée comme déjà appliquée avec tables absentes, conserver le diagnostic et vérifier le suivi, la connexion et le schéma ; ne pas modifier le suivi manuellement.

## Utilisation

- Interne : `/logistique/reclamations`. Administrateur/DG/qualité/logistique/shipping habilités selon les rôles du module ; les autres profils sont refusés côté serveur.
- Comptes contacts : `/administration/comptes-portail-clients`, administrateur uniquement. Choisir la société, nom, e-mail et mot de passe initial (12 à 72 octets). Communiquer les identifiants par canal sécurisé. Aucun e-mail automatique ni lien de réinitialisation public.
- Client : `/portail-tickets/connexion`, puis ses tickets et ses dossiers pour créer une réclamation. Les 1 000 dossiers les plus récents de sa société sont proposés. Côté interne, le dossier courant reste sélectionnable depuis son lien même s’il est plus ancien.
- Réclamations possibles sur les dossiers déjà clôturés. Cela ne rouvre pas l’embarquement.
- Réponse du client à un ticket En attente du client ou Résolu : passage automatique En cours. Ticket clôturé : échanges et téléchargements conservés, nouvelles réponses refusées.
- Clôture depuis Résolu seulement. Réouverture d’un ticket clôturé réservée à administrateur/DG, vers En cours. Les transitions sont contrôlées côté serveur et nécessitent un motif visible au client.
- Affectation/priorité consignées comme événement interne. Une note interne ne change pas le statut du ticket.

## Fichiers et reprise après erreur

Stockage documentaire privé existant `var/documents_export/`, hors `public/`, nom aléatoire, contrôle serveur extension/MIME/taille, téléchargement en pièce jointe et contrôle d’appartenance à la société. Les documents d’embarquement existants ne deviennent pas accessibles au client par ce module ; seuls les fichiers attachés aux messages publics de ses tickets le sont.

Formats : PDF, DOC/DOCX, XLS/XLSX, JPEG/PNG/WEBP. Le serveur rejette les fichiers invalides ; le navigateur impose de refaire une sélection après erreur. Vérifier `upload_max_filesize` (au moins 20M), `post_max_size` (supérieur à 20M, par exemple 25M) et les limites LWS. Aucune analyse antivirus n’est ajoutée : prévoir votre contrôle antivirus en production si nécessaire.

Les créations/réponses/statuts/affectations utilisent une transaction avec verrou de ligne lorsque nécessaire. Un nouveau fichier est supprimé si l’écriture ne réussit pas ; un refus métier entraîne un rollback et le rechargement des objets. Si un échec de flush ferme Doctrine, une réponse 503 est renvoyée plutôt que poursuivre des requêtes avec un gestionnaire fermé. Référence technique et exception dans le journal de production pour les erreurs inattendues. Les refus d’accès ne sont pas transformés en succès.

## Recette indispensable avant production

Préparer deux sociétés A/B, deux comptes et deux sessions/navigateurs séparés.

1. A crée sur un dossier A, joint un PDF et retrouve le bon fichier ; B ne voit ni ce ticket ni ce dossier dans les listes.
2. B tente les adresses directes du ticket A et du fichier A : refus 404 ; B tente de créer avec l’identifiant d’un dossier A : refus, aucun ticket ni fichier enregistré.
3. Une note interne avec fichier apparaît côté CITRAC mais ni son contenu, ni son nom, ni son téléchargement ne sont accessibles côté client, même par adresse directe.
4. POST sans jeton CSRF valide : refus ; identifiant invalide/inconnu : refus. Champs client, priorité et interne imposés par le navigateur client ne permettent pas de changer de société ou de produire une note interne.
5. Désactiver A, réinitialiser son mot de passe puis vérifier que ses anciennes sessions ne peuvent plus consulter/télécharger. Vérifier expiration et blocage après échecs de connexion.
6. Profils internes habilités acceptés, autres profils refusés ; compte client ne peut accéder à l’application interne ni aux comptes administratifs.
7. Tester chaque transition, notamment refus Ouvert → Clôturé, clôture depuis Résolu, réouverture restreinte, réponse client faisant repasser En cours, refus de réponse sur Clôturé.
8. Tester texte trop long/vide, MIME interdit, fichier trop gros, erreur métier, double envoi/concurrence : pas de succès trompeur ni fichier orphelin en échec normal.
9. Créer plus de 25 tickets et 50 échanges : pagination, filtres et exclusion des notes internes dans les décomptes clients.
10. Rejouer la page LWS après succès : versions déjà enregistrées non réappliquées. Tester les dossiers/Instructions V80 et fonctions antérieures.

## Vérifications réalisées et limites

Analyse statique de la syntaxe PHP et des instructions SQL PostgreSQL ; contrôle des liens, migrations cumulatives et conservation des fichiers V80. Treize rendus Twig.js de recette, contrôle d’échappement du texte, exclusion des notes internes dans la vue client et absence de formulaire de réponse sur ticket clôturé. Dix contrôles Chromium ordinateur/mobile, revue visuelle et correction du routage/affichage de pagination. Tests unitaires PHP fournis mais non exécutés.

**PHP/Symfony et PostgreSQL ne sont pas disponibles ici : aucune écriture réelle, migration, authentification serveur ou recette d’isolation HTTP n’a été exécutée.** Les rendus navigateur utilisent des données de recette et non votre application. La configuration de sécurité n’étant pas fournie, son intégration reste à effectuer. Aucun déploiement distant n’a été réalisé. La mise en production doit attendre la recette ci-dessus.

Cette notice prévaut sur les notices antérieures pour V81 et la liste cumulative des migrations.
