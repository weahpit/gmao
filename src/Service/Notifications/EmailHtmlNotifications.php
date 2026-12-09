<?php
declare(strict_types=1);
namespace App\Service\Notifications;
use Twig\Environment;

/** HTML sans contenu actif ; les valeurs métier sont échappées par Twig. */
final class EmailHtmlNotifications
{
    public function __construct(private Environment $twig) {}
    public function rendre(string $code,string $sujet,string $contenu): string
    {
        $d=$code==='DG_JOURNAL'?['module'=>'Direction générale','libelle'=>'Rapport journalier des activités']: (CatalogueNotifications::RUBRIQUES[$code]??['module'=>'Notifications','libelle'=>'Information CITRAC']);
        return $this->twig->render('emails/notifications/message.html.twig',[
            'lien'=>LiensEmailsNotifications::url($code),'logo'=>LiensEmailsNotifications::ORIGINE.'/images/CITRAC.png',
            'module'=>$d['module'],'rubrique'=>$d['libelle'],'sujet'=>$sujet,
            'paragraphes'=>preg_split('/\n\s*\n/u',trim($contenu))?:[],
            'pieces'=>ModelesEmails::DETAILS[$code]['pieces']??'Consultez le détail du message.',
        ]);
    }
}
