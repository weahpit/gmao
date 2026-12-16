<?php
namespace App\Controller\Reunion;
use App\Service\Reunion\RubriquesReunionV101;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
final class ProfilRubriquesV119Controller extends AbstractController {
 #[Route('/reunions/mes-rubriques',name:'reu_mes_rubriques_v119',methods:['GET','POST'])]
 public function index(Request $r,RubriquesReunionV101 $service,\Psr\Log\LoggerInterface $logger):Response {
  $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');$u=$this->getUser();if(!$u instanceof \App\Entity\User)throw $this->createAccessDeniedException();
  if(!$service->installe())return new Response('Appliquez les migrations Réunions V101 et V119.',503);
  $email=(string)$u->getEmail();$profil=$service->profilParticipantV119($email);$erreur=null;
  if($r->isMethod('POST')){if(!$this->isCsrfTokenValid('profil_rubriques_v119',$r->request->getString('_token')))throw $this->createAccessDeniedException('Formulaire expiré.');try{$service->modifierProfilV119($email,$r->request->all());$this->addFlash('success','Rubriques enregistrées pour les prochaines invitations.');return $this->redirectToRoute('reu_mes_rubriques_v119',[],303);}catch(\DomainException $e){$erreur=$e->getMessage();}catch(\Throwable $e){$logger->error('Profil rubriques V119',['exception'=>$e]);$erreur='Profil non enregistré. Vérifiez les migrations et le journal serveur.';}}
  $response=$this->render('reunion/profil_v119.html.twig',['profil'=>$profil,'erreur'=>$erreur],new Response('',$erreur?422:200));$response->headers->set('Cache-Control','private, no-store');return $response;
 }
}
