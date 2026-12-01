# CITRAC — Palettes et sacherie alignées sur le circuit PDR, V63

Ce document complète et **remplace les règles de sortie V62**. Les LISEZ-MOI précédents restent conservés comme historique.

## 1. Ce qui change

- Le profil `ROLE_PDR` peut désormais accéder au module palettes/sacherie, en plus de `ROLE_SAISIE_STOCK`, `ROLE_DL`, `ROLE_DG` et `ROLE_ADMIN`.
- Entrées : augmentation immédiate du solde comptable en unités entières. Motif, référence et emplacement sont enregistrés.
- Sorties : diminution immédiate du solde comptable, **comme dans le PDR existant**, et création d'un véritable `App\Entity\BonSortie`. Une opération de sortie correspond à une ligne et un bon ; aucune fausse pièce PDR n'est créée dans le référentiel des équipements.
- Service demandeur, demandeur et destinataire sont obligatoires pour une nouvelle sortie. Propriétaire, catégorie, motif, emplacement et référence sont conservés.
- Le bon porte une référence unique `BS-AAAAMMJJ-XXXXXXXXXXXX`, un jeton QR aléatoire et les six colonnes du bon PDR : code, désignation/propriétaire, quantité, stock avant, stock après, mention.
- Les bons apparaissent automatiquement dans les **listes communes PDR** : Bons à signer DG, Bons signés et Bons validés magasinier. Les repositories et écrans communs ne sont pas dupliqués.
- Le scanner et les API de contrôle guérite PDR reconnaissent le même type `BON_SORTIE`, la référence et le jeton.
- Un bouton PDF est disponible sur la fiche, dans les demandes, l'historique et les bons validés du module. Il utilise **le moteur `pdfService::genererBonSortie` déjà présent**, avec le QR JSON au format du scanner PDR. Aucune nouvelle dépendance PDF n'est ajoutée au projet.

## 2. Circuit complet DG et guérite

### A. Magasinier — EN_ATTENTE

1. Choisir le propriétaire, la catégorie, le service, le demandeur et le destinataire.
2. Renseigner une quantité entière positive, la date, le motif et les références utiles.
3. Le serveur verrouille la ligne, contrôle le solde, déduit la sortie comptable et crée le bon partagé dans une transaction. Une soumission rejouée ne doit pas produire un deuxième mouvement.
4. Le bon est **EN_ATTENTE** : la sortie du site est interdite. Le solde affiché est comptable, pas un comptage physique instantané des articles encore présents dans le magasin.

### B. DG — VALIDE ou ANNULE

1. La DG consulte **Bons à signer** dans le circuit PDR ou la file du module Palettes et sacherie.
2. Elle contrôle demandeur, service, propriétaire, catégorie, quantité, destination et motif.
3. Elle signe : le bon passe à **VALIDE**, avec compte et date de signature. **Aucune deuxième déduction de stock.** Depuis l'écran Palettes et sacherie, le motif de décision est obligatoire. La signature via l'écran PDR existant conserve son fonctionnement ; le journal indique cette origine.
4. Pour refuser, la DG utilise l'action motivée de Palettes et sacherie : le bon passe à **ANNULE**, la quantité déjà déduite est réintégrée une seule fois et le QR ne peut plus autoriser le départ.

### C. Magasinier — préparation / PDF

Le bon validé apparaît dans la liste commune **Bons validés** et la file du module. Le magasinier télécharge le PDF à jour et prépare les unités autorisées. Le PDF imprimé ne remplace jamais le contrôle du statut courant en base.

### D. Vigil — CLOTURE ou ANNULE

1. Le vigil authentifié scanne le QR depuis le circuit PDR existant.
2. Il vérifie le statut VALIDE, la signature DG et la marchandise réellement présentée.
3. Il confirme la sortie : **CLOTURE**, avec compte, date/heure et poste. Aucune deuxième déduction.
4. En cas d'anomalie avant clôture, il signale avec un motif : **ANNULE**, réintégration unique et départ interdit.
5. Un bon en attente, annulé, refusé ou clôturé ne peut pas être utilisé une seconde fois pour autoriser une sortie. Un bon clôturé ne peut plus être annulé par ce circuit ; un retour ultérieur se traite par une entrée justifiée.

