# CITRAC — Fiche dossier PDF et style palettes/sacherie V64

## 1. Fiche PDF du dossier d'embarquement

- Suppression uniquement de la rubrique **« Toutes les données du dossier »** et de son tableau Champ/Valeur dans le PDF. Les données du dossier restent dans l'application et la base ; elles ne sont pas supprimées.
- Les autres rubriques sont conservées : avancement/délais, planning et observations, conteneurs/lots, traitements/certificats, formules/CV, origines, documents et références photographiques historiques.
- Les photos d'empotage sont toutes conservées dans leur ordre, avec leurs légendes et sans recadrage ni déformation.
- **Quatre photos par page** dans une grille 2 × 2 lorsque les quatre photos suivantes sont en paysage ou carrées.
- **Deux photos par page** lorsque des formats portrait sont présents : côte à côte pour deux portraits, sinon l'une sous l'autre. Chaque photo est ajustée dans son cadre en conservant son ratio.
- Un reliquat impair peut laisser une dernière photo seule. Aucun cliché n'est supprimé pour compléter une grille.
- Les pages de galerie conservent l'en-tête société et le pied de page du moteur PDF existant. Les légendes sont mesurées avant placement ; une photo absente/illisible ou une légende trop longue déclenche une erreur explicite, pas une omission silencieuse.

La disposition compacte est activée uniquement pour la fiche du dossier d'embarquement via le dernier argument `4` de `genererRapport`. Les autres rapports conservent le comportement historique d'une photo par page par défaut. Le mode `2` est également disponible pour privilégier systématiquement deux photos par page.

## 2. Entrées/sorties palettes et sacherie : style PDR

La page utilise maintenant **la même feuille de style `css/MvtsStocks/table.css` que les pages d'entrée/sortie PDR** et leurs classes : `table-card`, `modern-table`, `modern-input`, `table-wrapper`, `table-pagination`, boutons `btn-submit-stock-primary` / `btn-submit-stock-danger`.

- En-tête « Opérations d'entrée » ou « Opérations de sortie » selon la vue.
- Navigation Entrées/Sorties avec mise en évidence de l'opération sélectionnée.
- Cartes, tableaux, champs, boutons et zones de défilement reprennent le style PDR existant.
- Une petite couche CSS limitée à `.se-pdr` adapte uniquement le placement au contenu palettes/sacherie et aux téléphones. La feuille PDR elle-même n'est pas modifiée ; les autres pages PDR restent inchangées.
- Les liens Entrée/Sortie ouvrent le même module avec l'opération présélectionnée. Après enregistrement ou erreur de formulaire, le contexte entrée/sortie est conservé ; les inventaires et changements d'état restent accessibles dans la liste des opérations.
- Les champs, droits, protections CSRF, calculs de stock et le workflow commun PDR/DG/guérite V63 sont conservés. Il ne s'agit pas d'une nouvelle comptabilisation ni d'une migration de données.

## 3. Installation

Cette archive reprend la V63 et conserve ses fichiers, bons, documents, photos, CV, lots et autres modules. Fusionnez-la avec votre installation existante ; ne supprimez pas `public/`, `.env.local`, `config/`, `vendor/` ou les pièces déjà installées.

**Si V63 est déjà installée : aucune nouvelle migration de base n'est nécessaire.**

```bash
php bin/console cache:clear
```

Rechargez le navigateur avec Ctrl+F5 pour les nouvelles feuilles CSS. Si les tables palettes/sacherie V63 ne sont pas encore installées, suivez le LISEZ-MOI V63 avant d'utiliser le module.

## 4. Contrôles réalisés et limites

Effectué dans l'environnement de préparation :

- Vérification de la suppression ciblée de la rubrique et du maintien des autres tableaux/photos dans le code.
- Analyse de la syntaxe des fichiers PHP modifiés.
- Vérification mathématique des cadres de galerie sur des cas paysage, portrait et mixtes : placement dans les limites utiles, conservation des ratios et des indices de photos, regroupement 4/2 et reliquats.
- Rendu Twig.js sur données de recette et affichage Chromium ordinateur/mobile du style PDR partagé, des tableaux et formulaires. Il s'agit d'une base de page de recette, pas de votre application Symfony en fonctionnement.
- Comparaison de l'archive avec V63 pour vérifier que seules les modifications ciblées ont été appliquées.

**Non exécuté ici : PHP/Symfony, FPDF réel du dossier, base PostgreSQL et impression.** La grille a été vérifiée dans le code et par ses calculs ; son PDF dynamique doit encore être contrôlé sur votre serveur. Aucun aperçu du vrai PDF dossier n'est revendiqué.

Un test PHP de galerie est fourni :

```bash
php tests/Logistique/controle_galerie_pdf.php
```

Il nécessite les dépendances FPDF déjà installées et GD. Il crée sept images temporaires de recette, teste les modes 4/2/1 et la conservation des images, puis nettoie ses fichiers. **Ce test est livré mais n'a pas été exécuté ici**, PHP étant absent.

Autres contrôles locaux :

```bash
php bin/console lint:container
php bin/console lint:twig templates/stocks_emballages
```

Recette recommandée :

1. Exporter un dossier réel : vérifier l'absence de « Toutes les données du dossier », sans perte des autres rubriques.
2. Exporter un dossier avec quatre paysages : quatre photos sur une page de galerie.
3. Exporter un dossier avec deux portraits : deux photos sur une page, ratios conservés.
4. Tester sept photos mixtes et des noms longs : toutes les photos présentes, légendes lisibles, aucun chevauchement.
5. Vérifier un rapport autre que la fiche dossier : une photo par page reste le mode par défaut.
6. Tester les vues Entrée/Sortie palettes/sacherie sur ordinateur et téléphone ; comparer visuellement avec le PDR réel et vérifier l'enregistrement, la signature DG et le PDF du bon.

## 5. Fichiers concernés

- `src/Service/Logistique/FicheDossierPdf.php`
- `src/Services/pdfService.php`
- `src/Controller/Stock/StocksEmballagesController.php` — conservation du contexte de vue uniquement.
- `templates/stocks_emballages/index.html.twig`
- `public/css/stocks-emballages-pdr.css` — ajout.
- `tests/Logistique/controle_galerie_pdf.php` — ajout.
- Ce LISEZ-MOI — ajout.
