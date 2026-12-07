# CITRAC GMAO — V84
## Portail Client, photos du parc et lisibilité

### Base de cette livraison

Cette mise à jour est construite **à partir de votre archive CitracGmao.zip actualisée**, et non à partir d’un ancien projet remplacé intégralement. Les 827 fichiers de votre archive sont conservés ; les modifications et ajouts sont répertoriés dans `MANIFESTE-V84.json`. Les anciennes migrations ne sont pas modifiées.

Votre projet fourni contient déjà les fonctions V83 : bénéficiaires employés RH, nouveau plan, gestion des plans/locaux. La V84 les préserve et complète la demande avec les photos et l’interface du portail. Le fichier Plan_CITRAC.xlsx disponible correspond au référentiel V83 : **Feuil1 B6:AK53, 46 locaux et 6 titres**. Aucun nouveau classeur différent n’a été nécessaire pour cette mise à jour.

Ce ZIP est **cumulatif et destiné à être fusionné avec votre installation Symfony existante**. Il ne contient pas vos dépendances Composer ni vos secrets et ne constitue pas une installation Symfony autonome.

## 1. Parc informatique : employés, plan et gestion des plans

- Bénéficiaires des nouvelles affectations : employés RH actifs, non sortis, nom/prénoms/matricule ; aucun compte User nécessaire pour bénéficier d’un matériel. La connexion et l’auteur des opérations restent des utilisateurs de l’application.
- Les affectations historiques basées sur User sont conservées et restituables. Aucun rapprochement automatique User/employé n’est inventé.
- Nouveau plan complet : 46 locaux, six titres de secteurs/étages repris du classeur, noms d’origine et locaux homonymes conservés. Le plan est schématique sans échelle métrique. Les petits rectangles numérotés se retrouvent dans la liste des locaux.
- Ancien plan partiel V82 archivé, références historiques et localisations libres conservées. **Aucun matériel n’est recréé ni déplacé automatiquement.**
- Page **Gestion des plans** : `/maintenance/informatique/plans` ; création/modification/archivage/réactivation des plans, création/modification des locaux, coordonnées en pourcentage, fonds privés facultatifs PNG/JPEG/WEBP.
- Suppression confirmée d’un plan ou local inutilisé ; suppression refusée tant que des matériels lui sont rattachés, y compris réformés. Journal indépendant conservé et protégé contre suppression/modification en base.
- Les coordonnées se modifient dans les formulaires, pas par glisser-déposer. Pas d’import Excel arbitraire depuis l’interface ; votre classeur est intégré par la migration V83 conservée.

Les migrations existantes V82/V83 sont reprises **sans les rejouer si elles sont déjà enregistrées par Doctrine**. Les JSON de provenance et des tests de localisation sont ajoutés à votre projet pour documenter et contrôler ces fonctions.

## 2. Parc informatique : photo du matériel

### Enregistrement

La création/modification d’une fiche contient désormais **Photo du matériel**, avec téléversement facultatif. La fiche et la référence de photo sont enregistrées ensemble dans une transaction. Sans photo, l’enregistrement reste possible et une illustration « Photo non renseignée » est affichée.

La photo apparaît :
- sur la fiche du matériel, avec ouverture de l’image complète ;
- en miniature dans l’inventaire ;
- dans le formulaire de modification lorsqu’une photo existe.

### Mise à jour indépendante

La fiche propose **Ajouter/Remplacer/Retirer la photo** aux personnes autorisées à gérer le parc. Cette opération est possible pour un matériel affecté sans restitution : elle ne modifie **ni bénéficiaire, ni état, ni service, ni emplacement**. Elle est journalisée sous l’action PHOTO.

Le formulaire général continue de respecter les restrictions existantes sur les fiches affectées. Un matériel réformé conserve sa photo, mais toute modification est refusée côté serveur et en base par le verrou existant.

### Sécurité et stockage

- PNG, JPEG ou WEBP uniquement ; **5 Mo maximum**, 30 millions de pixels maximum.
- Extension et type MIME contrôlés, dimensions vérifiées, transfert valide requis. SVG, exécutables et faux fichiers image refusés.
- Une seule photo par matériel ; ajout/remplacement/retrait, pas de galerie.
- Fichiers privés à nom aléatoire dans le stockage documentaire existant **`var/documents_export/`** ; aucun chemin public de téléversement.
- Lecture de photo via un contrôleur suivant les droits de lecture du parc. Les comptes du Portail Client ne reçoivent pas accès à ces photos.
- POST : authentification complète, droit de gestion du parc et CSRF.
- En cas de refus ou échec SQL, la transaction est annulée et la nouvelle photo est nettoyée. La précédente est retirée seulement après validation de la transaction. Comme pour tout stockage de fichiers, un arrêt brutal du serveur peut nécessiter un contrôle d’orphelins ; sauvegarder les fichiers privés avec la base.
- Après une erreur de formulaire, choisir à nouveau le fichier ; le navigateur ne permet pas de préremplir un champ de téléversement.
- L’image apparaît **après enregistrement**, pas en aperçu instantané avant envoi.

