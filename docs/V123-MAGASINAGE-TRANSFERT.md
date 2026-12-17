# V123 — Magasinage : défauts de casier et fiches de transfert

## 1. Valeurs par défaut d’un casier

Dans le plan d’un magasin, le panneau **Réglages du plan** permet de définir :

- la largeur par défaut d’un casier (en % du plan) ;
- la hauteur par défaut (en %) ;
- l’arrondi des coins (border-radius, en %).

Les nouveaux casiers reprennent ces valeurs lorsqu’aucune dimension n’est saisie. Chaque casier peut aussi recevoir un arrondi propre dans sa fiche de modification. Le plan et l’impression appliquent l’arrondi.

Le panneau **Harmoniser tous les casiers** applique la même largeur, la même hauteur et le même arrondi à tous les casiers du plan. Leurs positions sont conservées ; seul un casier qui dépasserait le bord du plan est décalé du minimum nécessaire.

## 2. Affectation directe depuis la page Production

Sur la page **Lots**, cochez un ou plusieurs lots puis cliquez sur **Affecter à un casier**. La page présente uniquement les casiers libres du magasin de chaque lot. Laissez la liste sur « Ne pas placer » pour ignorer un lot. L’action est facultative et réservée aux profils Administration, Direction Générale et Production.

## 3. Fiches de transfert

Menu : **Production → Magasinage → Fiches de transfert**.

1. Le magasinier choisit un magasin source, un type (stockage ou empotage), la destination — un casier libre d’un magasin ou un OT non clôturé —, recherche les lots, les coche et ajuste le poids à transférer.
2. La fiche est créée en **brouillon**, puis soumise.
3. La **Direction Logistique** ou le **DG** valide ou refuse avec un motif.
4. Après validation, le magasinier exécute la fiche :
   - stockage : choix d’un casier libre du magasin ;
   - empotage : choix d’un ordre de transport ouvert.

Une fiche de stockage ne contient qu’un lot (un casier ne contient qu’un lot). Une fiche d’empotage peut contenir plusieurs lots.

La destination est choisie dès la préparation. Pour un stockage, le magasin de destination peut être différent du magasin source : le lot change alors de magasin lors de l’exécution. Si le poids demandé est inférieur au disponible, le lot est scindé : la partie transférée reçoit un nouveau numéro et l’autre partie reste disponible. L’opération est réalisée dans une transaction et vérifie à nouveau le disponible.

La liste des lots comporte une recherche instantanée (numéro, produit, propriétaire, qualité), un bouton pour cocher les lots affichés et un compteur du poids sélectionné.

## 4. Mise en service

Appliquer la migration :

```bash
php bin/console doctrine:migrations:migrate
```

Puis vider le cache :

```bash
php bin/console cache:clear
```

Les tableaux `production.transfert_lot` et `production.transfert_lot_ligne` sont créés ; les colonnes de défauts et d’arrondi sont ajoutées aux plans et casiers existants.

## 5. Points à vérifier sur l’installation réelle

- La migration sur la base PostgreSQL de production.
- Les droits des profils : `ROLE_PDR` (magasinier) pour préparer et exécuter, `ROLE_DL` / `ROLE_DG` pour valider.
- Un essai complet : création, soumission, validation, exécution d’un stockage et d’un empotage, avec un lot partiellement transféré.
