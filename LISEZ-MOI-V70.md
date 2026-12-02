# CITRAC GMAO — V70

## Base et livraison
Cette mise à jour part du dernier fichier CitracGmao.zip fourni. Les autres modules et les fichiers public/ existants ont été conservés. L’archive est une mise à jour à fusionner avec votre installation, pas une installation Symfony complète : votre ZIP ne contenait ni config/, ni composer.json, ni bin/console, ni vendor/. Conserver impérativement ces éléments ainsi que .env.local, les données et les fichiers utilisateurs. Ne pas supprimer votre dossier public/ avant de copier la mise à jour.

## 1. Références : modification et suppression
Accès administrateur : /references/edition. Le catalogue existant couvre 48 types de références. Chaque ligne propose Modifier et Supprimer, avec une case de confirmation et un jeton CSRF. Toute dépendance physique PostgreSQL, y compris CASCADE ou SET NULL, ainsi que les associations Doctrine identifiées, bloque la suppression. Aucune cascade ORM n’est déclenchée. Les opérations sont journalisées dans les logs applicatifs. Les anciennes actions de suppression des API de références/maintenance (24 contrôleurs) sont neutralisées et renvoient vers cette interface protégée ; leurs autres actions sont conservées. Une suppression peut aussi être refusée si une table ou un mapping n’est pas à jour : consulter le journal, ne pas contourner le contrôle. Les quantités de stock ne s’éditent pas dans le catalogue générique.

## 2. Réunions : code et WhatsApp
À la création par l’administrateur, génération aléatoire d’un code unique de quatre caractères parmi A–Z et 0–9, exemple AB7K. La contrainte UNIQUE en base protège également contre les créations simultanées. La migration attribue un code aux réunions déjà présentes sans remplacer leur jeton ni leurs participants.

Le code s’affiche dans la fiche administrateur. Le participant ouvre le lien ou scanne le QR, puis saisit ce code avant d’accéder à la réunion. La protection serveur couvre le formulaire, la signature, le reçu, le compte rendu et la page QR. L’accueil public d’une réunion active est également protégé. Le code n’est pas placé dans le lien public ni dans le QR. L’autorisation est attachée à la réunion et expire après huit heures ; ces pages ne sont pas mises en cache.

