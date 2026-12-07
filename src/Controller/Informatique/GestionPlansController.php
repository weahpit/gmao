<?php
namespace App\Controller\Informatique;
use App\Entity\Informatique\{PlanLocalisation,ZonePlan,Materiel,JournalPlan};
use App\Service\Informatique\{AccesParc,GestionPlans};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
use Psr\Log\LoggerInterface;
#[Route('/maintenance/informatique/plans',name:'parc_it_plans_')]
final class GestionPlansController extends AbstractController {
 public function __construct(private EntityManagerInterface $em,private AccesParc $acces,private GestionPlans $gestionPlans,private LoggerInterface $logger) {}
 private function acces(bool $post=false): void { $this->denyAccessUnlessGranted($post?'IS_AUTHENTICATED_FULLY':'IS_AUTHENTICATED_REMEMBERED');$this->acces->exiger($this->acces->gestion()); }
 private function disponible(): bool {
  if($this->em->getConnection()->fetchOne('SELECT to_regclass(?)::text',['maintenance.it_journal_plan'])===null)return false;
  foreach([['it_materiel','photo_fichier'],['it_plan_localisation','archive'],['it_plan_localisation','fond_fichier'],['it_zone_plan','secteur']] as [$table,$col])if($this->em->getConnection()->fetchOne("SELECT 1 FROM information_schema.columns WHERE table_schema='maintenance' AND table_name=? AND column_name=?",[$table,$col])===false)return false;return true;
 }
 private function absent(): Response { return $this->render('informatique/plan_installation.html.twig',['gestion'=>true],new Response('',503)); }
 private function objet(string $classe,string $id): object { if(!Uuid::isValid($id))throw $this->createNotFoundException();return $this->em->find($classe,Uuid::fromString($id))??throw $this->createNotFoundException(); }
 private function csrf(Request $r,string $id): void { if(!$this->isCsrfTokenValid($id,$r->request->getString('_token')))throw $this->createAccessDeniedException('Formulaire expiré.'); }
 private function echec(\Throwable $e): void {
  if($e instanceof \Symfony\Component\Security\Core\Exception\AccessDeniedException)throw $e;
  if($e instanceof \DomainException)$this->addFlash('danger',$e->getMessage());
  else{$ref=bin2hex(random_bytes(5));$this->logger->error('Gestion plans '.$ref,['exception'=>$e]);$this->addFlash('danger','Opération non validée. Référence technique : '.$ref);}
 }
 #[Route('',name:'index',methods:['GET'])]
 public function index(Request $r): Response {
  $this->acces();if(!$this->disponible())return $this->absent();$total=$this->em->getRepository(PlanLocalisation::class)->count([]);$pages=max(1,(int)ceil($total/25));$page=min($pages,max(1,$r->query->getInt('page',1)));$plans=$this->em->getRepository(PlanLocalisation::class)->findBy([],['titre'=>'ASC'],25,($page-1)*25);
  $stats=[];foreach($plans as $p){$count=(int)$this->em->getRepository(Materiel::class)->createQueryBuilder('m')->select('COUNT(m.id)')->join('m.zonePlan','z')->where('z.plan=:p')->setParameter('p',$p)->getQuery()->getSingleScalarResult();$stats[(string)$p->getId()]=['zones'=>$this->em->getRepository(ZonePlan::class)->count(['plan'=>$p]),'materiels'=>$count];}
  return $this->render('informatique/plans/index.html.twig',compact('plans','stats','total','pages','page')+['gestion'=>true]);
 }
 #[Route('/nouveau',name:'nouveau',methods:['GET','POST'],priority:20)]
 public function nouveau(Request $r): Response { return $this->formulairePlan(null,$r); }
 #[Route('/{id}/modifier',name:'modifier',methods:['GET','POST'])]
 public function modifier(string $id,Request $r): Response { $this->acces($r->isMethod('POST'));if(!$this->disponible())return $this->absent();return $this->formulairePlan($this->objet(PlanLocalisation::class,$id),$r); }
 private function formulairePlan(?PlanLocalisation $plan,Request $r): Response {
  $this->acces($r->isMethod('POST'));if(!$this->disponible())return $this->absent();$id=$plan?(string)$plan->getId():'nouveau';$erreur=null;
  $v=$plan?['code'=>$plan->getCode(),'titre'=>$plan->getTitre(),'source'=>$plan->getSource(),'largeur'=>$plan->getLargeur(),'hauteur'=>$plan->getHauteur(),'archive'=>$plan->isArchive()?'1':'']:['largeur'=>1600,'hauteur'=>900];
  if($r->isMethod('POST')){$this->csrf($r,'it_plan_'.$id);$v=$r->request->all();try{$p=$this->gestionPlans->plan($plan,$v,$r->files->get('fond'));$this->addFlash('success','Plan enregistré.');return $this->redirectToRoute('parc_it_plans_locaux',['id'=>$p->getId()],303);}catch(\Throwable $e){$this->echec($e);if(!$this->em->isOpen())return new Response('Écriture non validée : rechargez la page.',503);$plan=$id!=='nouveau'?$this->objet(PlanLocalisation::class,$id):null;}}
  return $this->render('informatique/plans/form.html.twig',compact('plan','id','v','erreur')+['gestion'=>true]);
 }
 #[Route('/{id}/locaux',name:'locaux',methods:['GET'])]
 public function locaux(string $id,Request $r): Response {
  $this->acces();if(!$this->disponible())return $this->absent();$plan=$this->objet(PlanLocalisation::class,$id);$total=$this->em->getRepository(ZonePlan::class)->count(['plan'=>$plan]);$pages=max(1,(int)ceil($total/25));$page=min($pages,max(1,$r->query->getInt('page',1)));$zones=$this->em->getRepository(ZonePlan::class)->findBy(['plan'=>$plan],['secteur'=>'ASC','libelle'=>'ASC','id'=>'ASC'],25,($page-1)*25);$effectifs=[];foreach($zones as $z)$effectifs[(string)$z->getId()]=$this->em->getRepository(Materiel::class)->count(['zonePlan'=>$z]);
  return $this->render('informatique/plans/locaux.html.twig',compact('plan','zones','effectifs','total','pages','page')+['gestion'=>true]);
 }
 #[Route('/{id}/local/nouveau',name:'local_nouveau',methods:['GET','POST'])]
 public function nouveauLocal(string $id,Request $r): Response { $this->acces($r->isMethod('POST'));if(!$this->disponible())return $this->absent();return $this->formulaireLocal($this->objet(PlanLocalisation::class,$id),null,$r); }
 #[Route('/local/{id}/modifier',name:'local_modifier',methods:['GET','POST'])]
 public function modifierLocal(string $id,Request $r): Response { $this->acces($r->isMethod('POST'));if(!$this->disponible())return $this->absent();$z=$this->objet(ZonePlan::class,$id);return $this->formulaireLocal($z->getPlan(),$z,$r); }
 private function formulaireLocal(PlanLocalisation $plan,?ZonePlan $zone,Request $r): Response {
  $id=$zone?(string)$zone->getId():'nouveau_'.$plan->getId();
  $v=$zone?['code'=>$zone->getCode(),'libelle'=>$zone->getLibelle(),'secteur'=>$zone->getSecteur(),'x'=>$zone->getX()/100,'y'=>$zone->getY()/100,'largeur'=>$zone->getLargeur()/100,'hauteur'=>$zone->getHauteur()/100]:['x'=>0,'y'=>0,'largeur'=>10,'hauteur'=>10];
  if($r->isMethod('POST')){$this->csrf($r,'it_zone_'.$id);$v=$r->request->all();try{$z=$this->gestionPlans->zone($plan,$zone,$v);$this->addFlash('success','Local enregistré ; localisations liées actualisées si nécessaire.');return $this->redirectToRoute('parc_it_plans_local_position',['id'=>$z->getId()],303);}catch(\Throwable $e){$this->echec($e);if(!$this->em->isOpen())return new Response('Écriture non validée : rechargez la page.',503);$plan=$this->objet(PlanLocalisation::class,(string)$plan->getId());$zone=$zone?$this->objet(ZonePlan::class,(string)$zone->getId()):null;}}
  $secteurs=$this->em->getConnection()->fetchFirstColumn("SELECT DISTINCT secteur FROM maintenance.it_zone_plan WHERE secteur IS NOT NULL AND secteur<>'' ORDER BY secteur"); if(!empty($v['secteur'])&&!in_array($v['secteur'],$secteurs,true))$secteurs[]=$v['secteur'];
  return $this->render('informatique/plans/local_form.html.twig',compact('plan','zone','id','v','secteurs')+['gestion'=>true]);
 }
 #[Route('/local/{id}/position',name:'local_position',methods:['GET','POST'])]
 public function positionLocal(string $id,Request $r): Response {
  $this->acces($r->isMethod('POST'));if(!$this->disponible())return $this->absent();$zone=$this->objet(ZonePlan::class,$id);$plan=$zone->getPlan();
  if($r->isMethod('POST')){
   $this->csrf($r,'it_position_'.$id);
   try{$this->gestionPlans->deplacerRectangle($zone,$r->request->all());$this->addFlash('success','Position du local enregistrée. Les matériels et affectations restent inchangés.');}
   catch(\Throwable $e){$this->echec($e);}
   return $this->redirectToRoute('parc_it_plans_local_position',['id'=>$id],303);
  }
  $zones=$this->em->getRepository(ZonePlan::class)->findBy(['plan'=>$plan],['y'=>'ASC','x'=>'ASC']);
  $rectangleAttendu=implode(',',[$zone->getX(),$zone->getY(),$zone->getLargeur(),$zone->getHauteur()]);
  $response=$this->render('informatique/plans/position.html.twig',compact('zone','plan','zones','id','rectangleAttendu')+['gestion'=>true,'positionPlanActif'=>true]);$response->headers->set('Cache-Control','private, no-store');return $response;
 }
 #[Route('/{id}/supprimer',name:'supprimer',methods:['GET','POST'])]
 public function supprimer(string $id,Request $r): Response { return $this->suppression($r,PlanLocalisation::class,$id); }
 #[Route('/local/{id}/supprimer',name:'local_supprimer',methods:['GET','POST'])]
 public function supprimerLocal(string $id,Request $r): Response { return $this->suppression($r,ZonePlan::class,$id); }
 private function suppression(Request $r,string $classe,string $id): Response {
  $this->acces($r->isMethod('POST'));if(!$this->disponible())return $this->absent();$objet=$this->objet($classe,$id);$local=$objet instanceof ZonePlan;
  $plan=$local?$objet->getPlan():$objet;$code=$objet->getCode();
  if($r->isMethod('POST')){$this->csrf($r,'it_supprimer_'.$id);try{if($r->request->getString('confirmation')!=='SUPPRIMER '.$code)throw new \DomainException('Saisissez exactement SUPPRIMER '.$code);if($local)$this->gestionPlans->supprimerZone($objet);else $this->gestionPlans->supprimerPlan($objet);$this->addFlash('success','Suppression enregistrée ; historique conservé.');return $this->redirectToRoute($local?'parc_it_plans_locaux':'parc_it_plans_index',$local?['id'=>$plan->getId()]:[],303);}catch(\Throwable $e){$this->echec($e);return $this->redirectToRoute($local?'parc_it_plans_local_supprimer':'parc_it_plans_supprimer',['id'=>$id],303);}}
  return $this->render('informatique/plans/supprimer.html.twig',compact('objet','local','plan','id','code')+['gestion'=>true]);
 }
 #[Route('/journal',name:'journal',methods:['GET'],priority:20)]
 public function journal(Request $r): Response {
  $this->acces();if(!$this->disponible())return $this->absent();$total=$this->em->getRepository(JournalPlan::class)->count([]);$pages=max(1,(int)ceil($total/30));$page=min($pages,max(1,$r->query->getInt('page',1)));$journal=$this->em->getRepository(JournalPlan::class)->findBy([],['creeLe'=>'DESC'],30,($page-1)*30);
  return $this->render('informatique/plans/journal.html.twig',compact('journal','total','pages','page')+['gestion'=>true]);
 }
}
