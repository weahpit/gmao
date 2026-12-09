<?php
declare(strict_types=1);
namespace App\Service\Notifications;

/** Domaine fixe, aucun jeton ni URL fournie par le message. */
final class LiensEmailsNotifications
{
    public const ORIGINE = 'https://gmao.ndiasoft.com';
    public const DESTINATIONS = [
        'DG_JOURNAL'=>'citrac_rapport_dg',
        'DA_CREATION'=>'da_mes_demandes', 'DA_RECEPTION'=>'da_magasin', 'DA_VALIDATION'=>'da_mes_demandes',
        'PDR_ALERTE'=>'app_inventaires', 'PDR_RUPTURE'=>'app_inventaires',
        'BS_CREATION'=>'app_bons_a_signer', 'BS_VALIDATION'=>'app_magasin_bons_valides', 'BS_CLOTURE'=>'app_magasin_bons_valides',
        'DEC_CREATION'=>'app_sorties_stock', 'DEC_VALIDATION'=>'app_bons_stock_signes', 'DEC_CLOTURE'=>'app_bons_stock_signes',
        'DEC_INITIALISATION'=>'app_stock_initialisation', 'DEC_RAPPORT_STOCK'=>'app_saisies_stock',
        'EMB_100'=>'embarquements_index', 'EMB_RAPPORT_HEBDO'=>'logistique_apurement_cv',
        'REU_INVITATION'=>'app_admin_reunions', 'REU_COMPTE_RENDU'=>'app_admin_reunions',
    ];
    public static function url(string $code): string
    {
        if (!isset(self::DESTINATIONS[$code])) throw new \InvalidArgumentException('Rubrique inconnue.');
        return self::ORIGINE.'/notifications/consulter/'.rawurlencode($code);
    }
    public static function texte(string $code, string $contenu): string
    {
        return rtrim($contenu)."\n\nConsulter dans CITRAC : ".self::url($code)."\nConnexion obligatoire ; accès selon vos habilitations. Aucune action métier n’est exécutée par ce lien.";
    }
}
