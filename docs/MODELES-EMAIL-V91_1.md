# CITRAC — Modèles détaillés des 17 notifications e-mail

## Principes communs

Les modèles ci-dessous sont ceux intégrés à la page et aux envois automatiques. Ils sont consultables, mais non modifiables depuis le formulaire. Les variables entre accolades sont remplacées par les données de l’opération. Aucun exemple fictif n’est envoyé aux utilisateurs.

Les destinataires sont sélectionnés séparément pour chaque rubrique. Une adresse reçoit un message individuel, sans exposition de la liste des autres destinataires. Les messages sont envoyés en texte brut et ne contiennent aucun secret SMTP ni jeton public.

La mise en file intervient au déclenchement ; la livraison dépend ensuite du worker et de SMTP. Les tests affichent les modèles avec leurs variables, sans opération métier ni vraie pièce jointe.

## Catalogue

| N° | Section | Rubrique |
|---|---|---|
| 1 | Demandes d’achats | Création de la demande d’achats |
| 2 | Demandes d’achats | Réception DA |
| 3 | Demandes d’achats | Validation DA |
| 4 | Stocks PDR | Sur alertes stock |
| 5 | Stocks PDR | Sur rupture stock |
| 6 | Stocks PDR | Sur génération du bon de sortie |
| 7 | Stocks PDR | Sur validation du bon de sortie par DG |
| 8 | Stocks PDR | Sur clôture du bon de sortie à la guérite |
| 9 | Stocks déchets et refonte | Sur génération du bon de sortie |
| 10 | Stocks déchets et refonte | Sur validation du bon de sortie par DG |
| 11 | Stocks déchets et refonte | Sur clôture du bon de sortie à la guérite |
| 12 | Stocks déchets et refonte | Sur initialisation des stocks |
| 13 | Stocks déchets et refonte | Envoi du rapport PDF du point des stocks |
| 14 | Embarquements | Dossier arrivé à 100 % d’avancement |
| 15 | Embarquements | Envoi du rapport PDF hebdomadaire des OT et CV |
| 16 | Réunions | Envoi Invitation Réunion |
| 17 | Réunions | Partage du compte rendu |

## 1. Demandes d’achats — Création de la demande d’achats

**Code de rubrique :** `DA_CREATION`

**Déclenchement :** Après enregistrement de la demande

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** Aucune pièce jointe automatique ; détail consultable dans CITRAC.

**Variables :**

- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.

**Objet :** CITRAC — Nouvelle demande d’achats — {reference}

**Contenu intégral :**

```text
Bonjour,

Une nouvelle demande d’achats vient d’être enregistrée dans CITRAC.

DEMANDE CONCERNÉE
Référence : {reference}
Étape du circuit : création / enregistrement initial.

ACTION ATTENDUE
Consultez la demande pour vérifier les articles, les quantités et les informations nécessaires à son traitement. Poursuivez ensuite le circuit prévu selon vos habilitations.

Cet avis signale la création de la demande ; il ne constitue ni une validation de la DG ni une confirmation de livraison des articles.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 2. Demandes d’achats — Réception DA

**Code de rubrique :** `DA_RECEPTION`

**Déclenchement :** Après enregistrement DA ou après validation DG

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** Aucune pièce jointe automatique ; détail consultable dans CITRAC.

**Variables :**

- `{action}` : Événement de réception DA : après enregistrement ou après validation DG.
- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.

**Objet :** CITRAC — Réception DA — {reference}

**Contenu intégral :**

```text
Bonjour,

Une demande d’achats est disponible pour prise en compte selon le moment de notification choisi dans la programmation.

DEMANDE CONCERNÉE
Référence : {reference}
Événement déclencheur : {action}

ACTION ATTENDUE
Consultez la demande dans CITRAC, vérifiez son état ainsi que les articles demandés, puis poursuivez le traitement qui vous incombe.

La rubrique « Réception DA » correspond ici à la notification de disponibilité de la demande après son enregistrement ou sa validation DG. Elle ne confirme pas une réception physique de marchandises.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 3. Demandes d’achats — Validation DA

**Code de rubrique :** `DA_VALIDATION`

**Déclenchement :** Après validation DG

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** Aucune pièce jointe automatique ; détail consultable dans CITRAC.

**Variables :**

- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.

**Objet :** CITRAC — Demande d’achats validée par la DG — {reference}

**Contenu intégral :**

