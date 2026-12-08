# Modèles de contenu e-mail — V91

Les variables entre accolades sont remplacées par les données métier. Les messages sont envoyés individuellement, en texte brut. Aucun jeton public ni secret n’est inclus. Les mêmes modèles sont consultables dans la page de programmation.

## DA_CREATION

**Objet :** CITRAC — Nouvelle demande d’achats — {reference}

Bonjour,

Une nouvelle demande d’achats a été enregistrée.
Référence : {reference}
Merci de consulter son détail et de poursuivre le circuit de traitement dans CITRAC.

Cordialement,

CITRAC — GMAO

---

## DA_RECEPTION

**Objet :** CITRAC — Réception DA — {reference}

Bonjour,

Une demande d’achats est disponible pour réception et traitement selon le déclenchement configuré.
Référence : {reference}
Merci de vérifier les articles demandés dans CITRAC.

Cordialement,

CITRAC — GMAO

---

## DA_VALIDATION

**Objet :** CITRAC — Demande d’achats validée par la DG — {reference}

Bonjour,

La Direction Générale a validé la demande d’achats {reference}.
Merci de poursuivre les opérations autorisées dans CITRAC.

Cordialement,

CITRAC — GMAO

---

## PDR_ALERTE

**Objet :** CITRAC — Alerte stock PDR — {reference}

Bonjour,

Le stock de cet article est positif et inférieur ou égal au seuil d’alerte.
Article : {reference}
Stock calculé : {stock}
Seuil : {seuil}
Date du calcul : {date}
Merci de vérifier les besoins de réapprovisionnement.

Cordialement,

CITRAC — GMAO

---

## PDR_RUPTURE

**Objet :** CITRAC — Rupture stock PDR — {reference}

Bonjour,

Le stock de cet article est nul ou négatif.
Article : {reference}
Stock calculé : {stock}
Seuil : {seuil}
Date du calcul : {date}
Merci de vérifier les mouvements et d’engager les actions nécessaires.

Cordialement,

CITRAC — GMAO

---

## BS_CREATION

**Objet :** CITRAC — Bon de sortie PDR à valider — {reference}

Bonjour,

Le bon de sortie PDR {reference} a été généré.
Il est disponible dans CITRAC pour consultation et validation selon vos habilitations.

Cordialement,

CITRAC — GMAO

---

## BS_VALIDATION

**Objet :** CITRAC — Bon de sortie PDR validé par la DG — {reference}

Bonjour,

La Direction Générale a validé le bon de sortie PDR {reference}.
Merci de poursuivre le circuit de sortie et le contrôle à la guérite.

Cordialement,

CITRAC — GMAO

---

## BS_CLOTURE

**Objet :** CITRAC — Bon de sortie PDR clôturé — {reference}

Bonjour,

Le bon de sortie PDR {reference} a été clôturé à la guérite.
Consultez CITRAC pour retrouver la traçabilité de la sortie.

Cordialement,

CITRAC — GMAO

---

## DEC_CREATION

**Objet :** CITRAC — Bon déchets / refonte à valider — {reference}

Bonjour,

Un bon de sortie de stock déchets / refonte a été généré.
Référence : {reference}
{details}
Il est disponible pour validation selon vos habilitations.

Cordialement,

CITRAC — GMAO

---

## DEC_VALIDATION

**Objet :** CITRAC — Bon déchets / refonte validé par la DG — {reference}

Bonjour,

La Direction Générale a validé le bon de sortie {reference}.
{details}
Merci de poursuivre le circuit de sortie et le contrôle à la guérite.

Cordialement,

CITRAC — GMAO

---

## DEC_CLOTURE

**Objet :** CITRAC — Bon déchets / refonte clôturé — {reference}

Bonjour,

Le bon de sortie {reference} a été clôturé à la guérite.
{details}
Consultez CITRAC pour la traçabilité complète.

Cordialement,

CITRAC — GMAO

---

## DEC_INITIALISATION

**Objet :** CITRAC — Initialisation des stocks déchets / refonte — {reference}

Bonjour,

Un inventaire physique a été enregistré comme stock de référence.
{details}
Les mouvements postérieurs à cet inventaire servent au calcul du stock final. Merci de vérifier les écarts dans CITRAC.

Cordialement,

CITRAC — GMAO

---

## DEC_RAPPORT_STOCK

**Objet :** CITRAC — Point des stocks déchets / refonte — {periode}

Bonjour,

Vous trouverez en pièce jointe le point des stocks déchets / refonte.
Édition : {periode}
Format : {format}
Les quantités en kg et en litres sont présentées séparément.
Merci de vérifier les soldes et les mouvements dans CITRAC.

Cordialement,

CITRAC — GMAO

---

## EMB_100

**Objet :** CITRAC — Dossier d’embarquement à 100 % — {reference}

Bonjour,

Le dossier d’embarquement {reference} a atteint 100 % d’avancement.
Toutes les étapes attendues et les transmissions documentaires sont renseignées.
Cette notification métier est programmée une seule fois par dossier. Elle ne remplace pas un contrôle de conformité.

Cordialement,

CITRAC — GMAO

---

## EMB_RAPPORT_HEBDO

**Objet :** CITRAC — Rapports hebdomadaires OT et CV — {periode}

Bonjour,

Vous trouverez en pièces jointes les états détaillés et consolidés des OT et des CV.
Édition : {periode}
Ces états donnent une photographie de la base à la date d’édition, y compris les dossiers encore ouverts.
Merci de vérifier les avancements, consommations et soldes.

Cordialement,

CITRAC — GMAO

---

## REU_INVITATION

**Objet :** CITRAC — Invitation à la réunion — {reference}

Bonjour,

Vous êtes invité(e) à la réunion « {reference} ».
Objet : {objet}
Début : {debut}
Fin : {fin}
Lieu : {lieu}
Merci de consulter la réunion dans CITRAC et de prendre vos dispositions pour y participer.

Cordialement,

CITRAC — GMAO

---

## REU_COMPTE_RENDU

**Objet :** CITRAC — Compte rendu de réunion — {reference}

Bonjour,

La réunion « {reference} » est clôturée.
Date de réunion : {debut}
Lieu : {lieu}
Vous trouverez son compte rendu PDF en pièce jointe.
Merci de prendre connaissance des décisions et des actions qui vous concernent.

Cordialement,

CITRAC — GMAO

---
