# CITRAC — V82 : plan et localisation du parc informatique

## Partie du plan intégrée

Source réelle : **Plan_CITRAC.xlsx**, feuille **Feuil1**, partie dessinée **H7:R19**. Les cellules fusionnées définissent les rectangles des locaux. Leurs contours et leur position relative sont repris ; aucune dimension réelle, porte, orientation géographique, bâtiment ou étage n’est inventé.

Les **10 désignations d’origine** sont conservées :

| Local | Cellules source | Code stable |
|---|---|---|
| Cuisine | H7:H11 | CITRAC-H7 |
| Shipping | I7:J9 | CITRAC-I7 |
| INFORMATIQUE | K7:L9 | CITRAC-K7 |
| BUREAU ACHATS FEVES | O7:Q9 | CITRAC-O7 |
| Toilettes RC | H12:H16 | CITRAC-H12 |
| Assurance Qualite | R14:R19 | CITRAC-R14 |
| Salle serveur | H17:I19 | CITRAC-H17 |
| salle electrique | J17:K19 | CITRAC-J17 |
| Ascensseurr | L17:L19 | CITRAC-L17 |
| RH | Q17:Q19 | CITRAC-Q17 |

Les espaces fusionnés **O11:O15, O17:O19 et P17:P19** n’ont pas de désignation : leurs contours sont conservés mais aucun local fictif n’y est créé. L’orthographe du fichier reste inchangée, notamment « Ascensseurr ». La mention « RC » des toilettes ne permet pas de déduire l’étage de tout le plan.

Le plan est **schématique, partiel et sans échelle métrique**. Le fichier Excel d’origine n’a pas été modifié. Sa provenance, son empreinte SHA-256, les libellés, références et positions extraites sont consignés dans `resources/informatique/plan-citrac-source.json`. Les contours SVG sont un élément graphique de l’interface ; les textes et liens sélectionnables sont rendus par les vues.

## Fonctions ajoutées dans votre application

- Onglet **Plan CITRAC** du parc informatique, à l’adresse **`/maintenance/informatique/plan`**.
- Locaux cliquables : consultation des matériels réellement rattachés au local, compteur par zone, recherche inventaire/désignation/série et pagination serveur de 25 matériels.
- Vue des matériels sans zone de plan : toutes les localisations libres existantes restent conservées.
- Sélection d’un local dans la création/modification d’une fiche informatique, dans l’affectation et dans la restitution.
- Dans chaque fiche non réformée, formulaire **Localisation physique / déplacement** : local du plan ou localisation libre hors plan, avec motif obligatoire et événement dans le journal.
- Déplacement physique possible pour un matériel déjà affecté sans restituer ou modifier son bénéficiaire, son service ni son état. L’emplacement au moment de l’affectation reste dans l’historique de celle-ci ; la position actuelle apparaît dans la fiche et dans le journal des déplacements.
- Lien « Voir sur le plan » depuis la fiche et l’inventaire ; export CSV enrichi du code de zone, avec les filtres conservés.
- Sur mobile : défilement horizontal local du plan et liste complète des locaux permettant d’accéder à chacun sans faire défiler le dessin.

**Aucun matériel fictif n’est créé et aucun matériel existant n’est automatiquement déplacé.** La migration crée seulement le référentiel du plan et des locaux. Les matériels existants sont initialement sans zone de plan, mais gardent leur texte de localisation. Il faut les rattacher volontairement depuis leur fiche.

Les compteurs comprennent tous les états enregistrés, y compris la réforme. Ils ne constituent ni un inventaire réseau automatique ni une détection de présence en temps réel. La position représente le local déclaré, pas les coordonnées d’un équipement à l’intérieur d’un bureau.

## Cohérence et droits

Si un local du plan est sélectionné, la localisation affichée est construite depuis **titre du plan / libellé du local**. Le champ de texte libre est utilisé uniquement sans local sélectionné. Une zone invalide, inconnue, un motif absent ou une localisation libre vide quand elle est obligatoire sont refusés côté serveur.

Les droits actuels du parc sont conservés :
- lecture : administrateur, direction, responsable maintenance/informatique et techniciens habilités selon `AccesParc` ;
- écriture : administrateur, direction, responsable maintenance/informatique ; authentification complète et CSRF obligatoires ;
- matériel réformé : localisation verrouillée ;
- historique du parc conservé, sans modification des stocks industriels, du lien GMAO ni des affectations historiques.

Chaque déplacement utilise une transaction et un verrou de ligne. Il consigne l’ancien/nouveau libellé, les références de zone, le motif, la date et l’auteur. Un refus ou un échec ne produit pas de succès trompeur. Le journal existant conserve son caractère immuable. Les pages du plan ne sont pas accessibles aux comptes du portail clients V81.

## Installation depuis V81

L’archive est **cumulative depuis V81**, avec les évolutions antérieures conservées. Ce n’est pas une installation Symfony autonome.