```text
Bonjour,

La Direction Générale a validé la demande d’achats indiquée ci-dessous.

DEMANDE CONCERNÉE
Référence : {reference}
Étape du circuit : validation DG enregistrée.

ACTION ATTENDUE
Consultez la demande validée dans CITRAC et engagez la suite du traitement autorisé : préparation des achats, suivi ou coordination avec les services concernés, selon votre rôle.

La validation de la demande ne vaut pas confirmation d’une commande fournisseur, d’un paiement ou d’une livraison.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 4. Stocks PDR — Sur alertes stock

**Code de rubrique :** `PDR_ALERTE`

**Déclenchement :** Après mise à jour des entrées / sorties

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** Aucune pièce jointe automatique ; détail consultable dans CITRAC.

**Variables :**

- `{date}` : Date du calcul de stock PDR.
- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.
- `{seuil}` : Seuil renseigné sur l’article PDR, ou indication de son absence.
- `{stock}` : Solde calculé de l’article PDR.

**Objet :** CITRAC — Alerte stock PDR — {reference}

**Contenu intégral :**

```text
Bonjour,

Une mise à jour des mouvements a placé ou maintenu cet article en alerte de stock : le solde calculé est positif, mais inférieur ou égal au seuil renseigné.

SITUATION DU STOCK
Article : {reference}
Stock calculé : {stock}
Seuil d’alerte : {seuil}
Date du calcul : {date}

ACTION ATTENDUE
Vérifiez les entrées et sorties dans CITRAC, les besoins des services et les réapprovisionnements en cours. Si nécessaire, préparez une demande d’achats selon le circuit habituel.

Cet avis peut être émis de nouveau après une autre mise à jour si l’article demeure en alerte. Il n’entraîne aucune commande automatique.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 5. Stocks PDR — Sur rupture stock

**Code de rubrique :** `PDR_RUPTURE`

**Déclenchement :** Après mise à jour des entrées / sorties

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** Aucune pièce jointe automatique ; détail consultable dans CITRAC.

**Variables :**

- `{date}` : Date du calcul de stock PDR.
- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.
- `{seuil}` : Seuil renseigné sur l’article PDR, ou indication de son absence.
- `{stock}` : Solde calculé de l’article PDR.

**Objet :** CITRAC — Rupture stock PDR — {reference}

**Contenu intégral :**

```text
Bonjour,

Une mise à jour des mouvements fait apparaître un stock nul ou négatif pour cet article.

SITUATION DU STOCK
Article : {reference}
Stock calculé : {stock}
Seuil renseigné : {seuil}
Date du calcul : {date}

ACTION ATTENDUE
Contrôlez les mouvements enregistrés et, si nécessaire, confrontez le solde au stock physique. Identifiez les besoins urgents et coordonnez les actions de correction ou de réapprovisionnement avec les services concernés.

Un solde négatif nécessite notamment une vérification de la cohérence des mouvements. Cet avis ne modifie pas le stock et ne crée pas automatiquement une demande d’achats.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 6. Stocks PDR — Sur génération du bon de sortie

**Code de rubrique :** `BS_CREATION`

**Déclenchement :** Après enregistrement de la sortie PDR

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** Aucune pièce jointe automatique ; détail consultable dans CITRAC.

**Variables :**

- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.

**Objet :** CITRAC — Bon de sortie PDR à valider — {reference}

**Contenu intégral :**

```text
Bonjour,

Un bon de sortie de pièces de rechange a été généré dans CITRAC.

BON CONCERNÉ
Référence : {reference}
Étape signalée : génération du bon de sortie PDR.

ACTION ATTENDUE
Consultez le bon pour vérifier les articles, les quantités et les informations de sortie. Les personnes habilitées peuvent ensuite poursuivre sa validation selon le circuit en vigueur.

La génération du bon ne signifie pas que la DG l’a validé ou que le contrôle à la guérite a été effectué. Le bon est consultable dans l’application ; aucun PDF n’est joint à cet avis.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 7. Stocks PDR — Sur validation du bon de sortie par DG

**Code de rubrique :** `BS_VALIDATION`

**Déclenchement :** Après validation DG

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** Aucune pièce jointe automatique ; détail consultable dans CITRAC.

**Variables :**

- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.

**Objet :** CITRAC — Bon de sortie PDR validé par la DG — {reference}

**Contenu intégral :**

