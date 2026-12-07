# CITRAC GMAO — V83 : employés RH et gestion des plans

## Périmètre livré

Mise à jour **cumulative sur la V82** : les fichiers et fonctionnalités V82 et antérieurs restent présents. Ce ZIP est destiné à être fusionné avec votre installation Symfony existante, pas à être installé comme une application autonome. Les notices anciennes restent utiles pour leurs modules ; cette notice prévaut pour le parc informatique et les migrations cumulatives LWS.

### 1. Bénéficiaires du parc = employés RH

Le formulaire d’affectation propose désormais les **employés RH actifs, non sortis** (`App\Entity\Rh\Employe`, table `public.rh_employe`), avec nom, prénoms et matricule. **Aucun compte de connexion User n’est nécessaire pour bénéficier d’un matériel.** Les droits de connexion et l’auteur des opérations restent, eux, des utilisateurs de l’application.

Le serveur recontrôle l’employé au moment d’enregistrer ; une référence inconnue, inactive ou dont la date de sortie est arrivée est refusée. La base impose aussi un employé RH valide aux nouvelles affectations. Les affectations conservent un libellé figé du bénéficiaire pour l’historique.

**Les anciennes affectations ne sont pas réécrites** : leur référence User nullable est conservée, elles restent consultables et restituables. Aucun rapprochement automatique User/employé n’est inventé ; après restitution, une nouvelle affectation utilisera l’employé RH choisi. La mention « ancien référentiel » identifie les affectations historiques.

### 2. Nouveau Plan_CITRAC.xlsx intégré

Source réelle : **Feuil1 · B6:AK53**. **46 locaux et 6 titres de secteurs/étages**, noms et orthographe conservés, y compris les locaux homonymes. Les titres renseignés dans le fichier identifient les secteurs ; aucun étage n’est déduit ailleurs. Les surfaces sans nom ne deviennent pas des locaux fictifs.

Le plan est schématique, sans échelle métrique. Les rectangles reprennent les cellules fusionnées et leurs proportions. Les petits rectangles portent un numéro **#n · nombre de matériels** ; les noms, secteurs et liens correspondants sont dans la liste sous le dessin et dans « Locaux ». Le dessin se défile horizontalement dans son cadre sur écran étroit.

L’ancien plan V82 `CITRAC_PARTIEL_01` est **archivé**, pas remplacé ni supprimé. Le nouveau plan possède de nouveaux identifiants. **Aucun matériel existant n’est automatiquement déplacé ou recréé**, aucun bénéficiaire ou état n’est changé. Les anciens liens au plan et localisations libres restent conservés. Le rattachement à un nouveau local est volontaire depuis la fiche du matériel, avec motif et journal.

Provenance et empreinte du fichier fourni : `resources/informatique/plan-citrac-v83-source.json`. Le référentiel de provenance de V82 et son SVG restent dans l’archive. Le classeur d’origine n’est pas modifié.

### 3. Gestion dédiée plans et locaux

Onglet **Gestion des plans** du parc informatique : `/maintenance/informatique/plans`.

- Créer un plan : code unique, titre, description, dimensions schématiques, fond facultatif.
- Modifier ou archiver/réactiver un plan ; les plans archivés restent consultables mais leurs locaux ne sont plus proposés pour les nouveaux rattachements.
- Créer/modifier les locaux : code unique, nom, secteur, X/Y/largeur/hauteur en pourcentage. Origine en haut à gauche, tailles positives, rectangle contenu dans le plan.
- Ajouter un fond **PNG/JPEG/WEBP** valide : 5 Mo et 30 millions de pixels maximum. Stockage privé, accès par contrôleur autorisé. Les SVG téléversés et contenus actifs sont interdits ; le SVG livré est une ressource statique générée depuis la source.
- Sans fond, les locaux sont affichés sur une surface vierge ; remplacer/retirer un fond ne supprime pas les locaux. Un nouveau fond remplace les contours d’origine affichés sans effacer le fichier de provenance.
- Supprimer un local/plan après confirmation exacte `SUPPRIMER CODE`. **Suppression refusée s’il est utilisé par un matériel**, y compris réformé. Un plan inutilisé est supprimé avec ses locaux ; les textes historiques et journaux restent.
- Journal des plans : créations, modifications, suppressions, auteurs, dates et données ; conservé indépendamment des objets supprimés et protégé contre modification/suppression en base.

