# CITRAC — Stocks palettes vides et sacherie V62

## 1. Archive intégrée et travaux conservés

Cette archive reprend la V61. Tous les fichiers déjà présents sont conservés à l’identique, sauf `templates/base.html.twig`, qui reçoit uniquement un lien de menu « Palettes et sacherie ». Les correctifs d’embarquement V61, les lots partageables, les reliquats, formules/CV, documents, photos, thème cacao, sécurité et les autres modules restent présents. Les LISEZ-MOI V60/V61 restent inchangés.

Le ZIP source ne contient pas l’application Symfony complète : il ne remplace pas votre installation. Il faut **fusionner son contenu avec votre projet existant**, en conservant `composer.json`, `composer.lock`, `config/`, `vendor/`, `.env.local`, la base de données et les fichiers de `public/` déjà installés. Ne supprimez pas les répertoires avant de copier les fichiers.

## 2. Gestion ajoutée

Accès : menu **Palettes et sacherie**, page `/stock/emballages`.

- Sacherie : sacs brousses, navettes, exports et HS.
- Palettes vides : abîmées, usagées et neuves.
- Propriétaire distinct pour chaque ligne. Les propriétaires supplémentaires peuvent être ajoutés par un administrateur.
- Comptage en **nombre entier d’unités**, jamais en kg ou litres.
- Premier inventaire et inventaire correctif, entrées avec motif/provenance/référence, demandes de sortie, changement d’état entre catégories.
- Stock physique, quantités réservées et stock disponible séparés : **disponible = physique − sorties en attente DG**.
- Contrôle des quantités, interdiction du solde négatif et de la consommation d’unités déjà réservées. Les mouvements utilisent des transactions et des verrous de lignes PostgreSQL.
- Une double soumission du même formulaire de mouvement ne crée pas un deuxième mouvement : identifiant de requête unique.
- Les inventaires ne peuvent pas précéder les dernières opérations de la ligne. Les mouvements ne peuvent pas précéder son dernier inventaire. Les dates futures sont refusées.
- Un changement d’état conserve le total de la famille : même propriétaire, même famille, catégories différentes. La destination doit être inventoriée, même à zéro après comptage. Aucun transfert de propriété implicite.
- Historique filtrable par ligne, paginé à 50 opérations ; les changements d’état apparaissent aussi lorsque l’on filtre la destination.
- Pas de suppression/modification libre des mouvements : les écarts se corrigent par inventaire ou mouvement compensatoire documenté. Une demande déjà signée ne se signe pas une seconde fois.
- Affichage responsive ; les tableaux larges défilent à l’intérieur de leur panneau.

### Circuit des sorties

La demande crée un **bon de sortie** et réserve les unités. La DG ou un administrateur valide/refuse depuis cette page, avec un motif de décision obligatoire. La validation déduit la quantité physique et libère la réservation ; l’annulation libère la réservation sans déduire le stock physique.

Chaque bon dispose d’une page HTML imprimable, accessible dans les demandes et dans l’historique (`/stock/emballages/bon/{id}`). L’impression utilise la commande Imprimer du navigateur ; aucune bibliothèque PDF supplémentaire n’est nécessaire. Le bon porte l’identifiant UUID, le demandeur, la date, la quantité, la référence et la décision DG. La décision enregistrée n’est pas une signature électronique qualifiée.

**Important :** ces bons sont propres à ce module. Ils ne sont pas injectés dans les listes historiques de bons PDR/cacao. La validation DG se fait dans « Palettes et sacherie ». Le module ne déduit pas automatiquement des sacs ou palettes lors d’un embarquement et ne modifie pas les stocks cacao/PDR ni le calcul des emballages des lots. Cette séparation évite les déductions en double ; les entrées et sorties d’emballages vides sont saisies explicitement ici. Il s’agit d’un module web ; aucune application mobile/API n’a été modifiée.

## 3. Droits d’accès appliqués côté serveur

