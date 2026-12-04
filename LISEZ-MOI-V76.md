# CITRAC GMAO — V76 appliquée à votre archive actualisée

## Contenu
Cette livraison reprend les fichiers `src/` et `templates/` de votre ZIP actualisé, sans les remplacer par une ancienne version complète. Les modifications et ajouts sont détaillés dans MANIFESTE-V76.json. Aucun fichier d’origine n’a été supprimé.

- Déchargements : 15 colonnes métier dans l’ordre demandé : Code, Date CCC, Site, Nature produit, Coopérative, Immat, Transporteur, Nb sacs déclarés, PN déclaré, Date déchar, Nb sacs acceptés, PNP, Statut, N° TICKET PESEE, Traitant. Les colonnes de sélection/actions restent des commandes supplémentaires.
- Nature du cacao : référentiel en base, codes initiaux ORD / Cacao Ordinaire, RA / Cacao RainForest Alliance, FT / Cacao FairTrade ; ajout, modification du libellé et désactivation par administrateur. Un code existant met à jour sa ligne sans supprimer ses relations historiques.
- Import CSV/Excel : modèle vide à 15 colonnes, contrôle des natures et statuts, comparaison avant validation, sélection de bons validés côté serveur. Les tickets sont traités comme du texte pour conserver les zéros initiaux. Les champs anciens observation/catégorie sont conservés s’ils ne sont pas fournis ; il en va de même des autres colonnes facultatives absentes.
- Statuts : ACCEPTE, ANNULE, REFOULE. Camions refoulés rouges, annulés bleus. Seuls les camions acceptés sont éligibles aux nouvelles associations d’usinage. Les associations historiques restent visibles ; annuler/refouler un camion déjà lié exige de retirer ses liens.
- Lots : historique chronologique descendant avec le style de suivi des demandes d’achat, changements, auteur disponible, liens OT et contexte du lot. Les anciennes modifications non enregistrées ne sont pas inventées.
- Campagnes : administration des campagnes mères et des périodes principale/intermédiaire, campagne en cours, rattachement lots/OT, sélections et filtres. Les nouveaux enregistrements utilisent la campagne en cours en l’absence de choix ; aucun rattachement automatique n’est inventé pour les anciens enregistrements.
- Informatique : entrée de menu, feuille de style et contrôle des tables qualifiées corrigé.
- Mise à jour LWS V76 : écran administrateur, confirmation explicite, protection CSRF, verrou de lancement et migrations connues uniquement, suivi Doctrine vérifié après exécution.

## Installation sur LWS — ne pas supprimer votre application
1. Sauvegarder la base PostgreSQL ET les fichiers. Effectuer d’abord un essai sur une copie. Suspendre les écritures pendant la mise à jour.
2. Extraire cette archive puis FUSIONNER `src/` et `templates/` avec ceux de votre application. Ne pas supprimer les autres fichiers du projet.
3. Fusionner les fichiers livrés sous `public/` : ce dossier ne contient que les assets nécessaires à cette évolution. Ne pas remplacer votre dossier public complet : conserver images, bibliothèques, fichiers téléversés et votre index.php.
4. Conserver votre configuration, composer.json/composer.lock, vendor, .env.local et les identifiants de base. Votre ZIP ne contenait ni configuration ni public complet : ce n’est PAS une installation autonome. Les routes par attribut et les services App doivent être chargés par la configuration existante.
5. Vérifier que `config/packages/doctrine_migrations.yaml` contient le chemin de migrations de votre projet :

```yaml
doctrine_migrations:
    migrations_paths:
        'DoctrineMigrations': '%kernel.project_dir%/src/Migrations'
```

