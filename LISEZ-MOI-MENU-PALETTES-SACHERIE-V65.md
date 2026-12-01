# V65 — Menu et pages Palettes et Sacherie

## Menu
Gestion du stock → Palettes et Sacherie : Entrées, Sortie, Inventaire, Consultation.
Le lien autonome précédent est remplacé par cette section. La section Gestion du stock
est accessible aux profils déjà autorisés pour les emballages (ADMIN, DG, DL, SAISIE_STOCK, PDR).
Les permissions des autres sous-sections sont conservées.

## Quatre pages distinctes
- `/stock/emballages/entrees` : enregistrement des entrées et état des stocks.
- `/stock/emballages/sortie` : enregistrement des sorties, bons et suivi DG/guérite.
- `/stock/emballages/inventaire` : reprise du fichier initial, ajout de lignes et comptages pour ADMIN ; changements d’état pour les profils stock autorisés.
- `/stock/emballages/consultation` : soldes, historique paginé et filtrage par ligne, suivi des bons ; aucun formulaire d’écriture.
Chaque page possède sa route et son fichier Twig, avec présentation et traitement communs.
Les opérations autorisées sont contrôlées côté serveur ; protections CSRF et rôles conservés.
Les anciens liens et formulaires du module restent compatibles. Les retours après saisie
et les filtres de consultation restent sur la page correspondante.

## Installation
Sauvegarder le projet et la base. Fusionner cette archive avec le projet existant,
sans supprimer les fichiers absents de l’archive et sans écraser la configuration locale.
Aucune nouvelle migration V65 si le module V63 est installé.

```bash
php bin/console cache:clear
php bin/console lint:twig templates/stocks_emballages templates/base.html.twig
php bin/console lint:container
php bin/console debug:router | grep app_stocks_emballages
```
Recharger avec Ctrl+F5.

## Vérifications locales indispensables
Tester les quatre pages avec ADMIN, DG et un profil stock ; vérifier le refus pour un
profil non autorisé. Créer une entrée, effectuer un comptage, créer une sortie et suivre
la signature DG puis la guérite (une seule déduction). Vérifier que la consultation
n’autorise aucune écriture. Contrôler les PDF d’embarquement et les photos V64.
PHP/Symfony, PostgreSQL et FPDF ne sont pas exécutables dans l’environnement de préparation :
les contrôles statiques et les aperçus ne remplacent pas ces essais sur votre serveur.

## Évolutions précédentes préservées
V64 : rubrique Toutes les données du dossier retirée du PDF, photos regroupées 4/2
et style PDR partagé. Services, calculs, données source, circuit DG/guérite, CV,
photos, contrôles d’accès et documents des versions précédentes conservés.
