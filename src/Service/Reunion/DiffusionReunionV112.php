<?php
namespace App\Service\Reunion;
use App\Entity\Reunion\{Reunion,ParticipantReunion};
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;
/** Contacts validés côté serveur. Aucun destinataire libre dans les envois. */
final class DiffusionReunionV112 {
 public function __construct(private EntityManagerInterface $em){}
 public function installe(): bool {
  foreach(['public.reunion_contact_v112','public.reunion_message_v112'] as $t)if(!$this->em->getConnection()->fetchOne('SELECT to_regclass(?)::text',[$t]))return false;return true;
 }
 private function exiger(): void {if(!$this->installe())throw new \DomainException('Appliquez la migration V112 avant de gérer les contacts et les envois.');}
 public static function telephone(string $s): string {
  $s=trim($s);if(mb_strlen($s)>40||!preg_match('/^(?:\+|00)?[0-9\s().-]+$/D',$s))throw new \DomainException('Numéro WhatsApp invalide.');
  $s=preg_replace('/[\s().-]/','',$s);$s=preg_replace('/^\+|^00/','',$s);
  if(!preg_match('/^[1-9][0-9]{7,14}$/D',$s))throw new \DomainException('Indiquez un numéro international avec indicatif pays, par exemple +225 suivi des dix chiffres.');return $s;
 }
 public static function email(string $s): string {$s=mb_strtolower(trim($s));if(mb_strlen($s)>180||!filter_var($s,FILTER_VALIDATE_EMAIL))throw new \DomainException('Adresse email valide obligatoire.');return $s;}
 public function contacts(Reunion $r): array {if(!$this->installe())return [];return $this->em->getConnection()->fetchAllAssociative('SELECT id,nom,structure,email,telephone,consentement FROM public.reunion_contact_v112 WHERE reunion_id=? ORDER BY nom,id',[(string)$r->getId()]);}
 public function utilisateurs(): array {
  $out=[];foreach($this->em->getRepository(User::class)->findBy([],['nom'=>'ASC','prenoms'=>'ASC']) as $u){if(!$u->getId()||$u->isActive()!==true||$u->isBloque()===true)continue;
   $raw=(string)$u->getMobile();$profil=preg_replace('/[\s().-]/','',trim($raw));if(preg_match('/^0[0-9]{9}$/D',$profil))$profil='225'.$profil;$tel=null;try{$tel=self::telephone($profil);}catch(\DomainException){}
   $out[]=['id'=>(string)$u->getId(),'nom'=>trim($u->getNom().' '.$u->getPrenoms()),'telephone'=>$raw,'normalise'=>$tel];
  }return $out;
 }
 public function ajouter(Reunion $r,array $v): void {
  $this->exiger();if($r->isCloturee())throw new \DomainException('La réunion est clôturée : les invitations sont fermées.');
  $nom=trim((string)($v['nom']??''));$structure=trim((string)($v['structure']??''));if($nom===''||$structure===''||mb_strlen($nom)>180||mb_strlen($structure)>150)throw new \DomainException('Nom et structure obligatoires (180 et 150 caractères maximum).');
  $email=trim((string)($v['email']??''));if($email!=='')$email=self::email($email);$tel=self::telephone((string)($v['telephone']??''));
  $this->em->getConnection()->executeStatement('INSERT INTO public.reunion_contact_v112(id,reunion_id,nom,structure,email,telephone,consentement) VALUES (?,?,?,?,?,?,?)',[(string)Uuid::v4(),(string)$r->getId(),$nom,$structure,$email!==''?$email:null,$tel,($v['consentement']??'')==='1'],[\Doctrine\DBAL\ParameterType::STRING,\Doctrine\DBAL\ParameterType::STRING,\Doctrine\DBAL\ParameterType::STRING,\Doctrine\DBAL\ParameterType::STRING,\Doctrine\DBAL\ParameterType::STRING,\Doctrine\DBAL\ParameterType::STRING,\Doctrine\DBAL\ParameterType::BOOLEAN]);
 }
 public function presents(Reunion $r,array $ids): array {
  $this->exiger();if(array_filter($ids,static fn($v)=>!is_string($v)))throw new \DomainException('Sélection invalide.');if(!$ids||count($ids)>100)throw new \DomainException('Sélectionnez entre 1 et 100 participants présents.');$map=[];
  foreach($this->em->getRepository(ParticipantReunion::class)->findParReunion($r) as $p)$map[(string)$p->getId()]=$p;
  $out=[];foreach(array_unique($ids) as $id){if(!is_string($id)||!isset($map[$id]))throw new \DomainException('Un participant sélectionné n’appartient pas à cette réunion.');$p=$map[$id];$email=self::email((string)$p->getEmail());$out[$email]=['destinataire'=>$email,'nom'=>$p->getNomComplet()];}return array_values($out);
 }
 public function whatsapp(Reunion $r,array $users,array $contacts,bool $automatique): array {
  $this->exiger();if(array_filter(array_merge($users,$contacts),static fn($v)=>!is_string($v)))throw new \DomainException('Sélection invalide.');if($r->isCloturee())throw new \DomainException('La réunion est clôturée.');if(count($users)+count($contacts)<1||count($users)+count($contacts)>100)throw new \DomainException('Sélectionnez entre 1 et 100 destinataires.');
  $um=[];foreach($this->utilisateurs() as $u)$um[$u['id']]=$u;$cm=[];foreach($this->contacts($r) as $c)$cm[$c['id']]=$c;$out=[];
  foreach(array_unique($users) as $id){if(!is_string($id)||!isset($um[$id]))throw new \DomainException('Utilisateur absent, inactif ou bloqué.');$u=$um[$id];if(!$u['normalise'])throw new \DomainException('Numéro utilisateur absent ou invalide.');$tel=$u['normalise'];$out[$tel]=['destinataire'=>$tel,'nom'=>$u['nom']];}
  foreach(array_unique($contacts) as $id){if(!is_string($id)||!isset($cm[$id]))throw new \DomainException('Contact extérieur non rattaché à cette réunion.');$c=$cm[$id];if($automatique&&!in_array($c['consentement'],[true,1,'1','t','true'],true))throw new \DomainException('Consentement WhatsApp manquant pour un contact extérieur.');$tel=self::telephone($c['telephone']);$out[$tel]=['destinataire'=>$tel,'nom'=>$c['nom']];}return array_values($out);
 }
 public function texteInvitation(Reunion $r,string $lien): string {return 'Invitation CITRAC : '.$r->getTitre().' — '.($r->getDateDebut()?->setTimezone(new \DateTimeZone('Africa/Abidjan'))->format('d/m/Y H:i')??'Date à confirmer').' (Abidjan) — '.($r->getLieu()?:'Lieu à confirmer').' — Code : '.$r->getCodeAcces().' — Inscription sans compte : '.$lien;}
 public function programmer(Reunion $r,string $canal,array $dest,array $contenu,string $auteur,string $demande): int {
  $this->exiger();if(!in_array($canal,['EMAIL','WHATSAPP'],true)||!preg_match('/^[a-f0-9]{32}$/D',$demande)||count($dest)>100)throw new \DomainException('Demande d’envoi invalide.');
  $db=$this->em->getConnection();$db->beginTransaction();try{$n=0;foreach($dest as $d)$n+=$db->executeStatement("INSERT INTO public.reunion_message_v112(id,reunion_id,demande_id,canal,destinataire,nom,contenu,cree_par) VALUES (?,?,?,?,?,?,?::jsonb,?) ON CONFLICT(demande_id,canal,destinataire) DO NOTHING",[(string)Uuid::v4(),(string)$r->getId(),$demande,$canal,$d['destinataire'],$d['nom'],json_encode($contenu,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),mb_substr($auteur,0,180)]);$db->commit();return $n;}catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();throw $e;}
 }
 public function historique(Reunion $r): array {if(!$this->installe())return [];return $this->em->getConnection()->fetchAllAssociative('SELECT canal,destinataire,nom,statut,cree_le,traite_le FROM public.reunion_message_v112 WHERE reunion_id=? ORDER BY cree_le DESC,id DESC LIMIT 100',[(string)$r->getId()]);}
}
