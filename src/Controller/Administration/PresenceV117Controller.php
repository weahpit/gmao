<?php
namespace App\Controller\Administration;
use App\Service\Administration\ActivitePresenceV117;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response,JsonResponse};
use Symfony\Component\Routing\Attribute\Route;
final class PresenceV117Controller extends AbstractController {
 public function __construct(private ActivitePresenceV117 $suivi){}
 private function autoriser():void {if(!$this->isGranted('ROLE_ADMIN')&&!$this->isGranted('ROLE_DG'))throw $this->createAccessDeniedException('Présence réservée à l’administration et à la Direction.');}
 private function filtres(Request $r):array {$q=mb_substr(trim($r->query->getString('q')),0,100);$statut=$r->query->getString('statut');if(!in_array($statut,['connecte','inactif','deconnecte'],true))$statut='';return compact('q','statut');}
 #[Route('/administration/personnes',name:'citrac_personnes',methods:['GET'])]
 #[Route('/administration/personnes-connectees',name:'citrac_presence',methods:['GET'])]
 public function index(Request $r):Response {$this->autoriser();$installation=$this->suivi->disponible();$filtres=$this->filtres($r);$personnes=$installation?$this->suivi->personnes(...array_values($filtres)):[];$response=$this->render('audit/presence_v117.html.twig',compact('installation','filtres','personnes'));$response->headers->set('Cache-Control','private, no-store');return $response;}
 #[Route('/administration/personnes-connectees/donnees',name:'citrac_presence_donnees',methods:['GET'])]
 public function donnees(Request $r):JsonResponse {$this->autoriser();if(!$this->suivi->disponible())return $this->json(['erreur'=>'Migration V117 requise'],503);$f=$this->filtres($r);$resp=$this->json(['personnes'=>$this->suivi->personnes(...array_values($f))]);$resp->headers->set('Cache-Control','private, no-store');return $resp;}
 #[Route('/presence/notifications',name:'citrac_presence_notifications',methods:['GET'])]
 public function notifications(Request $r):JsonResponse {
  $u=$this->getUser();if(!$u||!method_exists($u,'getId')||!$u->getId())throw $this->createAccessDeniedException();
  if(!$this->suivi->disponibleV118())return $this->json(['curseur'=>0,'evenements'=>[]]);
  $v=$r->query->get('depuis');$depuis=is_string($v)&&preg_match('/^[0-9]{1,18}$/D',$v)?(int)$v:null;
  $resp=$this->json($this->suivi->notifications($depuis,(string)$u->getId()));$resp->headers->set('Cache-Control','private, no-store');return $resp;
 }
 #[Route('/presence/battement' ,name:'citrac_presence_battement',methods:['POST'])]
 #[Route('/presence/signal',name:'citrac_presence_signal',methods:['POST'])]
 public function signal(Request $r):Response {$u=$this->getUser();if(!$u)throw $this->createAccessDeniedException();if(!$this->isCsrfTokenValid('presence_v117',$r->request->getString('_token')))return new Response('',403);$this->suivi->signal($r,$u,max(0,min(86400,$r->request->getInt('inactivite',86400))));$resp=new Response('',204);$resp->headers->set('Cache-Control','private, no-store');return $resp;}
}