Éviter les personnes, mots de passe, écrans ou documents confidentiels sur les photos. Le champ photo appartient à la **fiche du parc informatique**, sans remplacer une éventuelle image d’un équipement GMAO dans un autre module.

## 3. Portail Client : image, logo et couleurs

La connexion du portail client affiche désormais :
- le **vrai logo CITRAC** présent dans votre projet (`public/images/CITRAC.png`), dans l’en-tête et le formulaire ;
- une **image combinée du site CITRAC et d’une illustration du Portail Client**, construite à partir de votre photo existante `citrac-login-filigrane.jpg` ; l’écran illustré ne contient aucune donnée réelle de client ;
- un formulaire blanc, textes foncés, bouton vert soutenu et repères bleu profond/or. Les champs, instructions et erreurs restent lisibles.

L’en-tête avec logo reste visible dans les pages du portail. Les listes de tickets, échanges, métadonnées, champs et badges ont aussi des couleurs renforcées. Les statuts sont indiqués par des textes, pas uniquement par une couleur.

Sur mobile, le formulaire de connexion vient en premier et le visuel ensuite. Aucun lien vers l’administration ou le parc n’est ajouté au portail. **Les contrôleurs d’authentification, sessions, filtrage par société et protection des notes internes ne sont pas modifiés.**

## 4. Lisibilité du parc informatique

Nouvelle feuille de style limitée au parc : titres et navigation plus contrastés, boutons verts soutenus, en-têtes de tableaux foncés avec texte blanc, labels et notes plus lisibles, bordures de champs renforcées, états différenciés avec libellés, focus clavier visible et photos sur fonds clairs. Les plans restent consultables et les tableaux/dessin défilent dans leur cadre sur petit écran.

Les anciennes feuilles de style et images sont conservées ; la V84 ajoute ses ressources après les styles précédents. Aucun thème global des autres modules n’est remplacé.

## Installation LWS

1. Sauvegarder **base PostgreSQL, code, secrets, configuration et `var/documents_export/`**. Prévoir une fenêtre de maintenance.
2. Fusionner les fichiers de ce ZIP avec l’installation. **Ne pas effacer/remplacer tout `public/` ni `var/`.** Conserver vos fichiers téléversés, vos dépendances, `.env.local` et votre configuration. Votre archive fournie ne contenait pas le dossier `config/` : la livraison n’en invente pas et ne le remplace pas.
3. Reporter les fichiers modifiés de `src/` et `templates/`, ajouter les nouvelles ressources CSS/images et les dossiers de provenance/tests. Le manifeste liste exactement les modifications.
4. Vérifier la découverte des services, entités et routes par attributs ainsi que des migrations `src/Migrations/`, namespace `DoctrineMigrations`. Vider le cache pour découvrir V84.
5. En administrateur, ouvrir **`/administration/mise-a-jour-lws-v84`**, vérifier les migrations à appliquer, confirmer votre sauvegarde et saisir **MIGRER V84**.
6. Vider à nouveau le cache, puis recharger le navigateur avec **Ctrl+F5**. Avec un CDN/cache de ressources, invalider également son cache si nécessaire.
7. Réaliser la recette ci-dessous avant réouverture. Vérifier les droits d’écriture du stockage privé.

### Migration nouvelle

**`DoctrineMigrations\Version20261207120000`** ajoute uniquement la colonne nullable `maintenance.it_materiel.photo_fichier`. Les matériels existants restent sans photo ; aucune photo fictive n’est insérée. Les protections de réforme/journal et les autres colonnes sont conservées.

La page LWS utilise sa liste cumulative de migrations autorisées, V83 puis V84 dans cet ordre. Les routes LWS antérieures V83/V82/V81/V80/V79/V76 restent accessibles et utilisent aussi cette liste. Un GET ne lance aucune migration ; POST confirmé et administrateur requis. **Pas de retour arrière destructif automatisé** ; restauration planifiée depuis sauvegarde si nécessaire. Ne pas utiliser `doctrine:schema:update --force`.

Avant l’ajout de la colonne photo, les pages du parc/plans affichent une instruction d’installation V84 plutôt que de lire un champ inexistant. L’évolution visuelle du portail, elle, ne nécessite pas une modification de ses tables.

### Si vous disposez d’une console