```text
Bonjour,

La Direction Générale a validé le bon de sortie PDR ci-dessous.

BON CONCERNÉ
Référence : {reference}
Étape du circuit : validation DG enregistrée.

ACTION ATTENDUE
Consultez le bon validé, coordonnez la préparation de la sortie et poursuivez le contrôle à la guérite conformément aux habilitations et aux procédures du site.

Cet avis confirme la validation, pas la clôture du bon ni le passage effectif à la guérite. La traçabilité complète reste disponible dans CITRAC.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 8. Stocks PDR — Sur clôture du bon de sortie à la guérite

**Code de rubrique :** `BS_CLOTURE`

**Déclenchement :** Après clôture à la guérite

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** Aucune pièce jointe automatique ; détail consultable dans CITRAC.

**Variables :**

- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.

**Objet :** CITRAC — Bon de sortie PDR clôturé — {reference}

**Contenu intégral :**

```text
Bonjour,

Le bon de sortie PDR a été clôturé à la guérite.

BON CONCERNÉ
Référence : {reference}
Étape du circuit : clôture enregistrée.

ACTION ATTENDUE
Consultez CITRAC pour retrouver le détail du bon, les articles concernés et les informations de contrôle. Vérifiez la concordance avec les justificatifs et les mouvements lorsque votre rôle le nécessite.

Cet e-mail est un avis de clôture. Il ne remplace pas le bon ni les éléments de traçabilité conservés dans l’application.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 9. Stocks déchets et refonte — Sur génération du bon de sortie

**Code de rubrique :** `DEC_CREATION`

**Déclenchement :** Après enregistrement de la sortie stock déchets

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** Aucune pièce jointe automatique ; détail consultable dans CITRAC.

**Variables :**

- `{details}` : Bloc métier : type de stock, nature, quantité, unité et date de sortie ou d’inventaire.
- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.

**Objet :** CITRAC — Bon déchets / refonte à valider — {reference}

**Contenu intégral :**

```text
Bonjour,

Un bon de sortie de stock déchets / refonte a été généré.

BON CONCERNÉ
Référence : {reference}
{details}

ACTION ATTENDUE
Vérifiez la rubrique de stock, la nature du produit, la quantité, l’unité et les informations du bon dans CITRAC. Poursuivez ensuite la demande de validation selon vos habilitations.

La génération du bon ne vaut pas validation DG ni autorisation de passage déjà contrôlée à la guérite. Aucun PDF du bon n’est joint à cet avis.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 10. Stocks déchets et refonte — Sur validation du bon de sortie par DG

**Code de rubrique :** `DEC_VALIDATION`

**Déclenchement :** Après validation DG

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** Aucune pièce jointe automatique ; détail consultable dans CITRAC.

**Variables :**

- `{details}` : Bloc métier : type de stock, nature, quantité, unité et date de sortie ou d’inventaire.
- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.

**Objet :** CITRAC — Bon déchets / refonte validé par la DG — {reference}

**Contenu intégral :**

```text
Bonjour,

La Direction Générale a validé un bon de sortie de stock déchets / refonte.

BON CONCERNÉ
Référence : {reference}
{details}

ACTION ATTENDUE
Consultez le bon validé, coordonnez l’opération de sortie et poursuivez le contrôle à la guérite selon le circuit du site. Vérifiez notamment la quantité et l’unité avant le traitement opérationnel.

Cet avis confirme la validation DG. Il ne confirme pas encore la clôture à la guérite ; consultez CITRAC pour l’état complet du bon.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 11. Stocks déchets et refonte — Sur clôture du bon de sortie à la guérite

**Code de rubrique :** `DEC_CLOTURE`

**Déclenchement :** Après clôture à la guérite

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** Aucune pièce jointe automatique ; détail consultable dans CITRAC.

**Variables :**

- `{details}` : Bloc métier : type de stock, nature, quantité, unité et date de sortie ou d’inventaire.
- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.

**Objet :** CITRAC — Bon déchets / refonte clôturé — {reference}

**Contenu intégral :**

