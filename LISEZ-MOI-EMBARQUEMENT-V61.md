# CITRAC — Correctifs Embarquement V61

Cette version reprend votre projet livré en V60 et conserve les lots partageables entre plusieurs conteneurs, les reliquats, les formules/CV, les documents, les photos et les autres modules présents dans votre ZIP. Le document V60 reste conservé comme historique ; les informations ci-dessous le complètent et prévalent pour les points modifiés.

## 1. Filtres des dossiers

Défauts identifiés et corrigés :

- La recherche DQL utilisait `cl.nomClient`, alors que le champ Doctrine de Client est `nom_client`.
- Les conditions contenant `OR` n’étaient pas explicitement groupées : certains critères pouvaient être neutralisés lors d’une recherche combinée.
- La recherche est maintenant insensible à la casse et couvre OT, client, navire, destination, propriétaire et produit.
- Les dates sont vérifiées au format AAAA-MM-JJ. La date de fin inclut toute la journée grâce à une borne exclusive au lendemain.
- Le formulaire de filtre utilise une soumission GET classique, indépendante du remplacement AJAX des fragments de page. La pagination conserve les filtres. Les actions de clôture gardent le traitement AJAX et le contrôle des droits/CSRF.

## 2. Actions par icônes

Dans la liste des dossiers :

- Fiche : icône de document.
- Gérer : icône de crayon.
- Documents : icône de dossier.
- Clôturer / rouvrir : cadenas fermé / ouvert.

Chaque action possède un titre au survol et un libellé accessible. Les contrôles d’autorisation sont inchangés. Les SVG sont intégrés aux boutons, sans dépendre du chargement d’une bibliothèque d’icônes.

## 3. Emballages : poids net / poids net unitaire

Le poids net d’un emballage est explicitement exposé dans les données du formulaire et affiché avec le reliquat.

Référence privilégiée : **poids net initial du lot / nombre initial d’emballages du lot**. Si le lot ne contient pas de nombre initial utilisable, le repli est calculé depuis les données de référence du produit : **poids net par défaut / nombre d’emballages par défaut**. Ce poids par défaut est celui du lot de référence, pas un poids unitaire déjà calculé.

La formule appliquée est : **nombre d’emballages = poids net chargé / poids net unitaire**. À la sélection, le poids chargé proposé est le reliquat du lot ; le calcul s’applique donc au reliquat. Toute modification du poids chargé recalcule le nombre.

Exemples issus du tableau fourni :

- IVCAO : 25 025 / 385 = 65 kg nets par sac ; 10 010 / 65 = 154 sacs.
- CITRAC : 25 025 / 400 = 62,5625 kg nets par sac ; 10 010 / 62,5625 = 160 sacs.
- Masse et beurre : 25 kg nets par carton.
- Tourteau : 1 000 kg nets par big bag.

Le serveur recalcule les nombres à l’enregistrement. L’arrondi à l’entier le plus proche, le plafond du reliquat et l’affectation du solde au dernier chargement sont conservés. En vrac : zéro emballage. Sans référence utilisable dans le lot ni le produit, un message demande de renseigner les données : aucun poids de sac arbitraire n’est inventé.

### Fiche lot

Le nombre de sacs se recalcule également lorsque vous modifiez le PN théorique ou sélectionnez le produit dans la fiche lot, à partir du poids unitaire du produit. Un second remplissage AJAX ancien, qui écrasait les champs calculés, a été supprimé ; les références sont déjà présentes dans les options produit.

Un comptage physique existant n’est pas modifié à la simple ouverture de cette fiche. Si vous modifiez son poids, le nombre théorique est proposé. Le service serveur calcule aussi le nombre proportionnel lorsque le champ est laissé vide, plutôt que de copier un nombre fixe du produit.

Si un ancien lot a un nombre non nul mais erroné, corrigez sa référence : le programme ne remplace pas automatiquement une donnée existante par celle du produit.

## 4. Consommation des CV

L’ancien graphique présentait des montants fixes et une consommation cumulée uniquement par déblocage. Il affiche maintenant :

- Pour chaque **CV de déblocage** : son **solde à consommer = poids accordé − consommation imputée aux exécutions**.
- Pour chaque **CV d’exécution** : le poids réellement imputé par ses formules (`utilise`), et non le volume nominal du contrat ni celui d’une formule simplement créée.

Exemple : déblocage de 100 000 kg, consommation de 20 000 kg sur l’exécution E1 et de 10 000 kg sur E2 : la barre du déblocage vaut **70 000 kg**, celles des exécutions **20 000 kg** et **10 000 kg**. Si E1 consomme 5 000 kg de plus : **65 000 / 25 000 / 10 000 kg**.