```bash
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:list --env=prod
# Uniquement après vérification et application des migrations préalables :
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261207120000' --up --dry-run --env=prod
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261207120000' --up --env=prod
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates --env=prod
php bin/console doctrine:schema:validate --env=prod
php bin/console debug:router admin_mise_a_jour_lws_v84 --env=prod
php bin/console debug:router parc_it_photo --env=prod
# En recette avec PHPUnit installé :
php bin/phpunit tests/Informatique
```

Le serveur doit accepter des fichiers de 5 Mo : adapter `upload_max_filesize` et un `post_max_size` supérieur si nécessaire. Le contrôle applicatif reste fixé à 5 Mo. L’erreur d’un téléversement dépassant les limites PHP doit être testée sur LWS. Les formats HEIC et SVG ne sont pas acceptés : convertir les photos en JPEG/PNG/WEBP avant envoi.

## Recette à réaliser sur votre installation

1. Vérifier les employés RH dans le formulaire d’affectation ; tester un employé actif sans compte User, puis les refus d’inactif/sorti/identifiant altéré.
2. Retrouver les 46 locaux du plan complet, l’ancien plan archivé et les historiques conservés. Créer/modifier/archiver/réactiver un plan et ses locaux, tester les suppressions protégées.
3. Créer un matériel **sans photo**, puis avec une vraie photo PNG/JPEG/WEBP. Vérifier la fiche et la miniature d’inventaire.
4. Remplacer la photo depuis la modification générale et contrôler le journal et l’ancien fichier après validation.
5. Sur un matériel affecté, ajouter/remplacer/retirer uniquement la photo depuis sa fiche : bénéficiaire, état, service et localisation inchangés.
6. Tester un mauvais type/extension, un fichier supérieur à 5 Mo, un transfert interrompu et une image invalide. La fiche ne doit pas être créée/modifiée partiellement.
7. Tester une erreur SQL sur l’environnement de recette : nouvelle photo nettoyée, ancienne conservée, absence de faux succès.
8. Vérifier qu’un lecteur peut consulter la photo mais pas la modifier, qu’un matériel réformé reste verrouillé et qu’un anonyme/client du portail ne peut pas lire la photo du parc.
9. Vérifier la connexion client avec logo/image, l’erreur de mot de passe, la connexion/déconnexion et les pages liste/détail avec un vrai compte de recette. Le client ne voit que sa société et aucune note interne.
10. Vérifier les couleurs, focus clavier, tableaux et formulaires sur bureau/mobile ; confirmer le fonctionnement des autres modules après fusion.
11. Réouvrir LWS : les migrations déjà enregistrées ne doivent pas être rejouées.

## Contrôles effectués et limites

- Tous les fichiers de votre projet source conservés, anciennes migrations inchangées, vrais fichiers logo et site CITRAC conservés.
- Exactitude du plan disponible contrôlée : 46 noms/cellules, six titres, empreinte SHA-256 identique au référentiel V83.
- Analyse syntaxique statique de **517 fichiers PHP** et **299 instructions PostgreSQL cumulatives** (une nouvelle instruction V84). Ce n’est pas une exécution des moteurs PHP/PostgreSQL.
- **31 vues rendues avec Twig.js** ; **23 scénarios Chromium bureau/mobile** : images, formulaires, champs, liens, absence de débordement global, champs photo, droits visibles lecteurs/réformés et plan de 46 rectangles.
- **1 397 contrôles de contraste des textes rendus** à partir des couleurs calculées ; aucune insuffisance détectée dans ces fixtures (4,5:1 texte courant, 3:1 grand texte, éléments désactivés exclus). Ceci n’est pas une certification d’accessibilité ni un audit complet de tous les états interactifs.
- Vérification visuelle de dix rendus représentatifs.
- **26 méthodes de tests PHPUnit** fournies, dont huit pour les photos, **non exécutées**.
- Les données et photos de recette utilisées pour les rendus ne sont pas importées et ne sont pas livrées comme données métier.
- Rapport dans `CONTROLES-V84.json`, inventaire et empreintes des fichiers dans `MANIFESTE-V84.json`.

**PHP/Symfony, PHPUnit et PostgreSQL n’ont pas été exécutés dans cet environnement. La migration n’a pas été appliquée à votre base, et aucune mise en production n’a été faite.** La recette sur votre installation est nécessaire avant usage en production.

## Inventaire du plan complet conservé

