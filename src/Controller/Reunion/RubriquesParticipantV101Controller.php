<?php
namespace App\Controller\Reunion;
use App\Service\Reunion\RubriquesReunionV101;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
final class RubriquesParticipantV101Controller extends AbstractController {
 #[Route('/presence/rubriques/{token}',name:'reu_rubriques_personnelles',methods:['GET','POST'],requirements:['token'=>'[a-f0-9]{64}'])]
 public function index(string $token,Request $r,RubriquesReunionV101 $rubriques): Response {
  $fiche=$rubriques->personnelle($token);$erreur=null;
  if($r->isMethod('POST')){
   if(!$this->isCsrfTokenValid('rubriques_'.$fiche['id'],$r->request->getString('_token')))throw $this->createAccessDeniedException('Formulaire expiré.');
   try{$rubriques->validerParticipant($token,$r->request->all());return $this->redirectToRoute('reu_rubriques_personnelles',['token'=>$token],303);}catch(\DomainException $e){$erreur=$e->getMessage();}
   $fiche=$rubriques->personnelle($token);
  }
  if($fiche['defini_le']&&!$fiche['lignes'])$fiche['lignes']=array_map(static fn($s)=>['rubrique'=>$s,'valeur'=>'','observation'=>'','additif'=>''],$fiche['rubriques']);
  $response=$this->render('reunion/rubriques_personnelles_v101.html.twig',['fiche'=>$fiche,'erreur'=>$erreur,'v'=>$r->isMethod('POST')?$r->request->all():[]],new Response('',$erreur?422:200));
  $response->headers->set('Cache-Control','private, no-store');$response->headers->set('Referrer-Policy','no-referrer');$response->headers->set('X-Robots-Tag','noindex, nofollow');return $response;
 }
}
