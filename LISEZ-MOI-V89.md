# CITRAC GMAO — V89 : état des formules et apurement des CV

## Livraison cumulative
Cette archive reprend intégralement la livraison V88.1 et ajoute le rapport d’apurement. C’est une mise à jour à fusionner dans votre installation existante, pas une application autonome : les dépendances, la configuration, les secrets et les anciens fichiers publics restent ceux de votre serveur.

## Accès
- Menu Shipping → **Apurement des CV**, ou navigation logistique → **Apurement des CV**.
- Page : `/logistique/rapports/apurement-cv`.
- Exports : `/logistique/rapports/apurement-cv/export/pdf` et `/logistique/rapports/apurement-cv/export/xlsx`.
- Filtre GET `deblocage` : UUID d’un CV de déblocage. Les exports reprennent le même filtre.
- Accès serveur : utilisateur connecté avec l’un des rôles des opérations logistiques (administrateur, DG, shipping ou logistique). Même protection pour la page et les exports.

## Contenu et calculs
Les sept colonnes du modèle fourni sont conservées :
1. N° CV DEBLOCAGE ;
2. N° CV EXECUTION ;
3. N° FORMULE ;
4. Tonnage Formule (kg) ;
5. Consommation CV Exécution ;
6. N° OT ;
7. Solde CV DEBLOCAGE.

Le modèle fourni soustrait le tonnage de chaque formule du plafond d’exécution : sa colonne « Consommation CV Exécution » est donc un **solde restant après la ligne**, malgré son libellé. Cette convention est conservée et explicitée dans l’écran, le PDF et l’Excel.

Sources : `CvDeblocage.poids`, `CvExecution.poids`, `FormuleExport.utilise`, liens exécution/déblocage et formule/dossier. Le volume réellement imputé (`utilise`) alimente le tonnage de la ligne ; si `volume` diverge, une alerte l’indique. Aucune donnée de démonstration n’est ajoutée en base.

- Solde d’exécution = plafond de cette exécution moins ses imputations cumulées.
- Solde d’apurement du déblocage = volume accordé moins les imputations cumulées de toutes ses exécutions.
- Reste à octroyer = volume du déblocage moins les plafonds de ses exécutions. Cet indicateur, déjà utilisé dans la gestion des CV, **n’est pas** le solde d’apurement.
- OT anciens sans aucune formule liée : leur tonnage est ajouté une seule fois via la référence d’exécution historique, UUID ou numéro. Les références textuelles sont normalisées (espaces extérieurs/casse). Si un numéro ancien est inconnu ou correspond à plusieurs exécutions, l’OT est exclu avec avertissement, plutôt que d’être imputé arbitrairement plusieurs fois. Il faudra corriger ces références pour obtenir un état complet.
- Les alertes de références anciennes concernent l’ensemble de la base, même lorsqu’un CV est filtré ; c’est explicitement indiqué dans les exports.
- Formules non affectées et exécutions sans mouvement : lignes neutres à 0 kg. CV sans exécution : volume accordé intégralement disponible.
- Calcul en grammes entiers ; affichage en kg à trois décimales. Soldes négatifs non masqués.
- Ordre stable : numéro de déblocage, numéro d’exécution puis numéro de formule ; les OT historiques viennent après les formules de leur exécution. **Ce n’est pas un journal chronologique des mouvements** : les formules ne disposent pas d’une date de mouvement dédiée.

## Exports
PDF A4 paysage via le moteur CITRAC existant : en-tête société/logo, tableau et titres répétés lors des sauts de page, date d’édition, note de lecture et avertissements. Les références CV sont répétées par ligne pour les rendre lisibles en cas de saut de page.

Excel `.xlsx` réel (OOXML natif, pas du HTML renommé), sans ajouter PhpSpreadsheet :
- en-tête CITRAC, logo s’il existe dans `public/images/CITRAC.png` ;
- sept colonnes visibles B:H, regroupements des déblocages et des exécutions par cellules fusionnées ;
- soldes et totaux sous forme de formules Excel, avec valeurs calculées mises en cache et recalcul à l’ouverture ;
- colonnes I:J masquées, contenant les volumes de référence nécessaires aux formules ;
- références textuelles stockées comme texte, même si elles commencent par `=` ;
- précision 0,001 kg, quadrillage masqué, en-têtes figés, impression paysage ;
- solde d’apurement et reste à octroyer séparés dans les lignes de synthèse.

