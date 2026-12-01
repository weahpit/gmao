# V67 — Types de stock, catégories et propriétaires

## Organisation
Le formulaire Entrées / Sortie / Inventaire comporte trois champs séparés :
- Type de stock : Stock Palette ou Stock Sacherie.
- Catégorie : palettes abîmées, neuves, usagées ; sacs brousse, export, HS.
- Propriétaire : CITRAC, IVCAO, SHAZA et propriétaires existants ou ajoutés.
Les catégories sont regroupées par type dans le sélecteur. Le serveur vérifie la
cohérence type/catégorie et retrouve la véritable ligne par cette combinaison.
Les sélections restent présentes lorsqu’une erreur est signalée.

## Ajout rapide
L’administrateur peut déplier « Ajout rapide de propriétaire » sur Entrées, Sortie
et Inventaire. Le nom est normalisé (majuscules, espaces superflus supprimés).
Les six catégories sont créées si elles manquent ; un ajout répété est sans doublon
et ne modifie pas les quantités déjà enregistrées.
Après ajout, le propriétaire est sélectionné automatiquement dans le formulaire.
Les nouvelles lignes n’ont pas de quantité présumée : réaliser le premier inventaire
avant d’enregistrer une entrée/sortie. Les profils stock ne peuvent pas créer de propriétaire.
Consultation reste en lecture seule.

## Anciennes catégories
Les sacs navettes sont retirés des nouvelles entrées/sorties. Les lignes, quantités,
historiques et bons existants sont conservés sous « Sacs navettes (ancienne catégorie) ».
Inventaire permet encore de compter et de rapprocher cette ancienne catégorie.
Aucun regroupement automatique des sacs navettes avec les sacs brousse/export/HS.

## Installation sur V63–V66
Sauvegarder le projet et la base, fusionner cette archive sans supprimer les fichiers
absents et conserver la configuration locale. Aucune nouvelle table/migration.

```bash
php bin/console cache:clear
php bin/console app:stocks-emballages:proprietaires
php bin/console lint:twig templates/stocks_emballages
php bin/console lint:container
php tests/Stock/controle_emballages.php
```
La commande complète les six lignes pour les trois noms demandés et les propriétaires
existants. Elle est relançable et ne remplace aucune quantité. Elle exige le module V63
installé. Puis Ctrl+F5.

## Essais à réaliser sur votre serveur
Ajouter un propriétaire deux fois, vérifier les six catégories et la conservation des
soldes, effectuer un inventaire initial puis une entrée et une sortie DG/guérite.
Tester une combinaison type/catégorie incompatible et un profil non administrateur.
Contrôler les données historiques NAVETTE et les PDF existants.
L’environnement de préparation ne dispose pas de PHP/Symfony/PostgreSQL : syntaxe,
rendu et interface contrôlés statiquement, fonctionnement réel à valider localement.

## Conservation
Présentation V66 (rubriques bleues contrastées, pas de points de stock sur les pages
Entrées/Sortie), menu V65, PDF/photos V64, calculs et workflow PDR conservés.