- Consultation et opérations courantes : comptes authentifiés avec `ROLE_SAISIE_STOCK`, `ROLE_DL`, `ROLE_DG` ou `ROLE_ADMIN`.
- Reprise du fichier, ajout d’une ligne, premier inventaire et inventaire correctif : **ROLE_ADMIN uniquement**.
- Décision sur une sortie : **ROLE_DG ou ROLE_ADMIN**.
- Protection CSRF sur toutes les actions POST. Les liens masqués ne remplacent pas ces contrôles serveur.
- Un rôle `ROLE_PDR` seul ne donne pas accès à ce nouveau module.

## 4. Reprise fidèle du fichier fourni

Le fichier original, inchangé, est conservé sous `docs/Stocks_Palette_et_Sacherie.xlsx`. Sa transcription exploitable est `docs/stocks-emballages-source.json` avec référence de chaque cellule.

| Famille | Propriétaire | Catégorie | Nombre source |
|---|---|---|---:|
| Sacherie | CITRAC | Sacs brousses | 15 000 |
| Sacherie | CITRAC | Sacs navettes | 300 000 |
| Sacherie | CITRAC | Sacs exports | 0 |
| Sacherie | CITRAC | Sacs HS | 150 000 |
| Sacherie | IVCAO | Sacs exports | 4 980 |
| Palettes | CITRAC | Usagées | 28 |
| Palettes | CITRAC | Neuves | 249 |
| Palettes | SHAZA | Usagées | 12 |
| Palettes | AUTRES | Usagées | 19 |

- Totaux chiffrés source : **469 980 sacs** et **308 palettes**, dont 59 usagées et 249 neuves.
- La source mentionne « nbres estimés » pour la sacherie CITRAC ; cette mention est conservée sur les lignes concernées et dans les mouvements de reprise.
- Le total source des palettes abîmées vaut 0, mais ses cellules par propriétaire sont vides. Elles ne sont pas transformées automatiquement en inventaires à zéro.
- Sur 17 couples propriétaire/catégorie : **9 valeurs chiffrées et 8 cellules vides**. Les cellules vides restent NULL, affichées « Non renseigné » ; elles ne participent pas à un total de stock confirmé. Les cartes précisent que les totaux sont partiels lorsque des catégories ne sont pas inventoriées.
- **Aucune date d’inventaire n’est fournie.** La date réelle doit être renseignée et confirmée par l’administrateur. Aucune date n’est inventée, aucune quantité n’est reprise silencieusement lors de l’ouverture de la page.
- La reprise initialise seulement les lignes encore non inventoriées. Relancer conserve les quantités déjà saisies, y compris si elles ont changé depuis le premier import. Les références de cellule servent de clés d’idempotence.

## 5. Installation sur votre serveur PostgreSQL

1. Sauvegardez la base et le projet. Fusionnez les fichiers de ce ZIP avec votre projet existant.
2. Videz le cache pour que Symfony découvre la nouvelle commande :

```bash
php bin/console cache:clear
php bin/console app:stocks-emballages:installer
```

Cette première exécution est un **diagnostic uniquement** : elle affiche les requêtes, sans créer les tables ni reprendre les quantités.

3. Appliquez l’installation ciblée :

```bash
php bin/console app:stocks-emballages:installer --appliquer
php bin/console cache:clear
```

Elle crée seulement `stock_emballage` et `stock_emballage_mouvement`, leurs contraintes/index et les 17 lignes de référence non inventoriées. **Aucune table historique n’est modifiée ou supprimée.** Cette commande est réexécutable.

4. Connectez-vous comme administrateur, ouvrez « Palettes et sacherie », dépliez « Reprendre le fichier initial fourni », renseignez la date réelle du comptage source et confirmez la reprise. Les neuf valeurs sont alors chargées ; les huit cellules vides restent à compter.

Alternative CLI si vous connaissez la date réelle :

```bash
php bin/console app:stocks-emballages:installer --appliquer --date-inventaire=AAAA-MM-JJ
```

Remplacez `AAAA-MM-JJ` par une date réelle valide, non future. Laisser cette option absente évite toute reprise de quantité.