**Les coordonnées se modifient dans un formulaire, pas par glisser-déposer.** Cette version intègre votre nouveau classeur via une migration ; elle ne propose pas un import Excel arbitraire de plans. Les libellés longs restent disponibles dans la liste et les fiches.

### Cohérence et droits

Les droits du parc existant sont conservés. La lecture du plan suit les droits de consultation du parc ; la gestion des plans suit ses droits d’écriture, contrôlés côté serveur. Les POST exigent authentification complète et jeton CSRF. Les comptes du portail clients n’obtiennent pas accès au parc.

Renommer un plan ou un local actualise la localisation actuelle des matériels liés (`titre / secteur / local`) et ajoute un événement au journal de chaque matériel. **Les affectations historiques ne sont pas réécrites.** Si une modification changerait le libellé de localisation d’un matériel réformé, elle est refusée. Les modifications sont transactionnelles ; une erreur annule les changements de base. Les verrous protègent les opérations concurrentes ; en cas de conflit/deadlock, l’opération est annulée et doit être relancée après relecture.

Archiver un plan ne déplace aucun matériel. Une modification d’identité d’un matériel disponible peut conserver son lien existant à un local archivé ; une nouvelle affectation ou un déplacement nécessite un local actif ou un texte libre hors plan. La réforme verrouille toujours la fiche. Les compteurs indiquent les matériels déclarés, tous états compris, pas une détection réseau ou une présence temps réel.

## Installation sur LWS

1. Sauvegarder **base PostgreSQL, code, secrets et documents privés** ; fermer les écritures le temps de la mise à jour.
2. Fusionner cette archive avec l’installation. Conserver `.env.local`, les fichiers téléversés dans `var/`, vos bibliothèques/images publiques et votre configuration. **Ne pas remplacer ni effacer tout `public/`.** Reporter les fichiers modifiés et ajouter les nouveaux ; le CSS `public/css/plan-informatique-v82.css` est mis à jour. Les fichiers `config/` existants restent inchangés dans ce ZIP.
3. Vérifier la découverte des migrations dans `src/Migrations/` (namespace `DoctrineMigrations`), des services et des routes par attributs. Vider le cache avant l’accès à la page d’administration.
4. En administrateur, ouvrir **`/administration/mise-a-jour-lws-v83`**. Vérifier la ligne V83, confirmer votre sauvegarde puis saisir **MIGRER V83**. Cette page utilise la liste cumulative des migrations autorisées ; les préalables manquants doivent réussir avant V83. Aucun SQL n’est exécuté par une simple ouverture GET.
5. Vérifier le résultat puis vider le cache et réaliser la recette ci-dessous avant réouverture.

Migration : **`DoctrineMigrations\Version20261206120000`**. Elle ajoute `employe_id` à `maintenance.it_affectation`, rend `utilisateur_id` nullable, ajoute les contrôles des employés RH, ajoute l’archivage/fond privé des plans et le secteur des locaux, crée `maintenance.it_journal_plan`, archive le plan partiel et insère le nouveau plan et ses 46 locaux. Les tables RH et les migrations préalables doivent exister. Aucun matériel, utilisateur ou employé de démonstration n’est inséré.

Les anciennes adresses LWS V82/V81/V80/V79/V76 restent disponibles et utilisent également la liste cumulative. **Pas de retour arrière destructif automatisé** : une restauration doit être planifiée depuis votre sauvegarde. Ne pas employer `doctrine:schema:update --force`.

### Contrôles avec accès console (facultatif sur LWS)