Le logo n’est pas inclus dans cette archive cumulative de sources, comme dans la base V88.1. Conserver le fichier déjà installé. Sans lui, les exports restent utilisables avec le texte CITRAC, mais sans image de logo.

## Installation
1. Sauvegarder le code installé et la base.
2. Fusionner les dossiers `src/`, `templates/` et `public/` dans l’application existante. Ne pas remplacer entièrement `public/` : conserver les images et bibliothèques existantes. Ne pas modifier `.env` ni vos secrets.
3. Aucune entité ni migration supplémentaire pour ce rapport. Les tables des CV/formules introduites par les versions précédentes doivent déjà être installées.
4. L’export Excel nécessite l’extension PHP **zip** (`ZipArchive`). Le moteur PDF et ses dépendances existants doivent fonctionner.
5. Vider le cache Symfony sur le serveur : `php bin/console cache:clear --env=prod`.
6. Vérifier les routes et le conteneur : `php bin/console debug:router logistique_apurement_cv`, `php bin/console lint:container --env=prod`, `php bin/console lint:twig templates/logistique/rapports/apurement_cv.html.twig`.
7. Vérifier les droits avec un profil logistique autorisé et un profil non autorisé ; tester aussi directement les URL d’export.
8. Comparer les soldes pour un CV réel avec plusieurs exécutions, plusieurs formules par OT et un OT ancien sans formule. Télécharger les deux formats et contrôler le rendu du logo et des longs tableaux.

La modification V88.1 de l’indicateur de chargement est conservée sans changement : pas de polling ni de `setInterval` ajouté par ce rapport. L’actualisation de l’état est manuelle (bouton Actualiser, filtre ou téléchargement).

## Vérifications réalisées et limites
- Syntaxe des cinq nouveaux fichiers PHP analysée avec un parseur PHP 8.4.
- Champs Doctrine utilisés contrôlés contre les entités, notamment `Dossier.numero_ot`.
- Rendu du nouveau template sur jeux de démonstration : regroupements, CV sans exécution, aucune donnée, échappement du texte.
- Aperçus écran ordinateur et mobile examinés ; absence de débordement horizontal de la page à 390 px (le tableau possède son propre défilement).
- Intégrité ZIP et conservation octet pour octet des fichiers V88.1 autres que les deux menus modifiés.
- Tests PHPUnit ajoutés pour les calculs et la structure XLSX/formules/valeurs mises en cache, **non exécutés ici**.
- Pas d’exécution PHP, de serveur Symfony ni de PostgreSQL disponibles ici : requêtes Doctrine, droits effectifs, génération PDF/XLSX et rendu des exports restent **à valider sur le serveur**. Les vérifications de syntaxe et les aperçus de démonstration ne remplacent pas ces tests.

Commandes facultatives de test sur votre installation : `php bin/phpunit tests/Unit/ApurementCvsTest.php` puis `php bin/phpunit tests/Unit/ApurementCvsExportTest.php` (adapter à votre lanceur PHPUnit).

## Fichiers ajoutés ou modifiés par V89
- `src/Service/Logistique/ApurementCvs.php` (ajout)
- `src/Service/Logistique/ApurementCvsExport.php` (ajout)
- `src/Controller/Logistique/RapportApurementCvController.php` (ajout)
- `templates/logistique/rapports/apurement_cv.html.twig` (ajout)
- `public/css/citrac/apurement-cv.css` (ajout)
- `templates/logistique/gestion/_nav.html.twig` (modification)
- `templates/base.html.twig` (modification)
- `tests/Unit/ApurementCvsTest.php` et `tests/Unit/ApurementCvsExportTest.php` (ajouts)

Aucune modification des notifications e-mail dans cette livraison.
