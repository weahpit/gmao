<?php

declare(strict_types=1);
namespace App\Service\Notifications;

use App\Entity\Notification\{RegleNotification,MailNotification};
use App\Entity\User;
use App\Repository\Notification\RegleNotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;
use App\Service\Reclamation\TransportLwsV87;
use Symfony\Component\Mime\Email;

final class ProgrammationNotifications
{
    /** @var array<int,array{id:string,nom:string,email:string,actif:bool,valide:bool}>|null */
    private ?array $cacheUtilisateurs=null;
    public function __construct(private EntityManagerInterface $em,private RegleNotificationRepository $regles,private TransportLwsV87 $transport,private PiecesJointesNotifications $pieces,private EmailHtmlNotifications $html,private RapportDgV95 $rapportDg) {}
    /** Catalogue en lecture seule ; aucune configuration n’est créée par un GET. */
    public function catalogue(): array
    {
        $existantes=[];$out=[];
        foreach($this->regles->findAll() as $r)$existantes[$r->getCode()]=$r;
        foreach(CatalogueNotifications::RUBRIQUES as $code=>$d) {
            $r=$existantes[$code]??(new RegleNotification($code))->setModule($d['module'])->setLibelle($d['libelle'])->setDeclenchement($d['declenchement'])->setMoment($d['moment'])->setActif(false);
            $out[]=$r;
        }
        return $out;
    }
    public function utilisateurs(): array
    {
        if($this->cacheUtilisateurs!==null)return $this->cacheUtilisateurs;
        $out=[];
        foreach($this->em->getRepository(User::class)->findBy([],['nom'=>'ASC','prenoms'=>'ASC']) as $u) {
            if(!$u->getId())continue;
            $email=(string)$u->getEmail();
            $out[]=['id'=>(string)$u->getId(),'nom'=>trim($u->getNom().' '.$u->getPrenoms()),'email'=>$email,'actif'=>$u->isActive()===true&&$u->isBloque()!==true,'valide'=>filter_var($email,FILTER_VALIDATE_EMAIL)!==false];
        }
        return $this->cacheUtilisateurs=$out;
    }
    /** Valider tout avant toute modification : une saisie invalide ne sauvegarde aucune ligne. */
    public function enregistrer(array $saisie,?string $auteur): int
    {
        $us=[];foreach($this->utilisateurs() as $u)$us[$u['id']]=$u;
        $prepare=[];
        foreach(CatalogueNotifications::RUBRIQUES as $code=>$d) {
            $l=$saisie[$code]??null;
            if(!is_array($l))throw new \InvalidArgumentException('Formulaire incomplet : rechargez la page.');
            $ids=$l['destinataires']??[];
            if(!is_array($ids))throw new \InvalidArgumentException('Liste de destinataires invalide.');
            $choisis=[];$eligibles=0;
            foreach($ids as $id) {
                if(!is_string($id)||!Uuid::isValid($id)||!isset($us[strtolower($id)]))throw new \InvalidArgumentException('Un utilisateur sélectionné n’existe plus : rechargez la page.');
                $id=strtolower($id);$choisis[$id]=$id;
            }
            foreach($choisis as $id)if($us[$id]['actif']&&$us[$id]['valide'])++$eligibles;
            $actif=($l['actif']??'')==='1';
            if($actif&&$eligibles===0)throw new \InvalidArgumentException($d['libelle'].' : choisissez au moins un utilisateur actif avec un e-mail valide, ou désactivez la rubrique.');
            $moment=$code==='DA_RECEPTION'?($l['moment']??null):null;
            if(!is_string($moment)&&$moment!==null)throw new \InvalidArgumentException('Déclenchement invalide.');
            if(!CatalogueNotifications::momentValide($code,$moment))throw new \InvalidArgumentException('Choisissez un déclenchement valide pour la réception DA.');
            $prepare[$code]=['ids'=>array_values($choisis),'actif'=>$actif,'moment'=>$moment];
        }
        $this->em->wrapInTransaction(function()use($prepare,$auteur):void {
            foreach($this->catalogue() as $r) {
                $d=CatalogueNotifications::RUBRIQUES[$r->getCode()];$p=$prepare[$r->getCode()];
                $r->setModule($d['module'])->setLibelle($d['libelle'])->setDeclenchement($d['declenchement'])->setDestinataires($p['ids'])->setMoment($p['moment'])->setActif($p['actif'])->touchePar($auteur);
                $this->em->persist($r);
            }
        });
        return count($prepare);
    }
    public function destinataires(string $code,?string $moment=null): array
    {
        if($code==='DG_JOURNAL')return $this->rapportDg->destinataires();
        $r=$this->regles->findOneBy(['code'=>$code]);
        if(!$r||!$r->isActif())return [];
        if($code==='DA_RECEPTION'&&$moment!==null&&$moment!==$r->getMoment())return [];
        $ids=array_fill_keys($r->getDestinataires(),true);$emails=[];
        foreach($this->utilisateurs() as $u)if(isset($ids[$u['id']])&&$u['actif']&&$u['valide'])$emails[strtolower(trim($u['email']))]=strtolower(trim($u['email']));
        return array_values($emails);
    }
    /** Retourne les objets de file ; le listener onFlush calcule leurs change sets, sans flush imbriqué. */
    public function programmer(string $code,string $evenement,string $sujet,string $contenu,?string $moment=null,array $piecesJointes=[]): array
    {
        $mails=[];$cle=$code.'|'.hash('sha256',$evenement);
        foreach($this->destinataires($code,$moment) as $email) {
            // Évite les rejouements d’un événement métier déjà enregistré.
            if($this->em->getConnection()->fetchOne('SELECT id FROM public.notification_mail WHERE cle_evenement=? AND destinataire=?',[$cle,$email]))continue;
            $mail=new MailNotification($code,$evenement,$email,$sujet,$contenu);$mail->setPiecesJointes($piecesJointes);$this->em->persist($mail);$mails[]=$mail;
        }
        return $mails;
    }
    public function programmerPersonnelReunionV101(string $evenement,string $email,string $sujet,string $contenu): array
    {
        if(!in_array($email,$this->destinataires('REU_INVITATION'),true))throw new \DomainException('Destinataire non configuré pour Envoi Invitation Réunion.');
        $cle='REU_INVITATION|'.hash('sha256',$evenement);
        if($this->em->getConnection()->fetchOne('SELECT id FROM public.notification_mail WHERE cle_evenement=? AND destinataire=?',[$cle,$email]))return [];
        $mail=new MailNotification('REU_INVITATION',$evenement,$email,$sujet,$contenu);$this->em->persist($mail);return [$mail];
    }
    /** Envoi explicite à des personnes déterminées par le métier, sans dépendre d'une règle configurable. */
    public function programmerAux(string $code,string $evenement,array $emails,string $sujet,string $contenu): array
    {
        $out=[];$cle=$code.'|'.hash('sha256',$evenement);
        foreach(array_unique(array_map(static fn($e)=>strtolower(trim((string)$e)),$emails)) as $email) {
            if(!filter_var($email,FILTER_VALIDATE_EMAIL))continue;
            if($this->em->getConnection()->fetchOne('SELECT id FROM public.notification_mail WHERE cle_evenement=? AND destinataire=?',[$cle,$email]))continue;
            $mail=new MailNotification($code,$evenement,$email,$sujet,$contenu);$this->em->persist($mail);$out[]=$mail;
        }
        return $out;
    }
    public function tester(string $code): int
    {
        if(!isset(CatalogueNotifications::RUBRIQUES[$code]))throw new \InvalidArgumentException('Rubrique inconnue.');
        $d=CatalogueNotifications::RUBRIQUES[$code];
        $detailsTest=str_starts_with($code,'DA_') ? "DEMANDE DE DÉMONSTRATION — aucune donnée réelle\nDemandeur : Compte de démonstration\nService : Maintenance (exemple)\nMotif : Entretien équipement (exemple)\n1. Filtre huile — code DEMO-001 — quantité demandée : 2 — stock : 10\n2. Courroie — code DEMO-002 — quantité demandée : 1 — à commander : Oui" : 'Objet de démonstration — aucune donnée réelle. Le détail métier est ajouté automatiquement lors du déclenchement réel.';
        $modele=ModelesEmails::rendre($code,['details_objet'=>$detailsTest]);
        $mails=$this->programmer($code,'test-'.bin2hex(random_bytes(12)),'CITRAC — Test — '.$d['libelle'],"TEST — Aucune opération métier ni pièce jointe réelle. Les variables ci-dessous illustrent le modèle.\n\nObjet du modèle : ".$modele['sujet']."\n\n".$modele['contenu']);
        if($mails)$this->em->flush();return count($mails);
    }
    public function statistiques(): array
    {
        return $this->em->getConnection()->fetchAssociative("SELECT COUNT(*) FILTER(WHERE envoye_le IS NULL) AS attente,COUNT(*) FILTER(WHERE envoye_le IS NOT NULL AND erreur IS NULL) AS envoyes,COUNT(*) FILTER(WHERE envoye_le IS NULL AND tentatives>0) AS echecs,COUNT(*) FILTER(WHERE envoye_le IS NOT NULL AND erreur IS NOT NULL) AS ignores FROM public.notification_mail")?:[];
    }
    /** Transport LWS existant, aucun secret stocké dans les règles ni dans les journaux. */
    public function envoyer(int $limite=50): array
    {
        $mailer=$this->transport->creer();$from=$this->transport->expediteur();
        if(!filter_var($from,FILTER_VALIDATE_EMAIL))throw new \RuntimeException('Expéditeur non configuré.');
        $db=$this->em->getConnection();$limite=max(1,min(200,$limite));$envoyes=0;$echecs=0;$ignores=0;
        for($i=0;$i<$limite;++$i) {
            $db->beginTransaction();
            try {
                $r=$db->fetchAssociative('SELECT * FROM public.notification_mail WHERE envoye_le IS NULL AND prochain_essai<=NOW() ORDER BY cree_le,id FOR UPDATE SKIP LOCKED LIMIT 1');
                if(!$r){$db->commit();break;}
                // Compte désactivé, e-mail changé, destinataire retiré ou rubrique désactivée : pas d’envoi.
                $envoiMetier = str_starts_with((string)$r['rubrique'],'GM_');
                if(!$envoiMetier && !in_array($r['destinataire'],$this->destinataires($r['rubrique']),true)) {
                    $db->executeStatement("UPDATE public.notification_mail SET envoye_le=NOW(),erreur='Ignoré : destinataire ou rubrique désactivé.' WHERE id=?",[$r['id']]);++$ignores;
                } else {
                    try {
                        $message=(new Email())->from(\App\Service\Notifications\IdentiteExpediteurV96::adresse($from))->to($r['destinataire'])->subject($r['sujet'])->text(LiensEmailsNotifications::texte($r['rubrique'],$r['contenu']))->html($this->html->rendre($r['rubrique'],$r['sujet'],$r['contenu']));
                        $this->pieces->joindre($message,json_decode($r['pieces_jointes']??'[]',true,512,JSON_THROW_ON_ERROR));
                        $mailer->send($message);
                        $db->executeStatement('UPDATE public.notification_mail SET envoye_le=NOW(),erreur=NULL WHERE id=?',[$r['id']]);++$envoyes;
                    } catch(\Throwable) {
                        $secondes=min(86400,60*(2**min(10,(int)$r['tentatives'])));
                        $db->executeStatement("UPDATE public.notification_mail SET tentatives=tentatives+1,prochain_essai=NOW()+(? * INTERVAL '1 second'),erreur='Échec d’envoi ; vérifier SMTP et la disponibilité des pièces jointes.' WHERE id=?",[$secondes,$r['id']]);++$echecs;
                    }
                }
                $db->commit();
            } catch(\Throwable $e) {if($db->isTransactionActive())$db->rollBack();throw $e;}
        }
        return ['envoyes'=>$envoyes,'echecs'=>$echecs,'ignores'=>$ignores];
    }
}