Limitation partagée en PostgreSQL : dix essais par adresse IP et réunion sur une fenêtre de quinze minutes, cent essais par IP toutes réunions confondues. Cela reste un code partagé, pas une authentification individuelle forte. Un réseau d’entreprise partageant une IP partage aussi ces limites. Configurer vos proxies de confiance Symfony pour que l’IP du client soit fiable ; conserver HTTPS et des cookies de session sécurisés. Vérifier que votre pare-feu Symfony autorise les routes /presence/reunion/* et que la session est activée, comme pour le formulaire de présence existant.

Depuis la fiche administrateur, saisir le numéro WhatsApp international avec indicatif pays, puis cliquer sur Partager sur WhatsApp. WhatsApp s’ouvre avec le lien et le code préremplis : l’administrateur confirme l’envoi. Aucun envoi automatique, abonnement WhatsApp Business ou clé externe n’est requis. Le destinataire a besoin d’un accès réseau à votre application ; un lien localhost/intranet n’est pas accessible depuis l’extérieur. Le lien absolu utilise le domaine de la requête : vérifier le domaine et la configuration proxy en production.

## 3. Lots : OT et historique dépliable
La colonne N° OT existante est conservée. Le (+) Historique, à côté du numéro de lot, déplie un panneau natif sans nouveau JavaScript : création, qualité actuelle, origine, parent/enfants de scission, composition et OT actuellement liés avec leurs dates.

Un journal PostgreSQL conserve ensuite les créations, modifications, suppressions et rattachements/retraits d’OT. Les changements de qualité, poids, sacs, numéro et références sont affichés avec leurs valeurs avant/après. Les références modifiées sont parfois affichées par identifiant technique. Le journal porte l’auteur présent sur le lot ; une opération directe en SQL peut conserver cet auteur et n’est donc pas une identification fiable de l’auteur SQL. Les opérations OT portent la date, le dossier et son numéro, sans inventer d’auteur.

La migration enregistre une situation initiale pour les lots existants. Elle ne peut pas reconstituer leurs anciennes modifications non journalisées. Les nouvelles scissions créent un lien explicite parent/enfant ; les anciennes scissions restent signalées comme telles sans inventer un parent. Le journal de lot n’efface pas les anciennes traces lorsqu’un lot est supprimé. Le panneau affiche le lot courant et ses liens ; ce n’est pas un écran global des lots supprimés.

## Installation sur votre instance
1. Sauvegarder la base PostgreSQL et les fichiers de votre installation. Tester d’abord sur une copie.
2. Mettre en maintenance, puis fusionner les fichiers livrés dans le projet sans effacer les fichiers absents de l’archive.
3. Vérifier que src/Migrations/ est déclaré dans config/packages/doctrine_migrations.yaml pour l’espace de noms DoctrineMigrations (conserver la configuration existante).
4. Depuis la racine de votre installation, exécuter :

```bash
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:list --env=prod
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261202170000' --up --dry-run --env=prod
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261202170000' --up --env=prod
php bin/console cache:clear --env=prod
php bin/console lint:twig templates/reunion templates/references templates/logistique/lots --env=prod
php bin/console lint:container --env=prod
php bin/console debug:router --env=prod
php bin/console doctrine:schema:validate --env=prod
```

Les migrations préexistantes doivent déjà être appliquées. Ne pas utiliser doctrine:schema:update --force. Le dry-run affiche le SQL sans l’exécuter et ne prouve pas que les contrôles SQL réussissent. La V70 est transactionnelle et exige les tables reunion, production.lot, logistique.dossier et une table de jointure Lot/OT avec ses clés étrangères réelles ; elle refuse de continuer si la jointure n’est pas détectée. Votre compte de migration doit pouvoir créer tables, fonctions et triggers. La migration est volontairement irréversible pour éviter la perte du journal et des codes : retour arrière uniquement par restauration de sauvegarde cohérente.

Autoconfiguration attendue : les nouveaux contrôleurs, le subscriber et l’extension Twig doivent être chargés par votre configuration services habituelle. Vérifier debug:event-dispatcher kernel.request : AccesReunionSubscriber doit être enregistré. Les migrations doivent être appliquées avant de rendre les nouvelles pages accessibles, sinon les nouvelles colonnes/tables manqueront.

Entretien facultatif des essais : votre administrateur peut purger périodiquement les anciennes lignes, sans toucher aux essais récents :
```sql
DELETE FROM reunion_acces_tentative WHERE fenetre < CURRENT_TIMESTAMP - INTERVAL '1 day';
```

## Recette obligatoire avant production
- Administrateur : créer deux réunions ; vérifier codes différents au format attendu et présence d’un code sur les anciennes réunions.
- Navigation privée : ouvrir lien, QR, /signer, /recu/... et /compte-rendu sans code ; aucun contenu de réunion ni aucune écriture ne doit être accessible. Saisir un mauvais code, puis le bon. Le code d’une autre réunion doit être refusé.
- Vérifier la limite après dix erreurs ; elle persiste même après suppression des cookies. Tester les utilisateurs derrière votre proxy/réseau réel.
- Envoyer une invitation WhatsApp à un numéro international réel ; vérifier le lien et confirmer l’envoi dans WhatsApp.
- Références : modifier une ligne, supprimer une ligne inutilisée avec confirmation, tenter de supprimer une ligne utilisée (refus sans modification). Un profil non administrateur doit être refusé côté serveur.
- Lots : déplier (+), changer la qualité, effectuer une scission, rattacher puis retirer un OT ; vérifier chaque trace et les liens parent/enfant. Vérifier poids et règles métier inchangés.

## Vérifications effectuées ici et limites
Les 475 fichiers PHP ont été analysés statiquement sans erreur de syntaxe détectée. Les nouvelles vues et les deux vues modifiées de réunion/lots ont été compilées avec Twig.js ; les formulaires code/références et le panneau historique ont été rendus avec des données de test. Les aperçus mobiles du formulaire de code et du panneau ont été vérifiés dans un navigateur, sans débordement horizontal.

PHP, Symfony et PostgreSQL ne sont pas disponibles dans l’environnement de préparation : aucune migration exécutée, aucun test d’authentification réel, aucune connexion à votre base et aucun message WhatsApp envoyé. Les vérifications statiques et Twig.js ne remplacent pas les contrôles Symfony/Twig PHP et la recette ci-dessus. La mise à jour est préparée pour votre installation, mais n’est pas encore validée en production.