La décision DG enregistrée n'est pas une signature électronique qualifiée. La guérite doit contrôler la quantité réelle.

## 3. Synchronisation avec les écrans PDR

Le listener Doctrine `StockEmballagesBonListener` écoute les mises à jour de `BonSortie` et synchronise uniquement les bons rattachés aux mouvements palettes/sacherie. Il intervient dans la transaction du flush ORM, sans flush récursif, avec verrou du stock puis du mouvement. Une erreur empêche la validation en base.

Les transitions autorisées sont :

- EN_ATTENTE → VALIDE ou ANNULE.
- VALIDE → CLOTURE ou ANNULE.
- CLOTURE et ANNULE : états terminaux.

Le flag `deduit` évite de déduire/réintégrer deux fois. Les mises à jour depuis les listes DG, le scanner web et les API mobiles communes sont prises en compte lorsque ces chemins passent par l'ORM comme dans le code livré. **Les modifications SQL manuelles contournent le listener : ne changez pas les statuts directement en base.**

Les profils sont vérifiés par les routes du module et par la synchronisation des bons rattachés : DG/admin pour signer, vigil/admin pour clôturer, DG/vigil/admin pour annuler. Les formulaires ajoutés sont protégés par CSRF. Les autres règles du PDR existant ne sont pas élargies ou refondues.

## 4. Migration V62 → V63 : changement de comptabilisation à comprendre

En V62, une sortie en attente ne diminuait pas le physique : elle réservait seulement la quantité. En V63, comme en PDR, elle est déduite dès l'enregistrement.

- Sorties V62 **déjà VALIDE** : la quantité a déjà été déduite. Le rattachement conserve le solde, la signature et marque `deduit=true`. La clôture ultérieure ne redéduit pas.
- Sorties V62 **EN_ATTENTE** : la migration convertit la réservation en sortie comptable une seule fois. Exemple : physique 100, réservé 10, disponible 90 en V62 → solde comptable 90, réservation 0, disponible 90 en V63. Le disponible reste identique ; la valeur anciennement appelée physique change.
- Sorties V62 **ANNULE** : le solde reste inchangé.
- Les demandes historiques sont rattachées à de vrais bons partagés. La référence historique du mouvement reste conservée comme justificatif.
- Faute de données V62, le service est indiqué « Stock emballages — reprise V62 » et le destinataire « Non renseigné (reprise V62) ». Aucun service/destinataire réel n'est inventé. Rapprochez ces bons avant départ du site.
- La migration est transactionnelle et réexécutable : les bons déjà rattachés ne sont pas recréés. Elle ne supprime pas les sorties ni les décisions antérieures.

## 5. Installation

Sauvegardez la base et les fichiers. Fusionnez ce ZIP avec votre application existante ; ne supprimez pas votre installation, `.env.local`, `config/`, `vendor/`, les pièces ou les images de `public/`. Le projet source livré est partiel et ne fournit toujours pas Symfony/Composer ni la configuration complète.

### Vous avez déjà installé V62

```bash
php bin/console cache:clear
php bin/console app:stocks-emballages:aligner-pdr
php bin/console app:stocks-emballages:aligner-pdr --appliquer
php bin/console cache:clear
```

La première exécution de la commande d'alignement est un diagnostic seulement. La table PDR `bon_sortie` doit exister. La seconde applique les colonnes/contraintes et le rattachement des sorties.

### Première installation palettes/sacherie

Le circuit PDR et sa table `bon_sortie` doivent être installés d'abord.

```bash
php bin/console cache:clear
php bin/console app:stocks-emballages:installer
php bin/console app:stocks-emballages:installer --appliquer
php bin/console cache:clear
```

