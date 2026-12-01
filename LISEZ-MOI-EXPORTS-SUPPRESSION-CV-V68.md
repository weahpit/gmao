# V68 — Export consultation stocks et suppression CV/formules

## Consultation Palettes/Sacherie
- Boutons CSV et PDF comme dans la consultation des déchets.
- Filtre Type de stock : Tous, Stock Palette ou Stock Sacherie ; filtre par ligne
  propriétaire/catégorie. La situation, l’historique, la pagination et les exports
  partagent les mêmes filtres validés. Aucun filtre ne provoque d’écriture.
- CSV Excel : UTF-8 avec BOM, séparateur point-virgule, une section SITUATION et une
  section MOUVEMENT. Tous les mouvements filtrés sont exportés, au-delà des 50 de la
  page écran. Flux progressif et neutralisation des formules de tableur.
- PDF utilisant exactement le service de rapport des stocks déchets : critères,
  situation actuelle, entrées, sorties, inventaires et changements d’état ; format
  paysage pour la lisibilité. Unités entières, cellules non inventoriées explicites.
- PDF limité à 10 000 mouvements afin de ne pas saturer la mémoire. Si le filtre
  dépasse ce seuil, le rapport est refusé clairement, jamais tronqué ; filtrer une
  ligne/type ou utiliser le CSV intégral.
- Les exports historiques ne sont pas limités aux catégories actives : les sacs
  navettes restent consultables et exportables.

## Suppression des CV et formules
Dans Gestion des CV et formules, colonne Suppression et case de confirmation sur
chaque ligne. Les suppressions sont réservées aux profils administrateur et DG ; les autres
profils logistiques gardent leurs opérations existantes sans bouton de suppression.
POST uniquement, CSRF existant, validation des identifiants et transactions verrouillées.
Aucune suppression en cascade et aucun effacement automatique des dossiers.
- CV de déblocage : suppression seulement sans CV d’exécution et sans référence dossier.
- CV d’exécution : suppression seulement sans formule et sans référence dossier.
- Formule : suppression seulement sans affectation dossier et avec volume/consommation
  nuls. Détacher d’abord une formule d’un dossier ouvert si elle doit être supprimée.
- Les références dossiers historiques, enregistrées par UUID ou numéro de CV, sont
  également vérifiées ; une suppression bloquée affiche sa raison.
- Le fichier d’une formule supprimée est nettoyé après validation de la transaction.
  Un échec du nettoyage n’annule pas silencieusement la suppression : avertissement
  utilisateur et journal serveur. Les soldes sont recalculés au rechargement.

## Installation
Sauvegarder projet et base. Fusionner l’archive sans supprimer les fichiers absents
et conserver la configuration locale. Aucune nouvelle migration V68.

```bash
php bin/console cache:clear
php bin/console lint:twig templates/stocks_emballages templates/logistique/gestion
php bin/console lint:container
php bin/console debug:router | grep -E 'app_stocks_emballages|logistique_cvs_formules'
php tests/Stock/controle_exports_v68.php
```
Puis Ctrl+F5. Si la V67 n’a pas été appliquée, suivre sa notice pour compléter les
propriétaires ; cette commande n’est pas nécessaire pour les exports V68 seuls.

## Validation réelle à effectuer
Exporter Tous, Stock Palette, Stock Sacherie et une ligne sélectionnée ; comparer
les quantités avec l’écran. Tester plus de 50 mouvements et une ligne vide.
Ouvrir le CSV dans Excel et le PDF sur plusieurs pages. Tester les autorisations.
Tester la suppression dans l’ordre formule inutilisée → exécution sans formule →
déblocage sans exécution ; puis les refus avec dépendance, consommation, dossier
ou référence historique. Vérifier l’absence de seconde déduction des stocks.
La préparation vérifie syntaxe PHP, rendu et structure des formulaires : PHP/Symfony,
PostgreSQL et FPDF ne sont pas exécutables ici. Ces tests locaux restent indispensables.

## Conservation
V67 (types/catégories/propriétaires et ajout rapide), V66 (rubriques bleues), V65
(menu), V64 (photos/PDF dossier), sécurité et circuit DG/guérite conservés.