```text
Bonjour,

Le bon de sortie de stock déchets / refonte a été clôturé à la guérite.

BON CONCERNÉ
Référence : {reference}
{details}

ACTION ATTENDUE
Prenez connaissance de la clôture et vérifiez, selon votre rôle, la concordance des informations de sortie et des justificatifs. Retrouvez le contrôle et la traçabilité dans CITRAC.

Cet avis est produit lors de l’enregistrement de la clôture. Il n’effectue aucune correction automatique du stock ni des justificatifs.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 12. Stocks déchets et refonte — Sur initialisation des stocks

**Code de rubrique :** `DEC_INITIALISATION`

**Déclenchement :** Après initialisation des stocks

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** Aucune pièce jointe automatique ; détail consultable dans CITRAC.

**Variables :**

- `{details}` : Bloc métier : type de stock, nature, quantité, unité et date de sortie ou d’inventaire.
- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.

**Objet :** CITRAC — Initialisation des stocks déchets / refonte — {reference}

**Contenu intégral :**

```text
Bonjour,

Un inventaire physique a été enregistré comme stock de référence pour les déchets / la refonte.

INITIALISATION CONCERNÉE
Rubrique : {reference}
{details}

RÈGLE DE CALCUL
Le stock final est calculé à partir de l’inventaire actif, auquel s’ajoutent les entrées et se retranchent les sorties postérieures à sa date de référence.

ACTION ATTENDUE
Consultez l’initialisation dans CITRAC, vérifiez la quantité comptée, l’unité, la date d’inventaire et les éventuels écarts avec le stock théorique. Signalez toute incohérence avant de poursuivre le suivi des mouvements.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 13. Stocks déchets et refonte — Envoi du rapport PDF du point des stocks

**Code de rubrique :** `DEC_RAPPORT_STOCK`

**Déclenchement :** Chaque jour (détail) et chaque semaine (consolidé)

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** 1 PDF : détail quotidien ou consolidation hebdomadaire selon l’édition.

**Variables :**

- `{format}` : Détail quotidien ou consolidé hebdomadaire.
- `{periode}` : Date, heure et fuseau de l’édition.

**Objet :** CITRAC — Point des stocks déchets / refonte — {periode}

**Contenu intégral :**

```text
Bonjour,

Le point des stocks déchets / refonte est disponible au format PDF en pièce jointe.

ÉDITION
Date et heure d’édition : {periode}
Type de rapport : {format}

CONTENU DU PDF
- Édition quotidienne détaillée : situation par rubrique, nature de produit et unité.
- Édition hebdomadaire consolidée : situation regroupée par rubrique et unité.
- Colonnes de suivi : stock initial, entrées, sorties et stock final.

Seul le PDF correspondant à cette édition est joint. Les kg et les litres sont présentés séparément, sans addition entre unités.

ACTION ATTENDUE
Vérifiez les soldes, les variations et les éventuelles anomalies dans CITRAC. Le rapport donne l’état courant au moment de l’édition, et non uniquement les mouvements de la journée ou de la semaine.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 14. Embarquements — Dossier arrivé à 100 % d’avancement

**Code de rubrique :** `EMB_100`

**Déclenchement :** Après mise à jour — envoi une seule fois

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** Aucune pièce jointe automatique ; détail consultable dans CITRAC.

**Variables :**

- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.

**Objet :** CITRAC — Dossier d’embarquement à 100 % — {reference}

**Contenu intégral :**

```text
Bonjour,

Le dossier d’embarquement ci-dessous a atteint 100 % d’avancement selon les indicateurs de CITRAC.

DOSSIER CONCERNÉ
Référence OT : {reference}
Avancement calculé : 100 %.

SIGNIFICATION DE L’INDICATEUR
Les étapes attendues du dossier sont renseignées et les documents attendus portent une information de transmission. Un dossier sans document attendu ne peut pas atteindre 100 % dans ce calcul.

ACTION ATTENDUE
Consultez le dossier et vérifiez la cohérence des informations ainsi que la conformité des documents avant d’en tirer une conclusion opérationnelle.

Cette campagne de notification est programmée une seule fois par dossier. L’indicateur à 100 % ne constitue pas, à lui seul, une certification de conformité ni une décision de clôture administrative.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```

**Unicité :** une campagne métier par dossier ; un incident SMTP après acceptation peut néanmoins entraîner un doublon de livraison.


## 15. Embarquements — Envoi du rapport PDF hebdomadaire des OT et CV

**Code de rubrique :** `EMB_RAPPORT_HEBDO`

**Déclenchement :** Chaque semaine — consolidé et détaillé

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** 4 PDF : OT détaillé, OT consolidé, CV détaillé et CV consolidé.

**Variables :**

- `{periode}` : Date, heure et fuseau de l’édition.

**Objet :** CITRAC — Rapports hebdomadaires OT et CV — {periode}

**Contenu intégral :**

```text
Bonjour,