Cette commande installe maintenant V62 + V63. Les 17 lignes source sont conservées et les quantités ne sont pas reprises sans date réelle confirmée. Utilisez ensuite la reprise du fichier depuis le module. Les neuf valeurs, les huit cellules vides et les mentions estimées restent inchangées.

N'utilisez pas `doctrine:schema:update --force` pour ces tables DBAL. Vérifiez les futurs diffs Doctrine afin de ne pas supprimer `stock_emballage` et `stock_emballage_mouvement` hors mapping ORM.

## 6. PDF livrés et PDF de l'application

- `Modele_Bon_Sortie_Palettes_Sacherie.pdf` : modèle vierge A4, 1 page, champs magasinage/DG/guérite. Aucun QR actif et aucune autorisation réelle.
- `Flux_Validation_DG_Palettes_Sacherie.pdf` : procédure du flux, 2 pages.
- PDF réel dans l'application : `/stock/emballages/pdf/{id}`, données persistées, statut courant, QR de contrôle, généré par le même moteur PDR. Les bibliothèques et le logo déjà installés doivent être conservés. Les deux PDF documentaires sont également inclus dans `docs/`.

Les PDF de documentation ont été réellement compilés et vérifiés. **Le PDF dynamique PHP/FPDF de l'application n'a pas été exécuté ici**, PHP étant absent.

## 7. Vérifications et recette impérative

Effectué : analyse syntaxique des fichiers PHP nouveaux/modifiés, rendu des templates avec Twig.js sur une base de page de recette, contrôles navigateur ordinateur/mobile, conservation des fichiers source non concernés, compilation/extraction et contrôle visuel des trois pages PDF. Les templates de recette ne prouvent pas la compilation Twig PHP de votre application.

**Non exécuté ici :** PHP/Symfony, listener Doctrine, migrations et transactions PostgreSQL, vrai QR PDF FPDF, routes de signature/scan en base, imprimante. Ne mettez pas en production sans recette sur une copie de base.

```bash
php bin/console lint:container
php bin/console lint:twig templates/stocks_emballages templates/base.html.twig
php bin/console debug:router | grep app_stocks_emballages
php bin/console debug:container App\\EventListener\\StockEmballagesBonListener
php tests/Stock/controle_emballages.php
```

Recette minimale :

1. Rejouer installation/migration : aucun bon ou mouvement en double.
2. Entrée de 20 unités sur un solde 100 : obtenir 120.
3. Sortie de 10 : obtenir 110 et un bon EN_ATTENTE présent dans **Bons à signer PDR**.
4. Signer depuis cette liste commune : VALIDE, solde toujours 110, compte/date enregistrés dans le journal du module.
5. Télécharger le PDF réel, décoder son QR : `typ=BON_SORTIE`, référence et jeton strictement identiques au bon en base.
6. Scanner comme vigil et faire sortir : CLOTURE, solde toujours 110. Rejouer : pas de deuxième déduction.
7. Autre sortie de 5 : 110 → 105 ; annulation DG : 105 → 110 ; rejouer : rester à 110.
8. Refus guérite d'un bon validé : réintégration unique. Vérifier qu'un bon clôturé ne peut plus être annulé.
9. Tester concurrence, dépassement de stock, mauvaise catégorie, absence de service/demandeur/destinataire, rôle interdit, requête rejouée et CSRF.
10. Tester la migration des trois états V62 et vérifier que les sorties validées ne sont pas déduites à nouveau.
11. Vérifier les modules embarquement V61, lots/CV, photos, courrier, documents et sécurité antérieurs.

La gestion palettes/sacherie conserve son journal distinct et ne crée pas des équipements fictifs ni des mouvements `MouvementEquipement`. Elle partage le **bon, le PDF et le workflow PDR**. Les unités vides ne sont pas déduites automatiquement lors d'un embarquement de lots cacao : ces mouvements restent explicites pour éviter les doubles comptes.
