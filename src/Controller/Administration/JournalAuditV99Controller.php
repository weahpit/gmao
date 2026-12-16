<?php
namespace App\Controller\Administration;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
final class JournalAuditV99Controller extends AbstractController
{
 public function __construct(private EntityManagerInterface $em) {}
 #[Route('/administration/activites',name:'citrac_activites',methods:['GET'])]
 #[Route('/administration/journal-audit',name:'citrac_journal_audit',methods:['GET'])]
 public function index(Request $r,\App\Service\Administration\NomsJournalV119 $noms): Response {
  if(!$this->isGranted('ROLE_ADMIN')&&!$this->isGranted('ROLE_DG')&&!$this->isGranted('ROLE_DR')&&!$this->isGranted('ROLE_DL'))throw $this->createAccessDeniedException('Journal réservé à l’administrateur et à la Direction.');
  $db=$this->em->getConnection();
  if(!$db->fetchOne("SELECT to_regclass('public.citrac_activite')::text") || !$db->fetchOne("SELECT to_regprocedure('public.citrac_audit_v99()')::text"))return $this->render('audit/index_v99.html.twig',['installation'=>false,'lignes'=>[],'total'=>0,'pages'=>1,'page'=>1,'filtres'=>[],'modules'=>[]],new Response('',503));
  $filtres=['acteur'=>mb_substr(trim($r->query->getString('acteur')),0,180),'module'=>mb_substr(trim($r->query->getString('module')),0,80),'action'=>$r->query->getString('action'),'objet'=>mb_substr(trim($r->query->getString('objet')),0,100),'du'=>$r->query->getString('du'),'au'=>$r->query->getString('au')];
  $where=[];$params=[];
  if($filtres['acteur']!==''){$where[]='acteur ILIKE ?';$params[]='%'.$filtres['acteur'].'%';}
  if($filtres['module']!==''){$where[]='module=?';$params[]=$filtres['module'];}
  if(in_array($filtres['action'],['CREATION','MODIFICATION','SUPPRESSION','LECTURE','OPERATION','CONNEXION','DECONNEXION','ECHEC_CONNEXION','ACCES_REFUSE','ERREUR'],true)){$where[]='action=?';$params[]=$filtres['action'];}else $filtres['action']='';
  if($filtres['objet']!==''){$where[]="(entite ILIKE ? OR reference_id ILIKE ?)";$params[]='%'.$filtres['objet'].'%';$params[]='%'.$filtres['objet'].'%';}
  foreach(['du','au'] as $key){$date=\DateTimeImmutable::createFromFormat('!Y-m-d',$filtres[$key]);if(!$date||$date->format('Y-m-d')!==$filtres[$key]){$filtres[$key]='';continue;}$where[]=$key==='du'?'cree_le >= ?':'cree_le < ?';$params[]=($key==='au'?$date->modify('+1 day'):$date)->format('Y-m-d H:i:s');}
  $sql=$where?' WHERE '.implode(' AND ',$where):'';$total=(int)$db->fetchOne('SELECT COUNT(*) FROM public.citrac_activite'.$sql,$params);$pages=max(1,(int)ceil($total/50));$page=min($pages,max(1,$r->query->getInt('page',1)));
  $lignes=$db->fetchAllAssociative('SELECT * FROM public.citrac_activite'.$sql.' ORDER BY cree_le DESC,id DESC LIMIT 50 OFFSET '.(($page-1)*50),$params);
  foreach($lignes as &$ligne)$ligne['details']=is_array($ligne['details'])?$ligne['details']:(json_decode($ligne['details'],true)??[]);unset($ligne);
  $lignes=$noms->enrichir($lignes);
  $graphique=$this->isGranted('ROLE_ADMIN')||$this->isGranted('ROLE_DR')||$this->isGranted('ROLE_DL');$activites=[];$maximum=1;
  if($graphique){$gs=$sql.($sql?' AND ':' WHERE ')."cree_le >= timezone('UTC',now()) - interval '30 days'";
   $activites=$db->fetchAllAssociative("SELECT to_char(cree_le,'YYYY-MM-DD') AS jour,module,COUNT(*) AS nombre FROM public.citrac_activite".$gs.' GROUP BY 1,module ORDER BY 1 DESC,module',$params);
   foreach($activites as &$a){$a['nombre']=(int)$a['nombre'];$maximum=max($maximum,$a['nombre']);}unset($a);foreach($activites as &$a)$a['largeur']=round(100*$a['nombre']/$maximum,2);unset($a);
  }
  $modules=$db->fetchFirstColumn('SELECT DISTINCT module FROM public.citrac_activite ORDER BY module');
  $response=$this->render('audit/index_v99.html.twig',compact('lignes','total','pages','page','filtres','modules','graphique','activites')+['installation'=>true]);$response->headers->set('Cache-Control','private, no-store');return $response;
 }
}
