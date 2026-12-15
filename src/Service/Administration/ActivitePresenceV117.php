<?php
namespace App\Service\Administration;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Uid\Uuid;
final class ActivitePresenceV117 {
 public function __construct(private EntityManagerInterface $em,private LoggerInterface $logger){}
 public function disponible():bool {
  return (bool)$this->em->getConnection()->fetchOne("SELECT CASE WHEN to_regclass('public.citrac_presence_v117') IS NOT NULL AND to_regclass('public.citrac_activite') IS NOT NULL THEN 1 ELSE 0 END");
 }
 public function disponibleV118():bool {return (bool)$this->em->getConnection()->fetchOne("SELECT to_regclass('public.citrac_notice_v118')::text");}
 public function acteur(?object $u):string{return $u&&method_exists($u,'getId')?'Utilisateur '.(string)$u->getId():'Visiteur / API';}
 private function cle(Request $r,object $u,bool $creer=true):?string {
  if(!$r->hasSession()||!method_exists($u,'getId')||!$u->getId())return null;
  $s=$r->getSession();$id=(string)$u->getId();$k=$s->get('_citrac_presence_v117');
  if(!is_array($k)||($k['user']??'')!==$id){if(!$creer)return null;$k=['user'=>$id,'nonce'=>bin2hex(random_bytes(32))];$s->set('_citrac_presence_v117',$k);}
  return hash('sha256',$k['nonce']);
 }
 public function signal(Request $r,object $u,int $inactivite=0,bool $nouvelle=false):void {
  try {
   if(!$this->disponible())return;$k=$this->cle($r,$u);if(!$k)return;
   $inactivite=max(0,min(86400,$inactivite));
   $sql="INSERT INTO public.citrac_presence_v117(session_hash,user_id,activite_le) VALUES (?,?,CURRENT_TIMESTAMP - (? * INTERVAL '1 second')) ON CONFLICT(session_hash) DO UPDATE SET signal_le=CURRENT_TIMESTAMP, activite_le=GREATEST(citrac_presence_v117.activite_le,EXCLUDED.activite_le), deconnexion_le=NULL";
   if($nouvelle)$sql.=',connexion_le=CURRENT_TIMESTAMP';
   $this->em->getConnection()->executeStatement($sql,[$k,(string)$u->getId(),$inactivite],[\Doctrine\DBAL\ParameterType::STRING,\Doctrine\DBAL\ParameterType::STRING,\Doctrine\DBAL\ParameterType::INTEGER]);
   if($this->disponibleV118())$this->localiser($r,$k,$nouvelle);
  }catch(\Throwable $e){$this->logger->warning('Présence utilisateur non enregistrée',['exception'=>$e]);}
 }
 private function localiser(Request $r,string $k,bool $force=false):void {
  $ip=GeoLocalisationV118::ipPublique($r->getClientIp());
  $db=$this->em->getConnection();$old=$db->fetchAssociative('SELECT host(ip_publique) ip FROM public.citrac_presence_v117 WHERE session_hash=?',[$k]);
  if(($old['ip']??null)===$ip&&(!$force||$ip===null))return;
  $geo=$ip?GeoLocalisationV118::pays($ip):['code'=>null,'nom'=>null,'source'=>'indisponible'];
  $db->executeStatement('UPDATE public.citrac_presence_v117 SET ip_publique=CAST(? AS inet),pays_code=?,pays_nom=?,geo_source=? WHERE session_hash=?',[$ip,$geo['code'],$geo['nom'],$geo['source'],$k]);
 }
 public function notification(string $action,?object $u):void {
  if(!in_array($action,['CONNEXION','DECONNEXION'],true)||!$u||!method_exists($u,'getId')||!$u->getId())return;
  try{if($this->disponibleV118())$this->em->getConnection()->executeStatement('INSERT INTO public.citrac_notice_v118(user_id,action) VALUES (?,?)',[(string)$u->getId(),$action]);}
  catch(\Throwable $e){$this->logger->warning('Notification de présence non enregistrée',['exception'=>$e]);}
 }
 public function notifications(?int $depuis,string $utilisateur):array {
  $db=$this->em->getConnection();$maximum=(int)$db->fetchOne('SELECT COALESCE(MAX(id),0) FROM public.citrac_notice_v118');
  if($depuis===null||$depuis>$maximum)return ['curseur'=>$maximum,'evenements'=>[]];
  $lignes=$db->fetchAllAssociative("SELECT n.id::text id,n.action,to_char(n.cree_le AT TIME ZONE 'UTC','YYYY-MM-DD HH24:MI:SS') heure,COALESCE(NULLIF(trim(COALESCE(u.nom,'')||' '||COALESCE(u.prenoms,'')),''),'Un utilisateur') nom FROM public.citrac_notice_v118 n JOIN public.\"user\" u ON u.id=n.user_id WHERE n.id>? AND n.id<=? AND n.user_id<>CAST(? AS uuid) AND n.cree_le >= CURRENT_TIMESTAMP - INTERVAL '5 minutes' ORDER BY n.id LIMIT 50",[max(0,$depuis),$maximum,$utilisateur]);
  $curseur=count($lignes)===50?(int)$lignes[49]['id']:$maximum;
  return ['curseur'=>$curseur,'evenements'=>$lignes];
 }
 public function cleDeconnexion(Request $r,object $u):?string {return $this->cle($r,$u,false);}
 public function deconnexion(?string $k):void {
  try{if($k&&$this->disponible())$this->em->getConnection()->executeStatement('UPDATE public.citrac_presence_v117 SET deconnexion_le=CURRENT_TIMESTAMP WHERE session_hash=?',[$k]);}
  catch(\Throwable $e){$this->logger->warning('Déconnexion non enregistrée',['exception'=>$e]);}
 }
 public function journal(string $action,?object $u,Request $r,?int $statut=null):void {
  try {
   if(!$this->disponible())return;
   // Liste blanche de métadonnées : aucune URL, query string, valeur de formulaire, cookie, IP ou secret.
   $route=mb_substr((string)$r->attributes->get('_route','sans_route'),0,80);
   $d=['route'=>['avant'=>null,'apres'=>$route],'methode'=>['avant'=>null,'apres'=>$r->getMethod()]];
   if($statut!==null)$d['statut_http']=['avant'=>null,'apres'=>$statut];
   $this->em->getConnection()->insert('public.citrac_activite',['id'=>(string)Uuid::v4(),'cree_le'=>(new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->format('Y-m-d H:i:s'),'module'=>in_array($action,['CONNEXION','DECONNEXION','ECHEC_CONNEXION'],true)?'Sécurité':'Accès et opérations','entite'=>$route,'reference_id'=>$u&&method_exists($u,'getId')?(string)$u->getId():'','action'=>$action,'acteur'=>$this->acteur($u),'details'=>json_encode($d,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
  }catch(\Throwable $e){$this->logger->warning('Activité non journalisée',['exception'=>$e]);}
 }
 public function personnes(string $q='',string $statut=''):array {
  $v118=$this->disponibleV118();
  $sql=<<<'SQL'
WITH p AS (
 SELECT user_id,MAX(connexion_le) derniere_connexion,MAX(signal_le) dernier_signal,MAX(activite_le) derniere_activite,MAX(deconnexion_le) derniere_deconnexion,
 COUNT(*) FILTER(WHERE deconnexion_le IS NULL AND signal_le >= CURRENT_TIMESTAMP - INTERVAL '120 seconds') sessions_ouvertes,
 COUNT(*) FILTER(WHERE deconnexion_le IS NULL AND signal_le >= CURRENT_TIMESTAMP - INTERVAL '120 seconds' AND activite_le >= CURRENT_TIMESTAMP - INTERVAL '5 minutes') sessions_actives
 FROM public.citrac_presence_v117 GROUP BY user_id
), dernier AS (SELECT DISTINCT ON(user_id) user_id,host(ip_publique) ip_publique,pays_code,pays_nom,geo_source FROM public.citrac_presence_v117 ORDER BY user_id,(deconnexion_le IS NULL AND signal_le>=CURRENT_TIMESTAMP-INTERVAL '120 seconds') DESC,signal_le DESC,session_hash), personnes AS (
 SELECT u.id::text id,u.nom,u.prenoms,u.email,d.ip_publique,d.pays_code,d.pays_nom,d.geo_source,to_char(p.derniere_connexion AT TIME ZONE 'UTC','YYYY-MM-DD HH24:MI:SS') derniere_connexion,to_char(p.dernier_signal AT TIME ZONE 'UTC','YYYY-MM-DD HH24:MI:SS') dernier_signal,to_char(p.derniere_activite AT TIME ZONE 'UTC','YYYY-MM-DD HH24:MI:SS') derniere_activite,to_char(p.derniere_deconnexion AT TIME ZONE 'UTC','YYYY-MM-DD HH24:MI:SS') derniere_deconnexion,COALESCE(p.sessions_ouvertes,0) sessions,
 CASE WHEN COALESCE(p.sessions_actives,0)>0 THEN 'connecte' WHEN COALESCE(p.sessions_ouvertes,0)>0 THEN 'inactif' ELSE 'deconnecte' END statut
 FROM public."user" u LEFT JOIN p ON p.user_id=u.id LEFT JOIN dernier d ON d.user_id=u.id
) SELECT * FROM personnes WHERE (?='' OR (COALESCE(nom,'')||' '||COALESCE(prenoms,'')||' '||email) ILIKE ?) AND (?='' OR statut=?) ORDER BY statut,nom,prenoms,email LIMIT 500
SQL;
  if(!$v118){$sql=preg_replace('/, dernier AS \(.*?\), personnes AS \(/s',', personnes AS (',$sql);$sql=str_replace('d.ip_publique,d.pays_code,d.pays_nom,d.geo_source,',"NULL::text ip_publique,NULL::text pays_code,NULL::text pays_nom,NULL::text geo_source,",$sql);$sql=str_replace(' LEFT JOIN dernier d ON d.user_id=u.id','',$sql);}
  return $this->em->getConnection()->fetchAllAssociative($sql,[$q,'%'.$q.'%',$statut,$statut]);
 }
}