```bash
php bin/console doctrine:migrations:status --env=prod
php bin/console doctrine:migrations:list --env=prod
# Seulement après vérification/application des préalables :
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261206120000' --up --dry-run --env=prod
php bin/console doctrine:migrations:execute 'DoctrineMigrations\Version20261206120000' --up --env=prod
php bin/console cache:clear --env=prod
php bin/console lint:container --env=prod
php bin/console lint:twig templates --env=prod
php bin/console doctrine:schema:validate --env=prod
php bin/console debug:router admin_mise_a_jour_lws_v83 --env=prod
php bin/console debug:router parc_it_plans_index --env=prod
# Sur l’environnement de test avec PHPUnit installé :
php bin/phpunit tests/Informatique
```

## Recette indispensable sur votre installation

1. Ouvrir le nouveau plan, vérifier ses 46 locaux et 6 titres ; retrouver l’ancien plan archivé et les matériels qui y étaient liés.
2. Sur une fiche disponible, vérifier que les bénéficiaires sont des employés RH actifs/non sortis. Affecter à un employé sans compte User.
3. Vérifier le refus d’un employé inactif/sorti ou d’un identifiant altéré ; ne pas tester sur des données réelles sensibles sans environnement de recette.
4. Consulter puis restituer une ancienne affectation basée sur User ; contrôler que son bénéficiaire et son ancien emplacement restent dans l’historique.
5. Déplacer volontairement un matériel affecté vers un local du nouveau plan : son bénéficiaire/état/service restent identiques, la localisation de son affectation historique ne change pas, un déplacement est journalisé.
6. Créer un plan vierge et un local, modifier les coordonnées et vérifier le rectangle ; tester le refus de coordonnées hors limites.
7. Ajouter/remplacer/retirer une image de fond ; vérifier le refus des formats non autorisés et l’absence d’accès anonyme au fond privé. Sauvegarder aussi `var/documents_export/`.
8. Archiver/réactiver un plan et vérifier les listes de nouveaux rattachements, sans déplacement implicite des matériels.
9. Renommer un local utilisé et vérifier la synchronisation et son journal ; tester le refus si le libellé d’un matériel réformé serait modifié.
10. Vérifier le refus de supprimer un local/plan utilisé. Supprimer un local/plan inutilisé après confirmation et retrouver son événement dans le journal.
11. Avec un lecteur sans droit d’écriture : consultation autorisée selon son profil, gestion et POST refusés. Avec un compte portail client ou anonyme : accès au parc refusé.
12. Tester les formulaires expirés/CSRF, les erreurs SQL et conflits concurrents en recette ; aucune écriture partielle ni faux message de succès.
13. Sur mobile, utiliser la liste des locaux et le défilement interne du plan/tableaux ; vérifier l’inventaire et les autres modules V82.
14. Réouvrir l’écran LWS : la migration appliquée ne doit pas être rejouée.

## Contrôles effectués et limites

- Correspondance exacte du classeur fourni : 46 noms/références, rectangles bornés et 6 titres ; empreinte SHA-256 vérifiée.
- Analyse syntaxique statique de **514 fichiers PHP**, **298 instructions PostgreSQL cumulatives**, dont **64 pour V83** ; pas une exécution du moteur PHP/PostgreSQL.
- **21 vues rendues avec Twig.js** et **15 scénarios Chromium** sur données de recette non importées, bureau/mobile : formulaires, liens, 46 rectangles, images et absence de débordement global contrôlés. Vérification visuelle du plan complet et des vues nouvelles ; tableaux mobiles corrigés. Ces rendus ne sont pas des tests HTTP Symfony.
- **18 méthodes de tests PHPUnit** fournies pour le parc/localisation, **non exécutées**.
- Contrôles de préservation cumulative et intégrité ZIP ; détail dans `CONTROLES-V83.json` et `MANIFESTE-V83.json`.

**PHP, Symfony, PHPUnit et PostgreSQL n’ont pas été exécutés dans cet environnement. La migration n’a pas été appliquée à votre base et l’application n’a pas été déployée en production.** La recette sur votre installation reste nécessaire avant usage en production. Les captures et données de test ne sont pas intégrées aux données de l’application.

## Inventaire exact des locaux du nouveau fichier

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
