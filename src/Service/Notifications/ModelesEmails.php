<?php
declare(strict_types=1);
namespace App\Service\Notifications;

/** Modèles uniques : aperçu de la page, test et envois métier. */
final class ModelesEmails
{
    public const MODELES = [
        'DA_CREATION' => ['sujet'=>'CITRAC — Nouvelle demande d’achats — {reference}','contenu'=>'Bonjour,

Une nouvelle demande d’achats a été enregistrée.
Référence : {reference}
Merci de consulter son détail et de poursuivre le circuit de traitement dans CITRAC.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'DA_RECEPTION' => ['sujet'=>'CITRAC — Réception DA — {reference}','contenu'=>'Bonjour,

Une demande d’achats est disponible pour réception et traitement selon le déclenchement configuré.
Référence : {reference}
Merci de vérifier les articles demandés dans CITRAC.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'DA_VALIDATION' => ['sujet'=>'CITRAC — Demande d’achats validée par la DG — {reference}','contenu'=>'Bonjour,

La Direction Générale a validé la demande d’achats {reference}.
Merci de poursuivre les opérations autorisées dans CITRAC.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'PDR_ALERTE' => ['sujet'=>'CITRAC — Alerte stock PDR — {reference}','contenu'=>'Bonjour,

Le stock de cet article est positif et inférieur ou égal au seuil d’alerte.
Article : {reference}
Stock calculé : {stock}
Seuil : {seuil}
Date du calcul : {date}
Merci de vérifier les besoins de réapprovisionnement.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'PDR_RUPTURE' => ['sujet'=>'CITRAC — Rupture stock PDR — {reference}','contenu'=>'Bonjour,

Le stock de cet article est nul ou négatif.
Article : {reference}
Stock calculé : {stock}
Seuil : {seuil}
Date du calcul : {date}
Merci de vérifier les mouvements et d’engager les actions nécessaires.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'BS_CREATION' => ['sujet'=>'CITRAC — Bon de sortie PDR à valider — {reference}','contenu'=>'Bonjour,

Le bon de sortie PDR {reference} a été généré.
Il est disponible dans CITRAC pour consultation et validation selon vos habilitations.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'BS_VALIDATION' => ['sujet'=>'CITRAC — Bon de sortie PDR validé par la DG — {reference}','contenu'=>'Bonjour,

La Direction Générale a validé le bon de sortie PDR {reference}.
Merci de poursuivre le circuit de sortie et le contrôle à la guérite.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'BS_CLOTURE' => ['sujet'=>'CITRAC — Bon de sortie PDR clôturé — {reference}','contenu'=>'Bonjour,

Le bon de sortie PDR {reference} a été clôturé à la guérite.
Consultez CITRAC pour retrouver la traçabilité de la sortie.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'DEC_CREATION' => ['sujet'=>'CITRAC — Bon déchets / refonte à valider — {reference}','contenu'=>'Bonjour,

Un bon de sortie de stock déchets / refonte a été généré.
Référence : {reference}
{details}
Il est disponible pour validation selon vos habilitations.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'DEC_VALIDATION' => ['sujet'=>'CITRAC — Bon déchets / refonte validé par la DG — {reference}','contenu'=>'Bonjour,

La Direction Générale a validé le bon de sortie {reference}.
{details}
Merci de poursuivre le circuit de sortie et le contrôle à la guérite.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'DEC_CLOTURE' => ['sujet'=>'CITRAC — Bon déchets / refonte clôturé — {reference}','contenu'=>'Bonjour,

Le bon de sortie {reference} a été clôturé à la guérite.
{details}
Consultez CITRAC pour la traçabilité complète.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'DEC_INITIALISATION' => ['sujet'=>'CITRAC — Initialisation des stocks déchets / refonte — {reference}','contenu'=>'Bonjour,

Un inventaire physique a été enregistré comme stock de référence.
{details}
Les mouvements postérieurs à cet inventaire servent au calcul du stock final. Merci de vérifier les écarts dans CITRAC.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'DEC_RAPPORT_STOCK' => ['sujet'=>'CITRAC — Point des stocks déchets / refonte — {periode}','contenu'=>'Bonjour,

Vous trouverez en pièce jointe le point des stocks déchets / refonte.
Édition : {periode}
Format : {format}
Les quantités en kg et en litres sont présentées séparément.
Merci de vérifier les soldes et les mouvements dans CITRAC.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'EMB_100' => ['sujet'=>'CITRAC — Dossier d’embarquement à 100 % — {reference}','contenu'=>'Bonjour,

Le dossier d’embarquement {reference} a atteint 100 % d’avancement.
Toutes les étapes attendues et les transmissions documentaires sont renseignées.
Cette notification métier est programmée une seule fois par dossier. Elle ne remplace pas un contrôle de conformité.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'EMB_RAPPORT_HEBDO' => ['sujet'=>'CITRAC — Rapports hebdomadaires OT et CV — {periode}','contenu'=>'Bonjour,

Vous trouverez en pièces jointes les états détaillés et consolidés des OT et des CV.
Édition : {periode}
Ces états donnent une photographie de la base à la date d’édition, y compris les dossiers encore ouverts.
Merci de vérifier les avancements, consommations et soldes.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'REU_INVITATION' => ['sujet'=>'CITRAC — Invitation à la réunion — {reference}','contenu'=>'Bonjour,

Vous êtes invité(e) à la réunion « {reference} ».
Objet : {objet}
Début : {debut}
Fin : {fin}
Lieu : {lieu}
Merci de consulter la réunion dans CITRAC et de prendre vos dispositions pour y participer.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
        'REU_COMPTE_RENDU' => ['sujet'=>'CITRAC — Compte rendu de réunion — {reference}','contenu'=>'Bonjour,

La réunion « {reference} » est clôturée.
Date de réunion : {debut}
Lieu : {lieu}
Vous trouverez son compte rendu PDF en pièce jointe.
Merci de prendre connaissance des décisions et des actions qui vous concernent.

Cordialement,
CITRAC — GMAO
Message automatique. Consultez votre application avec votre compte habituel.'],
    ];

    /** Remplace uniquement les variables prévues par le modèle. */
    public static function rendre(string $code, array $valeurs = []): array
    {
        if (!isset(self::MODELES[$code])) {
            throw new \InvalidArgumentException('Modèle inconnu.');
        }
        $remplacements = [];
        foreach ($valeurs as $cle => $valeur) {
            $remplacements['{' . $cle . '}'] = (string) $valeur;
        }
        $modele = self::MODELES[$code];

        return [
            'sujet' => strtr($modele['sujet'], $remplacements),
            'contenu' => strtr($modele['contenu'], $remplacements),
        ];
    }
}
