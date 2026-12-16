<?php
namespace App\Service\Reunion;
use App\Entity\Reunion\Reunion;
use App\Service\Notifications\ProgrammationNotifications;
use App\Service\Notifications\LiensEmailsNotifications;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
final class RubriquesReunionV101 {
 public function __construct(private EntityManagerInterface $em,private Security $security,private ProgrammationNotifications $notifications) {}
 public function autoriser(?Reunion $r=null,bool $ecriture=false,bool $memorisee=false): void {
  if(!$this->security->isGranted($ecriture&&!$memorisee?'IS_AUTHENTICATED_FULLY':'IS_AUTHENTICATED_REMEMBERED')||(!$this->security->isGranted('ROLE_ADMIN')&&!$this->security->isGranted('ROLE_RESP_AQ')))throw new AccessDeniedException('Réunions réservées à l’Admin et à l’AQ.');
  if($ecriture&&$r?->isCloturee()&&!$this->security->isGranted('ROLE_ADMIN'))throw new AccessDeniedException('Après clôture, seul l’Admin peut modifier la réunion.');
 }
 public function installe(): bool {foreach(['public.reunion_profil_rubriques','public.reunion_invitation_rubriques','public.reunion_document_v101'] as $table)if(!$this->em->getConnection()->fetchOne('SELECT to_regclass(?)::text',[$table]))return false;return true;}
 public function invitations(Reunion $r): array {
  if(!$this->installe())return [];
  $rows=$this->em->getConnection()->fetchAllAssociative('SELECT id,email,nom,lignes,valide_le,corrige_le,revision FROM public.reunion_invitation_rubriques WHERE reunion_id=? ORDER BY nom,email',[(string)$r->getId()]);
  foreach($rows as &$row)$row['lignes']=json_decode($row['lignes'],true,512,JSON_THROW_ON_ERROR);unset($row);return (new OrdrePassageV105($this->em,$this))->trier($rows);
 }
 public function inviter(Reunion $r,bool $manquantes=false): int {
  $db=$this->em->getConnection();if(!$db->isTransactionActive())throw new \LogicException('Invitation dans la transaction de création.');
  $emails=$this->notifications->destinataires('REU_INVITATION');$us=[];foreach($this->notifications->utilisateurs() as $u)$us[strtolower(trim($u['email']))]=$u['nom'];
  $nombre=0;foreach($emails as $email){
   if($manquantes&&$db->fetchOne('SELECT 1 FROM public.reunion_invitation_rubriques WHERE reunion_id=? AND email=?',[(string)$r->getId(),$email]))continue;
   ++$nombre;
   $db->executeStatement("INSERT INTO public.reunion_profil_rubriques(email) VALUES (?) ON CONFLICT DO NOTHING",[$email]);
   $profil=$db->fetchAssociative('SELECT * FROM public.reunion_profil_rubriques WHERE email=?',[$email]);
   $labels=json_decode($profil['rubriques'],true,512,JSON_THROW_ON_ERROR);$lignes=array_map(static fn($label)=>['rubrique'=>$label,'valeur'=>'','observation'=>'','additif'=>''],$labels);
   $token=bin2hex(random_bytes(32));$id=(string)Uuid::v4();
   $expire=max(time()+90*86400,($r->getDateDebut()?->getTimestamp()??time())+30*86400);
   $db->executeStatement('INSERT INTO public.reunion_invitation_rubriques(id,reunion_id,email,nom,token_hash,expire_le,lignes) VALUES (?,?,?,?,?,?,?::jsonb)',[$id,(string)$r->getId(),$email,mb_substr($us[$email]??$email,0,180),hash('sha256',$token),gmdate('Y-m-d H:i:s',$expire),json_encode($lignes,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
   $payload=['_citrac_reu_v101'=>true,'titre'=>$r->getTitre(),'debut'=>$r->getDateDebut()?->format('d/m/Y H:i'),'lieu'=>$r->getLieu(),'premiere'=>!$profil['defini_le'],'lignes'=>$lignes,'lien'=>LiensEmailsNotifications::ORIGINE.'/presence/rubriques/'.$token];
   $this->notifications->programmerPersonnelReunionV101((string)$r->getId().'|rubriques|'.$id,$email,'CITRAC — Invitation Réunion — '.$r->getTitre(),json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
  }
  return $nombre;
 }
 public function profilParticipantV119(string $email):array {
  $email=mb_strtolower(trim($email));$db=$this->em->getConnection();
  if(!$db->fetchOne('SELECT 1 FROM public.reunion_invitation_rubriques WHERE email=?',[$email]))throw new AccessDeniedException('Réservé aux participants invités.');
  if(!$db->fetchOne("SELECT 1 FROM information_schema.columns WHERE table_schema='public' AND table_name='reunion_profil_rubriques' AND column_name='revision_v119'"))throw new \Symfony\Component\HttpKernel\Exception\HttpException(503,'Appliquez la migration V119.');
  $p=$db->fetchAssociative('SELECT * FROM public.reunion_profil_rubriques WHERE email=?',[$email]);if(!$p)throw new \DomainException('Profil absent.');$p['rubriques']=json_decode($p['rubriques'],true,512,JSON_THROW_ON_ERROR);return $p;
 }
 public function colonneRevisionV119(): bool {
  return (bool)$this->em->getConnection()->fetchOne("SELECT 1 FROM information_schema.columns WHERE table_schema='public' AND table_name='reunion_profil_rubriques' AND column_name='revision_v119'");
 }
 public function estInvite(string $email): bool {
  $email=mb_strtolower(trim($email));if($email==='')return false;$db=$this->em->getConnection();
  foreach(['public.reunion_invitation_rubriques','public.reunion_profil_rubriques'] as $t)if(!$db->fetchOne('SELECT to_regclass(?)::text',[$t]))return false;
  return (bool)$db->fetchOne('SELECT 1 FROM public.reunion_invitation_rubriques WHERE email=? LIMIT 1',[$email]);
 }
 /** Profil du compte connecté : null si le compte n’est pas invité, jamais d’exception d’accès. */
 public function profilCompte(string $email): ?array {
  $email=mb_strtolower(trim($email));if(!$this->estInvite($email))return null;
  $db=$this->em->getConnection();
  $p=$db->fetchAssociative('SELECT * FROM public.reunion_profil_rubriques WHERE email=?',[$email]);
  if(!$p){$db->executeStatement('INSERT INTO public.reunion_profil_rubriques(email) VALUES (?) ON CONFLICT DO NOTHING',[$email]);$p=$db->fetchAssociative('SELECT * FROM public.reunion_profil_rubriques WHERE email=?',[$email]);}
  if(!$p)return null;
  $r=$p['rubriques']??'[]';$p['rubriques']=is_array($r)?$r:json_decode($r,true,512,JSON_THROW_ON_ERROR);
  $p['revision_v119']=(int)($p['revision_v119']??0);
  $p['migration_requise']=!$this->colonneRevisionV119();
  return $p;
 }
 public function modifierProfilV119(string $email,array $v):void {
  $p=$this->profilParticipantV119($email);$raw=$v['rubriques']??[];
  if(!is_array($raw)||count($raw)>30)throw new \DomainException('30 rubriques maximum.');$labels=[];
  foreach($raw as $s){$s=self::texte($s,120,'Rubrique');if($s!==''){if(in_array(mb_strtolower($s),array_map('mb_strtolower',$labels),true))throw new \DomainException('Rubrique en double.');$labels[]=$s;}}
  if(!$labels)throw new \DomainException('Au moins une rubrique requise.');
  if(!isset($v['revision'])||(string)$v['revision']!==(string)$p['revision_v119'])throw new \DomainException('Profil modifié. Rechargez la page.');
  $nb=$this->em->getConnection()->executeStatement("UPDATE public.reunion_profil_rubriques SET rubriques=?::jsonb,defini_le=timezone('UTC',now()),revision_v119=revision_v119+1 WHERE email=? AND revision_v119=?",[json_encode($labels,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$p['email'],$p['revision_v119']]);if($nb!==1)throw new \DomainException('Modification concurrente. Rechargez la page.');
 }
 public function renvoyerV119(Reunion $r,?string $invitation=null):int {
  $this->autoriser($r,true);if($r->isCloturee())throw new \DomainException('Réunion clôturée : aucun renvoi.');
  $db=$this->em->getConnection();$db->beginTransaction();try{
   $this->em->refresh($r,\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);$this->autoriser($r,true);if($r->isCloturee())throw new \DomainException('Réunion clôturée.');
   $rows=$db->fetchAllAssociative('SELECT i.*,p.defini_le FROM public.reunion_invitation_rubriques i JOIN public.reunion_profil_rubriques p ON p.email=i.email WHERE i.reunion_id=?'.($invitation?' AND i.id=?':'').' ORDER BY i.id FOR UPDATE OF i',$invitation?[(string)$r->getId(),$invitation]:[(string)$r->getId()]);
   if(!$rows)throw new \DomainException('Aucune invitation à renvoyer.');$eligibles=$this->notifications->destinataires('REU_INVITATION');$nb=0;
   foreach($rows as $i){if(!in_array($i['email'],$eligibles,true))continue;$token=bin2hex(random_bytes(32));$expire=max(time()+90*86400,($r->getDateDebut()?->getTimestamp()??time())+30*86400);
    $db->executeStatement('UPDATE public.reunion_invitation_rubriques SET token_hash=?,expire_le=? WHERE id=?',[hash('sha256',$token),gmdate('Y-m-d H:i:s',$expire),$i['id']]);
    $payload=['_citrac_reu_v101'=>true,'titre'=>$r->getTitre(),'debut'=>$r->getDateDebut()?->format('d/m/Y H:i'),'lieu'=>$r->getLieu(),'premiere'=>!$i['defini_le'],'lignes'=>json_decode($i['lignes'],true,512,JSON_THROW_ON_ERROR),'lien'=>LiensEmailsNotifications::ORIGINE.'/presence/rubriques/'.$token];
    $this->notifications->programmerPersonnelReunionV101((string)$r->getId().'|renvoi-v119|'.$i['id'].'|'.bin2hex(random_bytes(12)),$i['email'],'CITRAC — Invitation Réunion — '.$r->getTitre(),json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));++$nb;
   }if(!$nb)throw new \DomainException('Aucun destinataire encore configuré pour les invitations.');$this->em->flush();$db->commit();return $nb;
  }catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();throw $e;}
 }
 public function personnelle(string $token): array {
  if(!preg_match('/^[a-f0-9]{64}$/D',$token))throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Invitation introuvable.');
  $row=$this->em->getConnection()->fetchAssociative('SELECT i.*,r.titre,r.statut,r.rubriques_verrouillees,p.defini_le,p.rubriques FROM public.reunion_invitation_rubriques i JOIN public.reunion r ON r.id=i.reunion_id JOIN public.reunion_profil_rubriques p ON p.email=i.email WHERE i.token_hash=? AND i.expire_le>timezone(\'UTC\',now())',[hash('sha256',$token)]);
  if(!$row)throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Invitation expirée ou introuvable.');
  $row['lignes']=json_decode($row['lignes'],true,512,JSON_THROW_ON_ERROR);$row['rubriques']=json_decode($row['rubriques'],true,512,JSON_THROW_ON_ERROR);return $row;
 }
 public static function texte(mixed $s,int $max,string $nom,bool $requis=false): string {
  if(!is_string($s))throw new \DomainException($nom.' invalide.');$s=str_replace(["\r\n","\r"],"\n",trim($s));if(str_contains($s,"\0")||mb_strlen($s)>$max||($requis&&$s===''))throw new \DomainException($nom.' : champ '.($requis?'obligatoire, ':'').'limité à '.$max.' caractères.');return $s;
 }
 public function validerParticipant(string $token,array $v): void {
  $info=$this->personnelle($token);$db=$this->em->getConnection();$db->beginTransaction();
  try {
   $r=$db->fetchAssociative('SELECT statut,rubriques_verrouillees FROM public.reunion WHERE id=? FOR UPDATE',[$info['reunion_id']]);
   if($r['statut']!=='en_attente'||$r['rubriques_verrouillees'])throw new AccessDeniedException('L’ouverture des inscriptions a fermé l’édition des rubriques.');
   $i=$db->fetchAssociative('SELECT * FROM public.reunion_invitation_rubriques WHERE id=? FOR UPDATE',[$info['id']]);
   if((string)($v['revision']??'')!==(string)$i['revision'])throw new \DomainException('La fiche a changé. Rechargez la page avant de valider.');
   $p=$db->fetchAssociative('SELECT * FROM public.reunion_profil_rubriques WHERE email=? FOR UPDATE',[$info['email']]);
   if(!$p['defini_le']){
    $raw=$v['rubriques']??[];if(!is_array($raw)||count($raw)>30)throw new \DomainException('30 rubriques maximum.');$labels=[];
    foreach($raw as $label){$label=self::texte($label,120,'Rubrique');if($label!==''){if(in_array(mb_strtolower($label),array_map('mb_strtolower',$labels),true))throw new \DomainException('Rubriques en double.');$labels[]=$label;}}
    if(!$labels)throw new \DomainException('Définissez au moins une rubrique.');
    $db->executeStatement("UPDATE public.reunion_profil_rubriques SET rubriques=?::jsonb,defini_le=timezone('UTC',now()) WHERE email=?",[json_encode($labels,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$info['email']]);
    $rows=array_map(static fn($label)=>['rubrique'=>$label,'valeur'=>'','observation'=>'','additif'=>''],$labels);
    // Première validation : rubriques seulement ; valeurs à valider dans une seconde étape.
    $db->executeStatement('UPDATE public.reunion_invitation_rubriques SET lignes=?::jsonb,revision=revision+1 WHERE id=?',[json_encode($rows,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$info['id']]);
   }else {
    $rows=json_decode($i['lignes'],true,512,JSON_THROW_ON_ERROR);
    // Une autre réunion a pu fixer les rubriques pour la première fois entre les deux invitations.
    if(!$rows){$labels=json_decode($p['rubriques'],true,512,JSON_THROW_ON_ERROR);$rows=array_map(static fn($label)=>['rubrique'=>$label,'valeur'=>'','observation'=>'','additif'=>''],$labels);}
    $values=$v['valeur']??[];$observations=$v['observation']??[];if(!is_array($values)||!is_array($observations)||count($values)!==count($rows))throw new \DomainException('Tableau incomplet. Rechargez la page.');
    foreach($rows as $n=>&$row){$row['valeur']=self::texte($values[$n]??null,4000,'Valeur',true);$row['observation']=self::texte($observations[$n]??'',8000,'Observation');$row['valeur_participant']=$row['valeur'];$row['observation_participant']=$row['observation'];}unset($row);
    $db->executeStatement("UPDATE public.reunion_invitation_rubriques SET lignes=?::jsonb,valide_le=timezone('UTC',now()),revision=revision+1 WHERE id=?",[json_encode($rows,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$info['id']]);
   }
   $db->commit();
  }catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();throw $e;}
 }
 public function transition(Reunion $r,string $statut): void {
  $this->autoriser($r,true,true);$db=$this->em->getConnection();$db->beginTransaction();
  try{
   $this->em->refresh($r,\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);$this->autoriser($r,true,true);
   if(!isset(Reunion::STATUTS[$statut]))throw new \DomainException('Statut inconnu.');
   if($r->isRubriquesWorkflow()){
    if($statut==='en_attente'&&$r->isRubriquesVerrouillees())throw new \DomainException('Les rubriques restent verrouillées après la première ouverture. Fermez les inscriptions vers Relecture.');
    if($statut==='relecture'&&!$r->isRubriquesVerrouillees())throw new \DomainException('La relecture intervient après l’ouverture des inscriptions.');
    if($statut==='cloturee'&&$r->getStatut()!=='relecture'&&!$r->isCloturee())throw new \DomainException('Fermez d’abord la session d’inscription vers Relecture, puis clôturez.');
   }
   if($statut==='ouverte')$r->setRubriquesVerrouillees(true);
   $r->setStatut($statut)->setClotureeLe($statut==='cloturee'?new \DateTimeImmutable():null);$this->em->flush();$db->commit();
  }catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();throw $e;}
 }
 public function corriger(Reunion $reunion,string $id,array $v): void {
  $this->autoriser($reunion,true);$db=$this->em->getConnection();$db->beginTransaction();
  try {
   $state=$db->fetchAssociative('SELECT statut FROM public.reunion WHERE id=? FOR UPDATE',[(string)$reunion->getId()]);
   if(!in_array($state['statut'],['relecture','cloturee'],true))throw new \DomainException('Fermez la session d’inscription avant la relecture.');
   if($state['statut']==='cloturee'&&!$this->security->isGranted('ROLE_ADMIN'))throw new AccessDeniedException('Après clôture, seul l’Admin peut corriger.');
   $i=$db->fetchAssociative('SELECT * FROM public.reunion_invitation_rubriques WHERE id=? AND reunion_id=? FOR UPDATE',[$id,(string)$reunion->getId()]);if(!$i)throw new \DomainException('Participant introuvable.');
   if((string)($v['revision']??'')!==(string)$i['revision'])throw new \DomainException('Version modifiée : rechargez la fiche.');
   $rows=json_decode($i['lignes'],true,512,JSON_THROW_ON_ERROR);foreach($rows as $n=>&$row){if(!array_key_exists('valeur_participant',$row)&&empty($i['corrige_le'])){$row['valeur_participant']=(string)($row['valeur']??'');$row['observation_participant']=(string)($row['observation']??'');}$row['valeur']=self::texte($v['valeur'][$n]??null,4000,'Valeur',true);$row['observation']=self::texte($v['observation'][$n]??'',8000,'Observation');$row['additif']=self::texte($v['additif'][$n]??'',8000,'Additif AQ/Admin');}unset($row);
   $db->executeStatement("UPDATE public.reunion_invitation_rubriques SET lignes=?::jsonb,corrige_le=timezone('UTC',now()),corrige_par=?,revision=revision+1 WHERE id=?",[json_encode($rows,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),mb_substr($this->security->getUser()?->getUserIdentifier()??'Admin/AQ',0,180),$id]);$db->commit();
  }catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();throw $e;}
 }
}