| Local d’origine | Secteur renseigné | Cellules | Code |
|---|---|---|---|
| Cuisine | REZ DE CHAUSSEE - ADMINISTRATION | K8:K12 | CITRAC-2026-K8 |
| Shipping | REZ DE CHAUSSEE - ADMINISTRATION | L8:M10 | CITRAC-2026-L8 |
| INFORMATIQUE | REZ DE CHAUSSEE - ADMINISTRATION | N8:O10 | CITRAC-2026-N8 |
| BUREAU ACHATS FEVES | REZ DE CHAUSSEE - ADMINISTRATION | R8:T10 | CITRAC-2026-R8 |
| Bureau Maintenance | REZ DE CHAUSSEE - MAINTENANCE | AB8:AD15 | CITRAC-2026-AB8 |
| Atelier Maintenance | REZ DE CHAUSSEE - MAINTENANCE | AE8:AI15 | CITRAC-2026-AE8 |
| Bureau A4 | 1er Etage - Conditionnement | B10:B11 | CITRAC-2026-B10 |
| bureau A1 | 1er Etage - Conditionnement | D10:D11 | CITRAC-2026-D10 |
| Labo A1 | 1er Etage - Conditionnement | B12:B13 | CITRAC-2026-B12 |
| bureau A2 | 1er Etage - Conditionnement | D12:D13 | CITRAC-2026-D12 |
| reception | REZ DE CHAUSSEE - ADMINISTRATION | R12:R16 | CITRAC-2026-R12 |
| Toilettes RC | REZ DE CHAUSSEE - ADMINISTRATION | K13:K17 | CITRAC-2026-K13 |
| Labo A2 | 1er Etage - Conditionnement | B14:B15 | CITRAC-2026-B14 |
| Bureau A3 | 1er Etage - Conditionnement | D14:D15 | CITRAC-2026-D14 |
| Pont Bascule | — | G15:G18 | CITRAC-2026-G15 |
| Assurance Qualite | REZ DE CHAUSSEE - ADMINISTRATION | U15:U20 | CITRAC-2026-U15 |
| Salle serveur | REZ DE CHAUSSEE - ADMINISTRATION | K18:L20 | CITRAC-2026-K18 |
| salle electrique | REZ DE CHAUSSEE - ADMINISTRATION | M18:N20 | CITRAC-2026-M18 |
| Caisse | REZ DE CHAUSSEE - ADMINISTRATION | R18:R20 | CITRAC-2026-R18 |
| RH | REZ DE CHAUSSEE - ADMINISTRATION | T18:T20 | CITRAC-2026-T18 |
| CHEF MAGASIN PDR | 1er Etage - MAINTENANCE | Y19:AA23 | CITRAC-2026-Y19 |
| HSE & TECHNICIENS | 1er Etage - MAINTENANCE | AB19:AD23 | CITRAC-2026-AB19 |
| Chef Maintenance | 1er Etage - MAINTENANCE | AE19:AH23 | CITRAC-2026-AE19 |
| Bureau A4 | 2e Etage - Conditionnement | B20:B21 | CITRAC-2026-B20 |
| bureau A1 | 2e Etage - Conditionnement | D20:D21 | CITRAC-2026-D20 |
| Labo A1 | 2e Etage - Conditionnement | B22:B23 | CITRAC-2026-B22 |
| bureau A2 | 2e Etage - Conditionnement | D22:D23 | CITRAC-2026-D22 |
| Labo A2 | 2e Etage - Conditionnement | B24:B25 | CITRAC-2026-B24 |
| Bureau A3 | 2e Etage - Conditionnement | D24:D25 | CITRAC-2026-D24 |
| Labo Microbi | — | G24:G27 | CITRAC-2026-G24 |
| PDG | 1ER ETAGE - ADMINISTRATION | K24:K39 | CITRAC-2026-K24 |
| Direction Générale | 1ER ETAGE - ADMINISTRATION | L24:M26 | CITRAC-2026-L24 |
| Direction Logistique | 1ER ETAGE - ADMINISTRATION | N24:O26 | CITRAC-2026-N24 |
| Chef Comptable | 1ER ETAGE - ADMINISTRATION | U30:U34 | CITRAC-2026-U30 |
| Comptabilité | 1ER ETAGE - ADMINISTRATION | T35:U38 | CITRAC-2026-T35 |
| Magasin Stockage Pdts Finis (1) | — | AG41:AH53 | CITRAC-2026-AG41 |
| Magasin Stockage Pdts Finis (2) | — | AJ41:AK53 | CITRAC-2026-AJ41 |
| Magasin Fèves | — | B42:F53 | CITRAC-2026-B42 |
| Engagement | — | G42:I53 | CITRAC-2026-G42 |
| Zone Roge | — | K42:O53 | CITRAC-2026-K42 |
| Resp, Labo | — | Q43:Q45 | CITRAC-2026-Q43 |
| Centre de contrôle Broyage | — | P46:U53 | CITRAC-2026-P46 |
| Zone Presse | — | W46:Z53 | CITRAC-2026-W46 |
| Moulage | — | AA46:AB49 | CITRAC-2026-AA46 |
| Salle Critalisation 1 | — | AC46:AD49 | CITRAC-2026-AC46 |
| Salle Critalisation 2 | — | AE46:AF49 | CITRAC-2026-AE46 |