1. Sauvegarder la base, le code, les secrets et les documents privés ; prévoir une fenêtre de maintenance.
2. Fusionner les dossiers fournis `src/`, `templates/`, `tests/`, `resources/` et les nouveaux fichiers `public/`. Ne pas supprimer vos ressources publiques, images ni fichiers téléversés. Conserver `.env.local` et votre configuration existante.
3. Vérifier la découverte des entités, routes par attributs et services autoconfigurés. Les migrations sont dans `src/Migrations/`, namespace `DoctrineMigrations`.
4. Vider le cache pour découvrir V82 sans rouvrir les écrans avant l’ajout des tables et de la colonne.
5. Ouvrir **`/administration/mise-a-jour-lws-v82`** en administrateur. Vérifier la ligne **V82 — plan CITRAC et localisation du parc informatique**, confirmer la sauvegarde puis saisir **MIGRER V82**.
6. Vérifier le résultat, vider à nouveau le cache et réaliser la recette ci-dessous avant réouverture.

Migration : **`DoctrineMigrations\Version20261205140000`**. Elle ajoute :
- `maintenance.it_plan_localisation` : métadonnées et dimensions schématiques ;
- `maintenance.it_zone_plan` : locaux, références source et rectangles normalisés ;
- `maintenance.it_materiel.zone_plan_id` nullable, clé étrangère restrictive et index ;
- un plan et les 10 locaux exacts du fichier fourni.

Le parc informatique doit être installé au préalable. Pas de suppression de données ni retour arrière destructif automatisé. La structure accepte plusieurs plans avec des zones distinctes, mais **cette livraison contient uniquement la partie fournie**. Aucun éditeur de plan ni import arbitraire Excel n’est ajouté ; les parties suivantes pourront être intégrées en conservant les références existantes.

L’écran LWS utilise toujours sa liste cumulative : les migrations antérieures manquantes et V82 sont appliquées. Les adresses V81/V80/V79/V76 sont conservées avec leur confirmation respective ; elles utilisent désormais aussi cette liste cumulative. Aucun SQL sur GET, accès administrateur et POST confirmé uniquement.

### Contrôles sur votre installation

```bash
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:list --env=prod
# Après vérification des migrations préalables :
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261205140000' --up --dry-run --env=prod
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261205140000' --up --env=prod
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates --env=prod
php bin/console doctrine:schema:validate --env=prod
php bin/console debug:router parc_it_plan --env=prod
php bin/console debug:router parc_it_localiser --env=prod
php bin/console debug:router admin_mise_a_jour_lws_v82 --env=prod
# Si PHPUnit est installé dans l’environnement de test :
php bin/phpunit tests/Informatique/LocalisationParcTest.php
```

Ne pas utiliser `doctrine:schema:update --force`. En cas d’incohérence entre les migrations enregistrées et les tables/colonnes, conserver l’erreur complète et vérifier la connexion, le schéma et le suivi des migrations sans les modifier manuellement.

## Recette avant production

1. Après migration, vérifier un plan et 10 locaux ; aucune fiche matériel ajoutée et anciennes localisations inchangées.
2. Depuis un matériel existant, sélectionner **Salle serveur**, renseigner un motif et enregistrer : localisation du plan, compteur et lien depuis la fiche cohérents.
3. Déplacer ce matériel vers **INFORMATIQUE** : ancien compteur diminué, nouveau augmenté, événement détaillé dans le journal.
4. Sur matériel affecté, vérifier que le bénéficiaire, le service et l’état ne changent pas lors du déplacement ; l’historique d’affectation n’est pas réécrit.
5. Passer hors plan et saisir un local libre : référence de zone retirée, texte conservé et matériel visible dans « Sans zone de plan ».
6. Créer/modifier un matériel avec zone ; affecter/restituer avec zone puis avec texte libre ; vérifier les références et l’historique à chaque étape.
7. Motif vide, zone invalide/inconnue, localisation libre vide, CSRF absent : refus sans modification. Matériel réformé : formulaire absent et POST direct refusé.
8. Profil en lecture : aucune écriture possible, même par POST direct ; compte portail client : plan et inventaire interne refusés.
9. Tester plus de 25 matériels, filtres, pagination et export CSV. Vérifier les compteurs hors recherche et le nombre filtré de la liste séparément.
10. Tester deux déplacements simultanés : verrouillage et journal cohérents ; une erreur d’écriture ne doit pas conserver une localisation partielle.
11. Vérifier le dessin ordinateur/mobile, les 10 libellés et les espaces sans nom ; rejouer les fonctions GMAO, licences et réclamations V81 conservées.
12. Réouvrir LWS après réussite : la migration V82 enregistrée ne doit pas être rejouée.

## Vérifications effectuées et limites

Inspection du classeur : contenu des cellules, fusions, styles/bordures, dimensions, absence d’images, graphiques et formules. Contrôle des 10 libellés et de leurs coordonnées contre la source, des contraintes SQL et de l’absence de mise à jour automatique des matériels. Syntaxe PHP et SQL PostgreSQL analysée ; tests unitaires PHP fournis mais non exécutés. Treize rendus Twig.js, dix contrôles Chromium ordinateur/mobile (liens, champs, sélection, droits de vue, échappement, chargement des contours et débordements), revue visuelle et correction des bordures des cellules fusionnées. Intégrité et empreintes de l’archive vérifiées.

**PHP/Symfony et PostgreSQL n’ont pas été exécutés ici.** Les rendus navigateur utilisent des données de recette, jamais importées dans la migration. Authentification, écritures réelles, concurrence, contraintes Doctrine et migrations doivent être validées sur votre installation. Aucun déploiement distant ni inventaire physique du parc n’a été réalisé.

Cette notice prévaut pour V82 et la liste cumulative LWS ; les instructions V81 restent applicables au portail clients.
