<?php
declare(strict_types=1);
namespace App\EventListener;
use App\Entity\Stock\{SortieStock,InitialisationStock};
use App\Entity\Reunion\Reunion;
use App\Entity\Logistique\{Dossier,DocsDossier};
use App\Entity\Notification\{MailNotification,EvenementNotification};
use App\Service\Notifications\{ProgrammationNotifications,CatalogueNotifications,ModelesEmails};
use App\Service\Logistique\IndicateursDossier;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;

/** Écrit les e-mails et le marqueur métier avec les changements Doctrine, sans envoi réseau. */
#[AsDoctrineListener(event:Events::onFlush)]
final class NotificationsV91Listener
{
    public function __construct(private ProgrammationNotifications $notifications) {}
    public function onFlush(OnFlushEventArgs $event): void
    {
        $em=$event->getObjectManager();$uow=$em->getUnitOfWork();
        $new=$uow->getScheduledEntityInsertions();$updates=$uow->getScheduledEntityUpdates();$deleted=$uow->getScheduledEntityDeletions();
        $emit=function(string $code,string $key,array $values,array $pieces=[])use($em,$uow):void {
            $m=ModelesEmails::rendre($code,$values);
            foreach($this->notifications->programmer($code,$key,$m['sujet'],$m['contenu'],null,$pieces) as $mail)$uow->computeChangeSet($em->getClassMetadata(MailNotification::class),$mail);
        };
        $meetingValues=static fn(Reunion $o)=>['reference'=>$o->getTitre()??'Sans titre','objet'=>$o->getObjet()??'Non renseigné','lieu'=>$o->getLieu()??'Non renseigné','debut'=>$o->getDateDebut()?->format('d/m/Y H:i')??'Non renseigné','fin'=>$o->getDateFin()?->format('d/m/Y H:i')??'Non renseignée','details_objet'=>\App\Service\Notifications\DetailsObjetsEmailsV96::rendre($o)];
        $stockValues=static function($o):array {
            $date=$o instanceof InitialisationStock?$o->getDateInventaire():$o->getDateSortie();
            return ['reference'=>$o instanceof SortieStock?($o->getReference()??(string)$o->getId()):(string)$o->getRubrique(),
                'details_objet'=>\App\Service\Notifications\DetailsObjetsEmailsV96::rendre($o),'details'=>'Type de stock : '.$o->getRubrique()."\nNature : ".($o->getNature()??'Non renseignée')."\nQuantité : ".number_format((float)$o->getQuantite(),3,',',' ').' '.$o->getUnite()."\nDate : ".($date?->format('d/m/Y H:i')??'Non renseignée')];
        };
        foreach($new as $o) {
            if($o instanceof SortieStock&&$o->getId()&&$o->getReference()&&CatalogueNotifications::dechets($o->getRubrique()))$emit('DEC_CREATION',(string)$o->getId().'|creation',$stockValues($o));
            if($o instanceof InitialisationStock&&$o->getId()&&CatalogueNotifications::dechets($o->getRubrique()))$emit('DEC_INITIALISATION',(string)$o->getId().'|initialisation',$stockValues($o));
            if($o instanceof Reunion&&$o->getId()&&!$o->isRubriquesWorkflow())$emit('REU_INVITATION',(string)$o->getId().'|creation',$meetingValues($o));
        }
        foreach($updates as $o) {
            $c=$uow->getEntityChangeSet($o);
            if($o instanceof SortieStock&&CatalogueNotifications::dechets($o->getRubrique())) {
                // Certaines anciennes sorties reçoivent leur bon après leur création.
                if(isset($c['reference'])&&!$c['reference'][0]&&$c['reference'][1])$emit('DEC_CREATION',(string)$o->getId().'|creation',$stockValues($o));
                if(isset($c['statut'])&&$c['statut'][0]!==$c['statut'][1]&&$o->getStatut()===SortieStock::STATUT_VALIDE)$emit('DEC_VALIDATION',(string)$o->getId().'|validation',$stockValues($o));
                if(isset($c['clotureAt'])&&$c['clotureAt'][0]===null&&$o->getClotureAt())$emit('DEC_CLOTURE',(string)$o->getId().'|cloture',$stockValues($o));
            }
            if($o instanceof Reunion&&isset($c['statut'])&&$c['statut'][0]!==$c['statut'][1]&&$o->isCloturee()) {
                // Si le PDF est chargé ultérieurement, le worker attend sa disponibilité.
                $emit('REU_COMPTE_RENDU',(string)$o->getId().'|cloture',$meetingValues($o),[['type'=>'reunion','id'=>(string)$o->getId()]]);
            }
        }
        // Recalcul des seuls dossiers touchés, avec documents du flush courant (pas encore écrits en SQL).
        $dossiers=[];
        foreach(array_merge($new,$updates,$deleted) as $o) {
            if($o instanceof Dossier&&$o->getId())$dossiers[(string)$o->getId()]=$o;
            if($o instanceof DocsDossier) {
                $d=$o->getCodeDossier();if($d&&$d->getId())$dossiers[(string)$d->getId()]=$d;
                $old=$uow->getOriginalEntityData($o)['code_dossier']??null;
                if($old instanceof Dossier&&$old->getId())$dossiers[(string)$old->getId()]=$old;
            }
        }
        $removed=[];foreach($deleted as $o)$removed[spl_object_id($o)]=true;
        foreach($dossiers as $id=>$d) {
            if(isset($removed[spl_object_id($d)]))continue;
            $key='EMB_100|'.$id;
            if($em->getConnection()->fetchOne('SELECT cle FROM public.notification_evenement WHERE cle=?',[$key]))continue;
            if(!$this->notifications->destinataires('EMB_100'))continue;
            $docs=[];
            foreach($em->getRepository(DocsDossier::class)->findBy(['code_dossier'=>$d]) as $doc)$docs[spl_object_id($doc)]=$doc;
            foreach(array_merge($new,$updates) as $doc)if($doc instanceof DocsDossier&&$doc->getCodeDossier()===$d)$docs[spl_object_id($doc)]=$doc;
            $total=0;$transmis=0;
            foreach($docs as $oid=>$doc)if(!isset($removed[$oid])&&(string)$doc->getCodeDossier()?->getId()===$id){++$total;if($doc->getTransmisLe())++$transmis;}
            $steps=[(bool)$d->getNumeroOt(),(bool)$d->getDateOt(),(bool)$d->getCodeNavire(),(bool)$d->getBooking(),($d->getTonnage()??0)>0,(bool)$d->isFormule(),(bool)$d->getDateEmpotage(),(bool)$d->getDateRelevage(),(bool)$d->getDateEmbarquement(),(bool)$d->getNumeroBl(),(bool)$d->getDateBl(),(bool)$d->getRemiseDoc()];
            if(!$total)$steps[]=false;
            $i=IndicateursDossier::calcul($steps,$total,$transmis,$d->getDateEmbarquement(),$d->getRemiseDoc());
            if($i['pourcentage']!==100)continue;
            $marker=new EvenementNotification($key);$em->persist($marker);$uow->computeChangeSet($em->getClassMetadata(EvenementNotification::class),$marker);
            $emit('EMB_100',$id.'|100',['reference'=>$d->getNumeroOt()??$id,'details_objet'=>\App\Service\Notifications\DetailsObjetsEmailsV96::rendre($d)]);
        }
    }
}
