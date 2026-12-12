# CITRAC PROCESS — V98 (correctifs sur V97)

Fusionner avec l'installation existante (ne rien supprimer), vider le cache Symfony, Ctrl+F5.

## 1. Plan CITRAC en plein écran (module Informatique)
Bouton « ⛶ Plein écran » au-dessus du plan (page Plan CITRAC). Le plan s'ajuste à l'écran en gardant ses proportions ; au survol/clic d'un local, la fiche (matériels, bénéficiaires) s'affiche sans quitter le plein écran. Échap ou le bouton pour sortir. Repli automatique (plein écran « simulé ») sur les navigateurs sans API Fullscreen (ex. iPhone).
Fichiers : templates/informatique/plan.html.twig, public/css/plan-plein-ecran.css, public/js/citrac/plan-plein-ecran.js.

## 2. Enregistrement du matériel
Le code d'enregistrement n'a pas pu être testé sur votre base. Cause la plus probable : colonnes cpu, ram, os, domaine, disque_dur absentes de maintenance.it_materiel (migration Version20261207200000 non appliquée) — l'écran ne vérifiait pas ces colonnes et renvoyait une erreur générique.
- La page d'installation liste désormais ces colonnes si elles manquent.
- Pour un ADMIN, le message d'erreur affiche le détail technique (en plus de la référence du journal).
Action : exécuter `php bin/console doctrine:migrations:status` puis `doctrine:migrations:migrate`, sinon relever le détail affiché.
Fichier : src/Controller/Informatique/ParcController.php.

## 3. Libellé « Solde CV EXECUTION »
« Consommation CV Exécution » remplacé par « Solde CV EXECUTION » : tableau et note de la page Apurement CV, tableau des tableaux de bord (fragment partagé), exports PDF/Excel.
Fichiers : src/Service/Logistique/ApurementCvs.php, ApurementCvsExport.php, templates/logistique/rapports/apurement_cv.html.twig, _apurement_tableau.html.twig.
