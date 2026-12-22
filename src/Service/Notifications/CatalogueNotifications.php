<?php

declare(strict_types=1);
namespace App\Service\Notifications;

final class CatalogueNotifications
{
    public const RUBRIQUES = [
        'DA_CREATION' => ['module'=>'Demandes d’achats','libelle'=>'Création de la demande d’achats','declenchement'=>'Après enregistrement de la demande','moment'=>null],
        'DA_RECEPTION' => ['module'=>'Demandes d’achats','libelle'=>'Réception DA','declenchement'=>'Après enregistrement DA ou après validation DG','moment'=>'ENREGISTREMENT'],
        'DA_VALIDATION' => ['module'=>'Demandes d’achats','libelle'=>'Validation DA','declenchement'=>'Après validation DG','moment'=>null],
        'PDR_ALERTE' => ['module'=>'Stocks PDR','libelle'=>'Sur alertes stock','declenchement'=>'Après mise à jour des entrées / sorties','moment'=>null],
        'PDR_RUPTURE' => ['module'=>'Stocks PDR','libelle'=>'Sur rupture stock','declenchement'=>'Après mise à jour des entrées / sorties','moment'=>null],
        'BS_CREATION' => ['module'=>'Stocks PDR','libelle'=>'Sur génération du bon de sortie','declenchement'=>'Après enregistrement de la sortie PDR','moment'=>null],
        'BS_VALIDATION' => ['module'=>'Stocks PDR','libelle'=>'Sur validation du bon de sortie par DG','declenchement'=>'Après validation DG','moment'=>null],
        'BS_CLOTURE' => ['module'=>'Stocks PDR','libelle'=>'Sur clôture du bon de sortie à la guérite','declenchement'=>'Après clôture à la guérite','moment'=>null],
        'DEC_CREATION' => ['module'=>'Stocks déchets et refonte','libelle'=>'Sur génération du bon de sortie','declenchement'=>'Après enregistrement de la sortie stock déchets','moment'=>null],
        'DEC_VALIDATION' => ['module'=>'Stocks déchets et refonte','libelle'=>'Sur validation du bon de sortie par DG','declenchement'=>'Après validation DG','moment'=>null],
        'DEC_CLOTURE' => ['module'=>'Stocks déchets et refonte','libelle'=>'Sur clôture du bon de sortie à la guérite','declenchement'=>'Après clôture à la guérite','moment'=>null],
        'DEC_INITIALISATION' => ['module'=>'Stocks déchets et refonte','libelle'=>'Sur initialisation des stocks','declenchement'=>'Après initialisation des stocks','moment'=>null],
        'DEC_RAPPORT_STOCK' => ['module'=>'Stocks déchets et refonte','libelle'=>'Envoi du rapport PDF du point des stocks','declenchement'=>'Chaque jour (détail) et chaque semaine (consolidé)','moment'=>null],
        'EMB_100' => ['module'=>'Embarquements','libelle'=>'Dossier arrivé à 100 % d’avancement','declenchement'=>'Après mise à jour — envoi une seule fois','moment'=>null],
        'EMB_RAPPORT_HEBDO' => ['module'=>'Embarquements','libelle'=>'Envoi du rapport PDF hebdomadaire des OT et CV','declenchement'=>'Chaque semaine — consolidé et détaillé','moment'=>null],
        'REU_INVITATION' => ['module'=>'Réunions','libelle'=>'Envoi Invitation Réunion','declenchement'=>'Après création','moment'=>null],
        'REU_COMPTE_RENDU' => ['module'=>'Réunions','libelle'=>'Partage du compte rendu','declenchement'=>'Après clôture de la réunion','moment'=>null],
        'GM_DEMANDE_MAINTENANCE' => ['module'=>'Maintenance GMAO','libelle'=>'Demandes d’intervention','declenchement'=>'À chaque création, ouverture et étape de suivi','moment'=>null],
    ];
    public static function dechets(?string $rubrique): bool
    {
        $v=str_replace(['é','è','ê'], 'e', mb_strtolower(trim((string)$rubrique)));
        return str_contains($v,'dechet') || str_contains($v,'refonte');
    }
    public static function momentValide(string $code, ?string $moment): bool
    {
        return $code === 'DA_RECEPTION' ? in_array($moment,['ENREGISTREMENT','VALIDATION_DG'],true) : $moment === null;
    }
    /** Rupture et alerte exclusives : stock nul/négatif = rupture ; stock positif <= seuil = alerte. */
    public static function stock(float $quantite, ?int $seuil): ?string
    {
        if(!is_finite($quantite))return null;
        if($quantite<=0)return 'PDR_RUPTURE';
        return $seuil!==null && $seuil>=0 && $quantite<=$seuil ? 'PDR_ALERTE' : null;
    }
}
