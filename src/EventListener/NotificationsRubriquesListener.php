<?php

declare(strict_types=1);
namespace App\EventListener;

use App\Entity\{DemandeAchat,BonSortie,MouvementEquipement,Equipement};
use App\Entity\Notification\MailNotification;
use App\Service\Notifications\{ProgrammationNotifications,CatalogueNotifications};
use App\Service\Stock\CalculInventairePdr;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;

/** Événements et outbox ORM dans la même transaction. Aucun envoi SMTP dans la requête métier. */
#[AsDoctrineListener(event: Events::onFlush)]
final class NotificationsRubriquesListener
{
    public function __construct(private ProgrammationNotifications $notifications,private CalculInventairePdr $calcul,private LoggerInterface $logger) {}
    public function onFlush(OnFlushEventArgs $event): void
    {
        $em=$event->getObjectManager();$uow=$em->getUnitOfWork();
        $insertions=$uow->getScheduledEntityInsertions();$updates=$uow->getScheduledEntityUpdates();$supprimees=$uow->getScheduledEntityDeletions();
        $evenements=[];$articles=[];$mouvementsNouveaux=[];$mouvementsModifies=[];$retires=[];
        $add=static function(string $code,string $cle,string $reference,string $action,?string $moment=null,?object $objet=null)use(&$evenements):void {
            $m=\App\Service\Notifications\ModelesEmails::rendre($code,['reference'=>$reference,'action'=>$action,'details_objet'=>$objet?\App\Service\Notifications\DetailsObjetsEmailsV96::rendre($objet):'']);
            $evenements[$code.'|'.$cle]=[$code,$cle,$m['sujet'],$m['contenu'],$moment];
        };
        foreach($insertions as $o) {
            if($o instanceof DemandeAchat&&$o->getId()) {
                $add('DA_CREATION',(string)$o->getId().'|creation',(string)$o->getNumero(),'Création de la demande d’achats',null,$o);
                $add('DA_RECEPTION',(string)$o->getId().'|reception-enregistrement',(string)$o->getNumero(),'Réception DA après enregistrement','ENREGISTREMENT',$o);
            }
            if($o instanceof BonSortie&&$o->getId())$add('BS_CREATION',(string)$o->getId().'|creation',(string)$o->getReference(),'Bon de sortie PDR généré',null,$o);
            if($o instanceof MouvementEquipement) {
                $mouvementsNouveaux[]=$o;
                if($o->getCodeEquipement())$articles[(string)$o->getCodeEquipement()->getId()]=$o->getCodeEquipement();
            }
        }
        foreach($updates as $o) {
            $changes=$uow->getEntityChangeSet($o);
            if($o instanceof DemandeAchat&&isset($changes['statut'])&&$changes['statut'][0]!==$changes['statut'][1]&&$o->getStatut()===DemandeAchat::STATUT_VALIDEE) {
                $add('DA_VALIDATION',(string)$o->getId().'|validation',(string)$o->getNumero(),'Validation DA par DG',null,$o);
                $add('DA_RECEPTION',(string)$o->getId().'|reception-validation',(string)$o->getNumero(),'Réception DA après validation DG','VALIDATION_DG',$o);
            }
            if($o instanceof BonSortie&&isset($changes['statut'])&&$changes['statut'][0]!==$changes['statut'][1]) {
                if($o->getStatut()===BonSortie::STATUT_VALIDE)$add('BS_VALIDATION',(string)$o->getId().'|validation',(string)$o->getReference(),'Bon de sortie PDR validé par DG',null,$o);
                if($o->getStatut()===BonSortie::STATUT_CLOTURE)$add('BS_CLOTURE',(string)$o->getId().'|cloture',(string)$o->getReference(),'Bon de sortie PDR clôturé à la guérite',null,$o);
            }
            if($o instanceof MouvementEquipement&&array_intersect(array_keys($changes),['qte','value','stock_avant','stock_apres','type_mvt','date_operation','code_equipement'])) {
                $mouvementsModifies[]=$o;
                if($o->getCodeEquipement())$articles[(string)$o->getCodeEquipement()->getId()]=$o->getCodeEquipement();
                $ancien=$uow->getOriginalEntityData($o)['code_equipement']??null;
                if($ancien instanceof Equipement)$articles[(string)$ancien->getId()]=$ancien;
            }
        }
        foreach($supprimees as $o)if($o instanceof MouvementEquipement) {
            $retires[spl_object_id($o)]=true;
            if($o->getCodeEquipement())$articles[(string)$o->getCodeEquipement()->getId()]=$o->getCodeEquipement();
        }
        // Une notification par article et par flush, selon le solde final, même si plusieurs lignes sont enregistrées.
        $lot=bin2hex(random_bytes(12));$date=new \DateTimeImmutable();
        foreach($articles as $id=>$article) {
            $liste=[];
            foreach($em->getRepository(MouvementEquipement::class)->findBy(['code_equipement'=>$article]) as $m) {
                if(!isset($retires[spl_object_id($m)])&&(string)$m->getCodeEquipement()?->getId()===$id)$liste[spl_object_id($m)]=$m;
            }
            foreach(array_merge($mouvementsNouveaux,$mouvementsModifies) as $m)if((string)$m->getCodeEquipement()?->getId()===$id)$liste[spl_object_id($m)]=$m;
            $bilan=$this->calcul->calculer($liste,$date);
            if($bilan['anomalies']>0) {
                $this->logger->warning('Notification stock ignorée : mouvements incomplets ou invalides pour un article.');continue;
            }
            $code=CatalogueNotifications::stock((float)$bilan['actuel'],$article->getSeuil());
            if(!$code)continue;
            $action=$code==='PDR_RUPTURE'?'Rupture du stock PDR':'Alerte de stock PDR';
            $reference=(string)($article->getCode()??$article->getNom()??$id);
            $cle=$id.'|mouvements|'.$lot;
            $contenu="CITRAC\n\n".$action." après mise à jour des entrées / sorties.\nArticle : ".$reference."\nStock calculé au ".$date->format('d/m/Y')." : ".number_format((float)$bilan['actuel'],6,',',' ')."\nSeuil : ".($article->getSeuil()===null?'non renseigné':(string)$article->getSeuil())."\n\nConsultez CITRAC pour le détail des mouvements.";
            $m=\App\Service\Notifications\ModelesEmails::rendre($code,['reference'=>$reference,'stock'=>number_format((float)$bilan['actuel'],6,',',' '),'seuil'=>$article->getSeuil()??'non renseigné','date'=>$date->format('d/m/Y'),'details_objet'=>\App\Service\Notifications\DetailsObjetsEmailsV96::rendre($article)]);
            $evenements[$code.'|'.$cle]=[$code,$cle,$m['sujet'],$m['contenu'],null];
        }
        foreach($evenements as [$code,$cle,$sujet,$contenu,$moment]) {
            foreach($this->notifications->programmer($code,$cle,$sujet,$contenu,$moment) as $mail)$uow->computeChangeSet($em->getClassMetadata(MailNotification::class),$mail);
        }
    }
}
