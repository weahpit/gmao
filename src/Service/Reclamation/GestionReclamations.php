<?php
namespace App\Service\Reclamation;
use App\Entity\Reclamation\{Ticket,Message,CompteClient};
use App\Entity\Logistique\Dossier;
use App\Entity\User;
use App\Service\Logistique\StockageDocumentsExport;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
final class GestionReclamations
{
    public const ROLES=['ROLE_ADMIN','ROLE_DG','ROLE_QUALITE','ROLE_RESPONSABLE_QUALITE','ROLE_DL','ROLE_LOGISTIQUE','ROLE_LOGISTIQU','ROLE_SHIPPING','ROLE_AGENT_SHIPPING','AGENT_SHIPPING'];
    public function __construct(private EntityManagerInterface $em,private Security $security,private StockageDocumentsExport $stockage,private LoggerInterface $logger,private NotificationsMessages $notifications) {}
    private function publier(Message $message,?CompteClient $compte=null): void { $this->em->persist($message);$this->notifications->programmer($message,$compte?->getEmail() ?? $this->security->getUser()?->getUserIdentifier()); }
    public function peutGerer(): bool { foreach(self::ROLES as $r)if($this->security->isGranted($r))return true;return false; }
    public function exigerInterne(bool $ecriture=true): void { if(!$this->security->isGranted($ecriture?'IS_AUTHENTICATED_FULLY':'IS_AUTHENTICATED_REMEMBERED')||!$this->peutGerer())throw new AccessDeniedException('Accès réservé aux réclamations clients.'); }
    public function elementsManquants(): array {
        $expected=[
         'reclamation_ticket'=>['id','numero','dossier_id','client_id','cree_par_compte_id','assigne_id','objet','categorie','priorite','statut','cree_le','modifie_le','resolu_le','cloture_le'],
         'reclamation_compte_client'=>['id','client_id','email','nom','password','actif','version_acces','cree_le'],
         'reclamation_message'=>['id','ticket_id','contenu','auteur','interne','nature','cree_le','fichier','nom_fichier','pieces_jointes','format_contenu'],
         'reclamation_mail_v86'=>['id','message_id','destinataire','sujet','contenu','tentatives','prochain_essai','envoye_le','erreur']
        ];$missing=[];$db=$this->em->getConnection();
        foreach($expected as $table=>$columns){
         if(!$db->fetchOne('SELECT to_regclass(?)::text',['public.'.$table])){$missing[]=$table;continue;}
         $available=array_column($db->fetchAllAssociative("SELECT column_name FROM information_schema.columns WHERE table_schema='public' AND table_name=?",[$table]),'column_name');
         foreach(array_diff($columns,$available) as $column)$missing[]=$table.'.'.$column;
        }return $missing;
    }
    public function installe(): bool {return $this->elementsManquants()===[];}
    public function exigerClient(Ticket $ticket,CompteClient $compte): void {
        if(!$compte->isActif() || (string)$ticket->getClient()->getId()!==(string)$compte->getClient()->getId())throw new AccessDeniedException('Ticket indisponible.');
    }
    public function texte(mixed $v,int $max,string $label): string {
        if(!is_string($v))throw new \InvalidArgumentException($label.' invalide.');$v=trim($v);
        if($v===''||mb_strlen($v)>$max||str_contains($v,chr(0)))throw new \InvalidArgumentException($label.' obligatoire, '.$max.' caractères maximum.');return $v;
    }
    private function transactionAvecFichier(mixed $upload,callable $travail): mixed {
        $uploads=$upload===null?[]:(is_array($upload)?$upload:[$upload]);$fichiers=[];
        if(count($uploads)>20)throw new \InvalidArgumentException('20 pièces jointes maximum par message.');
        try {
            foreach($uploads as $f){if(!$f instanceof UploadedFile)throw new \InvalidArgumentException('Pièce jointe invalide.');if($f->getError()!==UPLOAD_ERR_NO_FILE)$fichiers[]=$this->stockage->enregistrer($f);}
            return $this->transaction(fn()=>$travail($fichiers));
        }catch(\Throwable $e){foreach($fichiers as $f)$this->stockage->supprimer($f['fichier']);throw $e;}
    }
    // Les refus métier après verrouillage ne ferment pas l'EntityManager.
    private function transaction(callable $travail): mixed {
        $conn=$this->em->getConnection();$conn->beginTransaction();
        try { $resultat=$travail();$this->em->flush();$conn->commit();return $resultat; }
        catch(\Throwable $e){if($conn->isTransactionActive())$conn->rollBack();$this->em->clear();throw $e;}
    }
    public function creer(Dossier $d,array $v,mixed $upload,?CompteClient $compte=null): Ticket {
        if($compte){if(!$compte->isActif()||(string)$d->getClient()?->getId()!==(string)$compte->getClient()->getId())throw new AccessDeniedException('Dossier indisponible.');}else $this->exigerInterne();
        $format=($v['message_format']??'TEXTE')==='MARKDOWN'?'MARKDOWN':'TEXTE';
        $objet=$this->texte($v['objet']??'',200,'Objet');$texte=$this->texte($v['message']??'',10000,'Description');
        $categorie=$v['categorie']??'';$priorite=$compte?'NORMALE':($v['priorite']??'NORMALE');
        if(!is_string($categorie)||!isset(Ticket::CATEGORIES[$categorie])||!is_string($priorite)||!isset(Ticket::PRIORITES[$priorite]))throw new \InvalidArgumentException('Catégorie ou priorité invalide.');
        return $this->transactionAvecFichier($upload,function($f)use($d,$objet,$texte,$categorie,$priorite,$compte,$format){
            $this->em->refresh($d,LockMode::PESSIMISTIC_READ);
            if($compte && (string)$d->getClient()?->getId()!==(string)$compte->getClient()->getId())throw new AccessDeniedException('Dossier indisponible.');
            $t=new Ticket($d,$objet,$categorie,$priorite,$compte);$this->em->persist($t);
            $this->publier(new Message($t,$texte,$compte?$compte->getNom():'Équipe CITRAC',false,'CREATION',$f,$format),$compte);
            return $t;
        });
    }
    public function repondre(Ticket $t,array $v,mixed $upload,?CompteClient $compte=null): void {
        if($compte)$this->exigerClient($t,$compte);else $this->exigerInterne();
        $format=($v['message_format']??'TEXTE')==='MARKDOWN'?'MARKDOWN':'TEXTE';$texte=$this->texte($v['message']??'',10000,'Message');$interne=$compte?false:(($v['interne']??'')==='1');
        $this->transactionAvecFichier($upload,function($f)use($t,$texte,$interne,$compte,$format){
            $this->em->refresh($t,LockMode::PESSIMISTIC_WRITE);if($compte)$this->exigerClient($t,$compte);
            if($t->getStatut()==='CLOTURE')throw new \InvalidArgumentException('Ticket clôturé : demander sa réouverture à CITRAC.');
            $this->publier(new Message($t,$texte,$compte?$compte->getNom():($interne?($this->security->getUser()?->getUserIdentifier()??'Équipe CITRAC'):'Équipe CITRAC'),$interne,'MESSAGE',$f,$format),$compte);
            if($compte && in_array($t->getStatut(),['ATTENTE_CLIENT','RESOLU'],true)){
                $t->changerStatut('EN_COURS');$this->publier(new Message($t,'Ticket remis en cours après la réponse du client.','CITRAC PROCESS',false,'STATUT'),$compte);
            }else $t->toucher();
        });
    }
    public function statut(Ticket $t,string $s,string $motif,string $format='TEXTE'): void {
        $this->exigerInterne();$motif=$this->texte($motif,2000,'Motif / réponse de traitement');
        $transitions=['OUVERT'=>['EN_COURS','ATTENTE_CLIENT','RESOLU'],'EN_COURS'=>['ATTENTE_CLIENT','RESOLU'],'ATTENTE_CLIENT'=>['EN_COURS','RESOLU'],'RESOLU'=>['EN_COURS','CLOTURE'],'CLOTURE'=>['EN_COURS']];
        $this->transaction(function()use($t,$s,$motif,$transitions,$format){
            $this->em->refresh($t,LockMode::PESSIMISTIC_WRITE);$avant=$t->getStatut();
            if(!in_array($s,$transitions[$avant]??[],true))throw new \InvalidArgumentException('Transition de statut non autorisée.');
            if($avant==='CLOTURE'&&!$this->security->isGranted('ROLE_ADMIN')&&!$this->security->isGranted('ROLE_DG'))throw new AccessDeniedException('Réouverture réservée à l’administrateur et à la DG.');
            $t->changerStatut($s);$this->publier(new Message($t,Ticket::STATUTS[$avant].' → '.Ticket::STATUTS[$s].' : '.$motif,'Équipe CITRAC',false,'STATUT',null,$format));
        });
    }
    public function attribuer(Ticket $t,?User $user,string $priorite): void {
        $this->exigerInterne();if(!isset(Ticket::PRIORITES[$priorite]))throw new \InvalidArgumentException('Priorité invalide.');
        if($user && (!$user->isActive()||$user->isBloque()||!array_intersect(self::ROLES,$user->getRoles())))throw new \InvalidArgumentException('Choisir un collaborateur actif habilité aux réclamations.');
        $this->transaction(function()use($t,$user,$priorite){$this->em->refresh($t,LockMode::PESSIMISTIC_WRITE);$t->attribuer($user,$priorite);$this->publier(new Message($t,'Affectation : '.($user?->getUserIdentifier()??'non attribué').' ; priorité : '.Ticket::PRIORITES[$priorite],$this->security->getUser()?->getUserIdentifier()??'CITRAC',true,'AFFECTATION'));});
    }
    public function liste(array $f,?CompteClient $compte=null): array {
        if(!$compte)$this->exigerInterne(false);
        $qb=$this->em->getRepository(Ticket::class)->createQueryBuilder('t')->join('t.dossier','d')->addSelect('d')->join('t.client','c')->addSelect('c');
        if($compte)$qb->andWhere('t.client=:client')->setParameter('client',$compte->getClient());
        $statut=is_string($f['statut']??null)?$f['statut']:'';if(isset(Ticket::STATUTS[$statut]))$qb->andWhere('t.statut=:statut')->setParameter('statut',$statut);else $statut='';
        $dossier=is_string($f['dossier']??null)?$f['dossier']:'';if(Uuid::isValid($dossier))$qb->andWhere('t.dossier=:dossier')->setParameter('dossier',Uuid::fromString($dossier));else $dossier='';
        $q=mb_substr(is_string($f['q']??null)?trim($f['q']):'',0,100);if($q!=='')$qb->andWhere('LOWER(t.numero) LIKE :q OR LOWER(t.objet) LIKE :q OR LOWER(d.numero_ot) LIKE :q')->setParameter('q','%'.mb_strtolower($q).'%');
        $total=(int)(clone $qb)->select('COUNT(t.id)')->getQuery()->getSingleScalarResult();$pages=max(1,(int)ceil($total/25));$page=min($pages,max(1,is_scalar($f['page']??1)?(int)($f['page']??1):1));
        $tickets=$qb->orderBy('t.modifieLe','DESC')->addOrderBy('t.id','DESC')->setMaxResults(25)->setFirstResult(($page-1)*25)->getQuery()->getResult();
        return compact('tickets','total','pages','page','statut','q','dossier');
    }
    public function messages(Ticket $ticket,?CompteClient $compte=null,int $page=1): array {
        if($compte)$this->exigerClient($ticket,$compte);else $this->exigerInterne(false);
        $qb=$this->em->getRepository(Message::class)->createQueryBuilder('m')->where('m.ticket=:ticket')->setParameter('ticket',$ticket);
        if($compte)$qb->andWhere('m.interne=false');
        $total=(int)(clone $qb)->select('COUNT(m.id)')->getQuery()->getSingleScalarResult();$pages=max(1,(int)ceil($total/50));$page=min($pages,max(1,$page));
        $messages=$qb->orderBy('m.creeLe','DESC')->addOrderBy('m.id','DESC')->setMaxResults(50)->setFirstResult(($page-1)*50)->getQuery()->getResult();
        return ['messages'=>$messages,'messagePage'=>$page,'messagePages'=>$pages,'messageTotal'=>$total];
    }
    public function dossiers(?CompteClient $compte=null): array {
        if(!$compte)$this->exigerInterne(false);$qb=$this->em->getRepository(Dossier::class)->createQueryBuilder('d')->join('d.client','c')->addSelect('c');
        if($compte)$qb->andWhere('d.client=:client')->setParameter('client',$compte->getClient());
        return $qb->orderBy('d.created_at','DESC')->setMaxResults(1000)->getQuery()->getResult();
    }
}
