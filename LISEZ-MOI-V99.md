# CITRAC PROCESS — V99 cumulative

Base : dernière archive CitracGmao.zip transmise, incluant V98. Mise à jour par fusion avec l’installation existante, sans suppression de fichiers.

## Évolutions
- Récapitulatif CV dans les tableaux de bord : hauteur maximale de 400 px, défilement vertical ; impression sans limitation de hauteur.
- Graphique CV : barres du CV parent et de ses exécutions jointives, avec séparation entre les parents ; couleurs et valeurs conservées.
- Plan informatique : plein écran natif, repli sans API Fullscreen, sortie par Échap et consultation des locaux dans le plein écran.
- Enregistrement matériel : erreurs explicites, valeurs de formulaire conservées et réponse 422, y compris après une erreur de contrainte fermant l’EntityManager. Pas de détail SQL confidentiel affiché ; référence technique dans le journal serveur. Les photos doivent être sélectionnées de nouveau après un échec.
- Inventaire automatique à la création : ORD (ordinateurs, portables, serveurs), RES (réseau), PRP (périphériques), CMP (composants/autres), TEL (téléphones/tablettes). Locaux : LCL. La proposition affichée n’est pas une réservation ; attribution définitive en transaction avec verrou PostgreSQL. Les codes existants ne sont pas renumérotés. Le mode manuel reste disponible.
- Maintenance : thème ardoise/eucalyptus, champs et boutons compacts SM. Le parc informatique conserve son interface propre.
- « Solde CV EXECUTION » conservé sur la page, le fragment des tableaux de bord et les générateurs PDF/XLSX de V98, sans changement des règles de calcul.
- Journal transversal : créations, modifications, suppressions des tables métier existantes des schémas public et maintenance, y compris SQL direct. Journal accessible aux rôles ADMIN/DG, filtrable, 50 événements par page, heures UTC, valeurs sensibles masquées. Les alertes métier V95 sont conservées.

## Installation — migration V99 obligatoire
1. Sauvegarder fichiers et base PostgreSQL ; essayer d’abord sur une copie de préproduction. Planifier une courte interruption des écritures pendant la fusion et la migration.
2. Fusionner le contenu du dossier CitracGmao_V99 avec la racine du projet existant. Conserver config/, vendor/, bin/, les uploads, les fichiers .env* et les paramètres de l’installation. L’archive source ne contient pas une installation Symfony autonome complète.
3. Vérifier les migrations avec `php bin/console doctrine:migrations:status`, puis appliquer les migrations en attente avec `php bin/console doctrine:migrations:migrate --no-interaction`.
4. La migration `DoctrineMigrations\Version20261210180000` nécessite PostgreSQL et le journal `public.citrac_activite` créé par V95. Elle crée les déclencheurs transactionnels V99. Le compte de migration doit disposer des droits sur les tables, fonctions et déclencheurs concernés.
5. Vider/réchauffer le cache : `php bin/console cache:clear --env=prod` et `php bin/console cache:warmup --env=prod`. Recharger le navigateur sans cache.
6. Sur l’installation complète : lancer `php bin/console lint:twig templates`, `php bin/console lint:container`, puis vérifier les routes `parc_it_numerotation` et `citrac_journal_audit` avec `php bin/console debug:router`.
7. Tester un matériel valide, un doublon de série, un local automatique, une modification et une suppression contrôlées ; vérifier le journal ADMIN/DG, les notifications, les tâches cron et les exports réels.

IMPORTANT : ne pas déployer le nouveau listener sans la migration audit. Le listener V99 n’écrit plus le journal ORM, pour éviter le double enregistrement : ce sont les déclencheurs qui l’écrivent. Si la migration échoue, garder/restaurer les fichiers de la version précédente. Un retour arrière exige aussi le retour au listener précédent ; la migration down seule ne suffit pas.

## Périmètre et limites de l’audit
- Écritures validées seulement : une transaction annulée n’ajoute pas de trace métier. Ce journal n’enregistre pas les tentatives échouées, les lectures, connexions, TRUNCATE ou changements de structure.
- Tables techniques, files de notifications et journaux existants exclus pour éviter récursions et doublons. Les réglages notification_regle restent couverts. Aucun historique antérieur n’est inventé.
- Installation sur les tables présentes au moment de la migration. Toute nouvelle table métier créée ensuite doit recevoir le déclencheur dans une nouvelle migration.
- Auteur web : identifiant interne utilisateur ; écritures sans contexte web : « Automatisation / SQL ». Les données RH et les valeurs confidentielles sont masquées.
- Ce n’est pas un journal inviolable contre un administrateur PostgreSQL ; les politiques de conservation, sauvegarde et droits d’accès restent à administrer. Mesurer le volume et le coût sur votre base avant production.

## Préservation et vérifications
Les paramètres SMTP/LWS et les destinations/fréquences des tâches cron n’ont pas été modifiés. Les fichiers .env* sont volontairement exclus de la livraison. Voir CONTROLES-V99.md et MANIFESTE-V99.json pour les contrôles et limites. Les tests locaux ne remplacent pas une validation Symfony/PostgreSQL/SMTP sur votre installation.
