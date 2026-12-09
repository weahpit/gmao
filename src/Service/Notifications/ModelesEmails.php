<?php
declare(strict_types=1);
namespace App\Service\Notifications;

/** Modèles uniques : aperçu de la page, test et envois métier. */
final class ModelesEmails
{
    public const MODELES = [
        'DA_CREATION' => ['sujet'=>'CITRAC — Nouvelle demande d’achats — {reference}','contenu'=>'Bonjour,

Une nouvelle demande d’achats vient d’être enregistrée dans CITRAC.

DEMANDE CONCERNÉE
Référence : {reference}
Étape du circuit : création / enregistrement initial.

ACTION ATTENDUE
Consultez la demande pour vérifier les articles, les quantités et les informations nécessaires à son traitement. Poursuivez ensuite le circuit prévu selon vos habilitations.

Cet avis signale la création de la demande ; il ne constitue ni une validation de la DG ni une confirmation de livraison des articles.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'DA_RECEPTION' => ['sujet'=>'CITRAC — Réception DA — {reference}','contenu'=>'Bonjour,

Une demande d’achats est disponible pour prise en compte selon le moment de notification choisi dans la programmation.

DEMANDE CONCERNÉE
Référence : {reference}
Événement déclencheur : {action}

ACTION ATTENDUE
Consultez la demande dans CITRAC, vérifiez son état ainsi que les articles demandés, puis poursuivez le traitement qui vous incombe.

La rubrique « Réception DA » correspond ici à la notification de disponibilité de la demande après son enregistrement ou sa validation DG. Elle ne confirme pas une réception physique de marchandises.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'DA_VALIDATION' => ['sujet'=>'CITRAC — Demande d’achats validée par la DG — {reference}','contenu'=>'Bonjour,

La Direction Générale a validé la demande d’achats indiquée ci-dessous.

DEMANDE CONCERNÉE
Référence : {reference}
Étape du circuit : validation DG enregistrée.

ACTION ATTENDUE
Consultez la demande validée dans CITRAC et engagez la suite du traitement autorisé : préparation des achats, suivi ou coordination avec les services concernés, selon votre rôle.

La validation de la demande ne vaut pas confirmation d’une commande fournisseur, d’un paiement ou d’une livraison.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'PDR_ALERTE' => ['sujet'=>'CITRAC — Alerte stock PDR — {reference}','contenu'=>'Bonjour,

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

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'PDR_RUPTURE' => ['sujet'=>'CITRAC — Rupture stock PDR — {reference}','contenu'=>'Bonjour,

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

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'BS_CREATION' => ['sujet'=>'CITRAC — Bon de sortie PDR à valider — {reference}','contenu'=>'Bonjour,

Un bon de sortie de pièces de rechange a été généré dans CITRAC.

BON CONCERNÉ
Référence : {reference}
Étape signalée : génération du bon de sortie PDR.

ACTION ATTENDUE
Consultez le bon pour vérifier les articles, les quantités et les informations de sortie. Les personnes habilitées peuvent ensuite poursuivre sa validation selon le circuit en vigueur.

La génération du bon ne signifie pas que la DG l’a validé ou que le contrôle à la guérite a été effectué. Le bon est consultable dans l’application ; aucun PDF n’est joint à cet avis.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'BS_VALIDATION' => ['sujet'=>'CITRAC — Bon de sortie PDR validé par la DG — {reference}','contenu'=>'Bonjour,

La Direction Générale a validé le bon de sortie PDR ci-dessous.

BON CONCERNÉ
Référence : {reference}
Étape du circuit : validation DG enregistrée.

ACTION ATTENDUE
Consultez le bon validé, coordonnez la préparation de la sortie et poursuivez le contrôle à la guérite conformément aux habilitations et aux procédures du site.

Cet avis confirme la validation, pas la clôture du bon ni le passage effectif à la guérite. La traçabilité complète reste disponible dans CITRAC.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'BS_CLOTURE' => ['sujet'=>'CITRAC — Bon de sortie PDR clôturé — {reference}','contenu'=>'Bonjour,

Le bon de sortie PDR a été clôturé à la guérite.

BON CONCERNÉ
Référence : {reference}
Étape du circuit : clôture enregistrée.

ACTION ATTENDUE
Consultez CITRAC pour retrouver le détail du bon, les articles concernés et les informations de contrôle. Vérifiez la concordance avec les justificatifs et les mouvements lorsque votre rôle le nécessite.

Cet e-mail est un avis de clôture. Il ne remplace pas le bon ni les éléments de traçabilité conservés dans l’application.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'DEC_CREATION' => ['sujet'=>'CITRAC — Bon déchets / refonte à valider — {reference}','contenu'=>'Bonjour,

Un bon de sortie de stock déchets / refonte a été généré.

BON CONCERNÉ
Référence : {reference}
{details}

ACTION ATTENDUE
Vérifiez la rubrique de stock, la nature du produit, la quantité, l’unité et les informations du bon dans CITRAC. Poursuivez ensuite la demande de validation selon vos habilitations.

La génération du bon ne vaut pas validation DG ni autorisation de passage déjà contrôlée à la guérite. Aucun PDF du bon n’est joint à cet avis.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'DEC_VALIDATION' => ['sujet'=>'CITRAC — Bon déchets / refonte validé par la DG — {reference}','contenu'=>'Bonjour,

La Direction Générale a validé un bon de sortie de stock déchets / refonte.

BON CONCERNÉ
Référence : {reference}
{details}

ACTION ATTENDUE
Consultez le bon validé, coordonnez l’opération de sortie et poursuivez le contrôle à la guérite selon le circuit du site. Vérifiez notamment la quantité et l’unité avant le traitement opérationnel.

Cet avis confirme la validation DG. Il ne confirme pas encore la clôture à la guérite ; consultez CITRAC pour l’état complet du bon.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'DEC_CLOTURE' => ['sujet'=>'CITRAC — Bon déchets / refonte clôturé — {reference}','contenu'=>'Bonjour,

Le bon de sortie de stock déchets / refonte a été clôturé à la guérite.

BON CONCERNÉ
Référence : {reference}
{details}

ACTION ATTENDUE
Prenez connaissance de la clôture et vérifiez, selon votre rôle, la concordance des informations de sortie et des justificatifs. Retrouvez le contrôle et la traçabilité dans CITRAC.

Cet avis est produit lors de l’enregistrement de la clôture. Il n’effectue aucune correction automatique du stock ni des justificatifs.

Cordialement,
CITRAC — GMAO

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'DEC_INITIALISATION' => ['sujet'=>'CITRAC — Initialisation des stocks déchets / refonte — {reference}','contenu'=>'Bonjour,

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

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'DEC_RAPPORT_STOCK' => ['sujet'=>'CITRAC — Point des stocks déchets / refonte — {periode}','contenu'=>'Bonjour,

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

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'EMB_100' => ['sujet'=>'CITRAC — Dossier d’embarquement à 100 % — {reference}','contenu'=>'Bonjour,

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

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'EMB_RAPPORT_HEBDO' => ['sujet'=>'CITRAC — Rapports hebdomadaires OT et CV — {periode}','contenu'=>'Bonjour,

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

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'REU_INVITATION' => ['sujet'=>'CITRAC — Invitation à la réunion — {reference}','contenu'=>'Bonjour,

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

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
        'REU_COMPTE_RENDU' => ['sujet'=>'CITRAC — Compte rendu de réunion — {reference}','contenu'=>'Bonjour,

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

Message automatique. Pour consulter les informations à jour ou effectuer une action, connectez-vous à CITRAC avec votre compte habituel.'],
    ];

    public const DETAILS = [
        'DA_CREATION' => ['objectif'=>'Une nouvelle demande d’achats vient d’être enregistrée dans CITRAC.','pieces'=>'Aucune pièce jointe automatique ; détail consultable dans CITRAC.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.'],
        'DA_RECEPTION' => ['objectif'=>'Une demande d’achats est disponible pour prise en compte selon le moment de notification choisi dans la programmation.','pieces'=>'Aucune pièce jointe automatique ; détail consultable dans CITRAC.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {action} : Événement de réception DA : après enregistrement ou après validation DG. ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.'],
        'DA_VALIDATION' => ['objectif'=>'La Direction Générale a validé la demande d’achats indiquée ci-dessous.','pieces'=>'Aucune pièce jointe automatique ; détail consultable dans CITRAC.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.'],
        'PDR_ALERTE' => ['objectif'=>'Une mise à jour des mouvements a placé ou maintenu cet article en alerte de stock : le solde calculé est positif, mais inférieur ou égal au seuil renseigné.','pieces'=>'Aucune pièce jointe automatique ; détail consultable dans CITRAC.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {date} : Date du calcul de stock PDR. ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique. ; {seuil} : Seuil renseigné sur l’article PDR, ou indication de son absence. ; {stock} : Solde calculé de l’article PDR.'],
        'PDR_RUPTURE' => ['objectif'=>'Une mise à jour des mouvements fait apparaître un stock nul ou négatif pour cet article.','pieces'=>'Aucune pièce jointe automatique ; détail consultable dans CITRAC.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {date} : Date du calcul de stock PDR. ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique. ; {seuil} : Seuil renseigné sur l’article PDR, ou indication de son absence. ; {stock} : Solde calculé de l’article PDR.'],
        'BS_CREATION' => ['objectif'=>'Un bon de sortie de pièces de rechange a été généré dans CITRAC.','pieces'=>'Aucune pièce jointe automatique ; détail consultable dans CITRAC.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.'],
        'BS_VALIDATION' => ['objectif'=>'La Direction Générale a validé le bon de sortie PDR ci-dessous.','pieces'=>'Aucune pièce jointe automatique ; détail consultable dans CITRAC.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.'],
        'BS_CLOTURE' => ['objectif'=>'Le bon de sortie PDR a été clôturé à la guérite.','pieces'=>'Aucune pièce jointe automatique ; détail consultable dans CITRAC.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.'],
        'DEC_CREATION' => ['objectif'=>'Un bon de sortie de stock déchets / refonte a été généré.','pieces'=>'Aucune pièce jointe automatique ; détail consultable dans CITRAC.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {details} : Bloc métier : type de stock, nature, quantité, unité et date de sortie ou d’inventaire. ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.'],
        'DEC_VALIDATION' => ['objectif'=>'La Direction Générale a validé un bon de sortie de stock déchets / refonte.','pieces'=>'Aucune pièce jointe automatique ; détail consultable dans CITRAC.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {details} : Bloc métier : type de stock, nature, quantité, unité et date de sortie ou d’inventaire. ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.'],
        'DEC_CLOTURE' => ['objectif'=>'Le bon de sortie de stock déchets / refonte a été clôturé à la guérite.','pieces'=>'Aucune pièce jointe automatique ; détail consultable dans CITRAC.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {details} : Bloc métier : type de stock, nature, quantité, unité et date de sortie ou d’inventaire. ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.'],
        'DEC_INITIALISATION' => ['objectif'=>'Un inventaire physique a été enregistré comme stock de référence pour les déchets / la refonte.','pieces'=>'Aucune pièce jointe automatique ; détail consultable dans CITRAC.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {details} : Bloc métier : type de stock, nature, quantité, unité et date de sortie ou d’inventaire. ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.'],
        'DEC_RAPPORT_STOCK' => ['objectif'=>'Le point des stocks déchets / refonte est disponible au format PDF en pièce jointe.','pieces'=>'1 PDF : détail quotidien ou consolidation hebdomadaire selon l’édition.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {format} : Détail quotidien ou consolidé hebdomadaire. ; {periode} : Date, heure et fuseau de l’édition.'],
        'EMB_100' => ['objectif'=>'Le dossier d’embarquement ci-dessous a atteint 100 % d’avancement selon les indicateurs de CITRAC.','pieces'=>'Aucune pièce jointe automatique ; détail consultable dans CITRAC.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.'],
        'EMB_RAPPORT_HEBDO' => ['objectif'=>'Les rapports hebdomadaires des OT et des CV sont disponibles en pièces jointes.','pieces'=>'4 PDF : OT détaillé, OT consolidé, CV détaillé et CV consolidé.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {periode} : Date, heure et fuseau de l’édition.'],
        'REU_INVITATION' => ['objectif'=>'Vous êtes invité(e) à participer à la réunion suivante, nouvellement créée dans CITRAC.','pieces'=>'Aucune pièce jointe automatique ; détail consultable dans CITRAC.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {debut} : Date et heure de début de la réunion. ; {fin} : Date et heure de fin prévue, ou « Non renseignée ». ; {lieu} : Lieu de la réunion, ou « Non renseigné ». ; {objet} : Objet de la réunion, ou « Non renseigné ». ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.'],
        'REU_COMPTE_RENDU' => ['objectif'=>'La réunion ci-dessous est clôturée. Son compte rendu PDF vous est partagé en pièce jointe.','pieces'=>'1 PDF : compte rendu de la réunion. Si le fichier manque, le message reste en attente.','variables'=>'{details_objet} : Informations et lignes métier figées au déclenchement de la notification (hors secrets et documents privés). ; {debut} : Date et heure de début de la réunion. ; {lieu} : Lieu de la réunion, ou « Non renseigné ». ; {reference} : Référence de la DA, du bon, de l’OT ou titre de la réunion ; pour une initialisation, libellé de rubrique.'],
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

        $contenu = strtr($modele['contenu'], $remplacements);
        if (isset($valeurs['details_objet']) && trim((string)$valeurs['details_objet']) !== '') {
            $bloc="DÉTAIL DE L’OBJET AU MOMENT DE LA NOTIFICATION\n".(string)$valeurs['details_objet']."\n\n";
            $position=strpos($contenu,'ACTION ATTENDUE');
            if($position===false)$position=strpos($contenu,'PRÉPARATION ATTENDUE');
            $contenu=$position===false?$contenu."\n\n".$bloc:substr($contenu,0,$position).$bloc.substr($contenu,$position);
        }
        return [
            'sujet'  => strtr($modele['sujet'], $remplacements),
            'contenu' => $contenu,
        ];
    }
}