Fusionner ce réglage si nécessaire, sans remplacer les autres options existantes ni créer un deuxième bloc doctrine_migrations.
6. Vider le cache de production via votre méthode habituelle. Sans SSH, mettre l’application hors accès pendant le nettoyage du contenu de `var/cache/prod`, puis recharger. Ne pas supprimer var/log ou les fichiers utilisateur.
7. Se connecter en administrateur puis ouvrir `/administration/mise-a-jour-lws-v76`, ou le lien « Mise à jour V76 » du menu. Confirmer la sauvegarde et saisir exactement `MIGRER V76`.
8. Attendre le résultat, sans recliquer. Les six versions ciblées sont :
   - Version20261202140000 : informatique ;
   - Version20261202170000 : journal des lots/réunions ;
   - Version20261203120000 : sites/refoulés ;
   - Version20261203180000 : campagnes ;
   - Version20261203220000 : correction du journal OT ;
   - Version20261203230000 : natures, sacs acceptés, tickets et statuts CCC.
   Les versions déjà suivies ne sont pas rejouées. Conserver les migrations existantes : ne pas effacer ni insérer manuellement le suivi Doctrine.

### Préconditions et erreurs
Cet écran n’installe pas toutes les anciennes tables métier. Le module maintenance et les tables équipements/services/utilisateurs, réunion, déchargements, production.lot et logistique.dossier doivent déjà exister. Une table préalable manquante ou un type incompatible peut empêcher toute la mise à jour. Les modifications métier sont demandées dans une transaction globale ; l’initialisation du suivi Doctrine peut toutefois précéder cette transaction.

Le verrou empêche deux lancements de cette mise à jour, pas les écritures des autres écrans. Un dépassement de délai HTTP nécessite de consulter le suivi et les journaux avant de relancer. En cas d’erreur, conserver le message exact, le SQLSTATE et la référence du journal ; ne pas forcer le schéma ni le suivi. `doctrine:schema:update --force` n’est pas une procédure de mise à jour sûre ici.

Des migrations historiques sont livrées dans leur variante répétable pour une base dont les tables existent mais dont le suivi serait absent. Cela ne vérifie pas exhaustivement toutes les définitions préexistantes. Tester sur une copie reste obligatoire. Si des versions sont déjà suivies mais que leurs objets ont été supprimés/modifiés manuellement, l’écran ne les répare pas automatiquement.

## Recette après installation
- Créer une campagne mère avec deux périodes cohérentes et la définir en cours ; créer un lot/OT, vérifier sa campagne, puis les filtres d’ancienne campagne.
- Ouvrir Natures du cacao : vérifier ORD/RA/FT. Importer deux lignes de test sur la copie, vérifier les 15 champs et un ticket commençant par zéro.
- Réimporter un fichier identique : pas de fausse différence de date pour une date CCC sans heure. Vérifier qu’observation/catégorie existantes ne sont pas effacées par le modèle 15 colonnes.
- Vérifier rouge/bleu des statuts, exclusion de l’usinage et conservation des liens historiques.
- Modifier un lot et associer/retirer un OT : vérifier le journal descendant et les valeurs nulles/zéro.
- Ouvrir le parc informatique ; vérifier les droits selon chaque rôle.

Avec accès console, compléter par :
```bash
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:list --env=prod
php bin/console lint:twig templates --env=prod
php bin/console lint:container --env=prod
php bin/console debug:router --env=prod
php bin/console doctrine:schema:validate --env=prod
```

## Contrôles réalisés ici / limites
Syntaxe statique analysée sur 489 fichiers PHP ; 199 instructions SQL des six migrations analysées, y compris les blocs PL/pgSQL ; scripts JavaScript contrôlés syntaxiquement. Rendus Twig.js de recette et contrôles de navigateur sur les interfaces concernées ; vérification visuelle des principaux écrans. Modèle Excel rouvert et contrôlé : 15 colonnes, aucune donnée fictive, validations et formats texte/date/nombres.

PHP, Symfony/Doctrine et PostgreSQL n’ont pas été exécutés dans cet environnement. Les aperçus utilisent un contexte de recette et ne constituent pas une validation de votre application LWS réelle. L’exécution des migrations, les droits effectifs et le fonctionnement métier de bout en bout restent à valider sur votre copie avant production.