Le solde représenté est le **solde à consommer**, pas le solde encore disponible pour créer des contrats d’exécution (accordé − octroyé). Une simple création de contrat ne diminue pas cette barre ; une imputation de poids le fait.

Les dossiers historiques sans formule sont ajoutés au calcul lorsqu’ils référencent clairement une exécution. Un dossier déjà relié à une formule n’est pas compté deux fois. Un ancien numéro d’exécution partagé par plusieurs contrats ne permet pas une imputation certaine : ces dossiers doivent être rapprochés et rattachés à l’identifiant d’exécution correct. Un solde négatif n’est pas masqué : il signale une incohérence historique à régulariser.

Le graphique est recalculé à la consultation/actualisation du tableau de bord. Il montre les 12 premiers déblocages par numéro et leurs exécutions, conformément à la limite actuelle du gadget ; ce n’est pas nécessairement la totalité des CV en base.

## 5. PDF identique au moteur Consultation des stocks

L’export fiche n’utilise plus TCPDF. Il appelle **le même service `pdfService::genererRapport` / FPDF que Consultation des stocks**, avec le même logo, les mêmes coordonnées société, l’en-tête, les tableaux et la pagination. L’export s’ouvre en PDF dans un nouvel onglet ; vous pouvez le télécharger depuis le lecteur PDF.

Les données de la fiche sont conservées : champs du dossier, avancement, délai, planning et rapport, conteneurs/lots/emballages/poids, traitements, certificats, formules et CV, origine des lots, documents courants et historiques. Les photos d’empotage restent **incorporées** au PDF. Les pièces photographiques historiques restent référencées par nom/fichier, comme dans l’export précédent. Les fichiers PDF/Word joints ne sont pas fusionnés dans la fiche.

Le service partagé reçoit un paramètre facultatif pour les photos. Les appels existants de Consultation des stocks n’ont pas été changés : sans photos, le comportement préexistant est conservé. FPDF doit être installé comme pour votre export stock ; aucune nouvelle dépendance TCPDF n’est requise.

## Installation

**Fusionnez** le contenu de l’archive avec votre projet existant. Ne supprimez pas votre configuration, `.env.local`, `vendor`, les téléversements, les migrations ou la base. Le ZIP source fourni contient seulement `src`, `templates` et `public` ; il ne remplace pas une installation Symfony complète.

Aucune nouvelle migration n’est nécessaire. Exécutez ensuite :

```bash
php bin/console cache:clear
php bin/console lint:container
php bin/console lint:twig templates/logistique
php bin/console debug:router
php tests/Logistique/calcul_emballages.php
```

Rechargez avec Ctrl+F5. Les nouveaux scripts/CSS portent la version 61 pour éviter les fichiers anciens en cache.

## Vérifications et limites

- Syntaxe des fichiers PHP modifiés vérifiée par un analyseur PHP.
- Syntaxe JavaScript contrôlée.
- Tests des reliquats, fractionnements, retraits, éditions, doublons internes, arrondis et références exécutés dans un DOM simulé.
- **Tests exécutés aussi dans Chromium**, sur une page de recette avec les vrais scripts et les données d’exemple : sélection de lot, calcul 154 / 77 sacs, changement de poids, calcul de la fiche lot 154 / 385 / 77, aucune erreur JavaScript. Lisibilité des champs vérifiée sur mobile après correction du défilement du tableau.
- Les données de recette ne sont pas vos données réelles PostgreSQL.
- Symfony/PHP/Doctrine/PostgreSQL n’ont pas été exécutés ici. Les filtres SQL/DQL, la consommation réelle des CV et le PDF FPDF final doivent être testés sur votre installation. Aucun PDF généré sur votre base n’est annoncé comme validé.

### Recette locale prioritaire

1. Filtrer avec un OT/client en minuscules + statut + navire + dates ; vérifier que chaque résultat respecte tous les critères.
2. Vérifier les quatre icônes et les autorisations de clôture/réouverture.
3. Sélectionner IVCAO : 10 010 kg doivent donner 154 sacs ; un second conteneur doit proposer le reliquat. Faire le même contrôle avec CITRAC : 160 sacs.
4. Modifier le PN d’un lot de test : vérifier le calcul depuis le produit.
5. Imputer successivement des poids aux formules E1/E2, enregistrer, puis actualiser le tableau de bord : vérifier le solde du déblocage et les consommations par exécution.
6. Exporter une fiche avec conteneurs, documents et photos : vérifier l’en-tête identique au PDF stock, les valeurs, toutes les sections et les photos incorporées. Tester également sans photo.