Les rapports hebdomadaires des OT et des CV sont disponibles en pièces jointes.

ÉDITION
Date et heure d’édition : {periode}
Périmètre : état courant de l’ensemble des dossiers et CV présents dans la base, y compris les dossiers encore ouverts.

QUATRE PDF JOINTS
1. OT détaillé : références, tonnages, avancements, bookings, dates d’embarquement, remise des documents et références CV.
2. OT consolidé : nombre de dossiers et tonnage regroupés par état d’avancement.
3. CV détaillé : formules, exécutions, rattachements OT, consommations et soldes d’apurement.
4. CV consolidé : volumes accordés, octroyés et consommés, solde d’apurement et solde restant à octroyer.

ACTION ATTENDUE
Vérifiez les retards, les rattachements et les anomalies signalées. Distinguez le solde d’apurement du solde à octroyer et corrigez les incohérences dans CITRAC.

Ces états sont une photographie de la base à l’édition, pas un historique limité aux opérations de la semaine.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 16. Réunions — Envoi Invitation Réunion

**Code de rubrique :** `REU_INVITATION`

**Déclenchement :** Après création

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** Aucune pièce jointe automatique ; détail consultable dans CITRAC.

**Variables :**

- `{debut}` : Date et heure de début de la réunion.
- `{fin}` : Date et heure de fin prévue, ou « Non renseignée ».
- `{lieu}` : Lieu de la réunion, ou « Non renseigné ».
- `{objet}` : Objet de la réunion, ou « Non renseigné ».
- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.

**Objet :** CITRAC — Invitation à la réunion — {reference}

**Contenu intégral :**

```text
Bonjour,

Vous êtes invité(e) à participer à la réunion suivante, nouvellement créée dans CITRAC.

INFORMATIONS PRATIQUES
Réunion : {reference}
Objet / ordre du jour renseigné : {objet}
Début : {debut}
Fin prévue : {fin}
Lieu : {lieu}

PRÉPARATION ATTENDUE
Prenez connaissance de l’objet, vérifiez votre disponibilité et préparez les informations utiles à votre participation. Consultez la réunion dans CITRAC pour retrouver ses informations à jour.

Si une information pratique n’est pas renseignée, vérifiez-la dans l’application ou rapprochez-vous de l’organisateur. Cet avis ne confirme pas automatiquement votre présence et ne contient aucun code d’accès public.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```


## 17. Réunions — Partage du compte rendu

**Code de rubrique :** `REU_COMPTE_RENDU`

**Déclenchement :** Après clôture de la réunion

**Destinataires :** utilisateurs sélectionnés et éligibles dans cette rubrique.

**Pièces jointes :** 1 PDF : compte rendu de la réunion. Si le fichier manque, le message reste en attente.

**Variables :**

- `{debut}` : Date et heure de début de la réunion.
- `{lieu}` : Lieu de la réunion, ou « Non renseigné ».
- `{reference}` : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.

**Objet :** CITRAC — Compte rendu de réunion — {reference}

**Contenu intégral :**

```text
Bonjour,

La réunion ci-dessous est clôturée. Son compte rendu PDF vous est partagé en pièce jointe.

RÉUNION CONCERNÉE
Titre : {reference}
Date et heure de début : {debut}
Lieu : {lieu}

DOCUMENT JOINT
Compte-rendu-reunion.pdf

ACTION ATTENDUE
Lisez le compte rendu pour prendre connaissance des décisions, des actions à mener et des échéances qui y figurent. Assurez le suivi des actions qui vous concernent et rapprochez-vous de l’organisateur si des précisions sont nécessaires.

Le compte rendu joint fait référence pour le contenu des échanges : cet e-mail ne reprend pas automatiquement les décisions et ne crée pas de tâches de suivi. Consultez CITRAC pour retrouver la réunion et le document.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.
```

**Disponibilité du document :** le PDF est lu lors de l’envoi. S’il manque ou si la réunion est rouverte, le message attend une nouvelle tentative. Le partage automatique aux utilisateurs sélectionnés est distinct de l’envoi manuel aux participants.

## Présentation de la page — V91.1

- En-têtes de tableaux gris clair, texte gris anthracite et bordure grise.
- Pastilles Choices bleues, texte blanc ; options disponibles bleu clair et survol bleu.
- Titre principal plus grand et gras, avec un repère bleu ; titres de sections renforcés.
- Mise en page responsive conservée.