5. Pour chaque cellule vide, utilisez « Premier inventaire » après comptage. Pour corriger une quantité estimée déjà importée, utilisez « Inventaire correctif » avec un motif explicite.

**Ne pas utiliser `doctrine:schema:update --force` pour cette évolution.** Les deux tables sont gérées volontairement par le service DBAL et l’installation SQL ciblée, pas par des entités ORM. Lors d’une future génération globale de migration Doctrine, excluez ces tables du périmètre de comparaison ou vérifiez manuellement le diff : ne laissez pas Doctrine les supprimer parce qu’elles ne figurent pas dans le mapping ORM. Ne modifiez pas la configuration générale à l’aveugle.

## 6. Contrôles effectués et limites

Effectué dans l’environnement de préparation :

- Lecture réelle du XLSX : 17 lignes, 10 colonnes, sans formules ; vérification des cellules, des propriétaires, des valeurs, des observations et des totaux.
- Vérification de la syntaxe PHP par analyseur syntaxique, sans exécuter PHP.
- Rendu des nouveaux templates avec Twig.js sur des données de recette ; contrôles du contenu et des éléments visibles selon les droits. **Ce n’est pas une compilation Twig PHP.**
- Affichage réel de ces rendus dans Chromium, aux largeurs ordinateur et mobile, avec tableaux à défilement local, formulaires, état « module non installé », boutons selon les rôles et bon HTML. Vérification visuelle sur quatre captures.
- Vérification de l’archive : les fichiers V61 sont conservés ; seul le menu de `base.html.twig` est complété.

**Non exécuté ici :** PHP/Symfony, compilation Twig PHP, commandes d’installation, transactions PostgreSQL, permissions réelles de votre configuration, signature DG en base, génération PDF et impression sur imprimante. Les captures utilisent une base de page de recette, pas votre application Symfony démarrée. Il faut valider ces points localement ; aucune validation métier en base n’est revendiquée.

Contrôles à lancer sur votre installation :

```bash
php bin/console lint:container
php bin/console lint:twig templates/stocks_emballages templates/base.html.twig
php bin/console debug:router | grep app_stocks_emballages
php tests/Stock/controle_emballages.php
```

Le dernier script contrôle les entiers/dates et les données source sans base. Il est livré mais n’a pas été exécuté ici, PHP étant absent.

### Recette transactionnelle recommandée sur une copie de base

1. Lancer deux fois l’installation ; constater deux tables et toujours 17 lignes, sans doublon.
2. Reprendre le fichier avec sa date réelle : neuf lignes initialisées, total sacs 469 980 et palettes 308. Rejouer : zéro ligne ajoutée, soldes inchangés.
3. Vérifier les huit catégories non renseignées et le zéro explicite des sacs exports CITRAC. Initialiser une catégorie vide à zéro après comptage.
4. Enregistrer une entrée de 20 palettes neuves CITRAC : 249 → 269. Rejouer le même POST : rester à 269.
5. Demander une sortie de 10 palettes neuves : physique 269, réservé 10, disponible 259. Deux demandes simultanées supérieures au disponible ne doivent pas pouvoir toutes être acceptées.
6. Valider cette sortie comme DG : physique 259, réserve 0. Une seconde décision sur ce bon est refusée. Tester aussi un refus : physique inchangé, réserve libérée.
7. Changement d’état de 5 palettes neuves CITRAC vers usagées CITRAC : neuves −5, usagées +5, total conservé. Tester les refus inter-propriétaires, inter-familles, destination identique ou non inventoriée.
8. Tester un inventaire inférieur aux réservations, une date invalide/future, une date antérieure au dernier inventaire, les quantités négatives/décimales et une sortie dépassant le disponible.
9. Tester les droits par accès direct aux routes, sans se limiter au menu ; tester aussi le CSRF.
10. Contrôler l’historique, son filtre source/destination, la pagination et le bon imprimable sur ordinateur et téléphone. Vérifier que vos pages embarquement V61, photos, CV et documents restent accessibles.

En cas d’erreur serveur, consulter le message exact et `var/log/`. Les erreurs techniques de base ne sont pas masquées par un faux message « succès ».
