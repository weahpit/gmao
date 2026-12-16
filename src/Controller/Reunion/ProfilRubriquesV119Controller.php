<?php
namespace App\Controller\Reunion;
use App\Service\Reunion\RubriquesReunionV101;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
final class ProfilRubriquesV119Controller extends AbstractController {
 /** Page de l’espace personnel : jamais de refus brutal, un message clair à la place. */
 #[Route('/mon-espace/mes-rubriques',name:'reu_mes_rubriques_v119',methods:['GET','POST'])]
 #[Route('/reunions/mes-rubriques',name:'reu_mes_rubriques_legacy_v119',methods:['GET','POST'])]
 public function index(Request $r,RubriquesReunionV101 $service,\Psr\Log\LoggerInterface $logger):Response {
  $this->denyAccessUnlessGranted('ROLE_USER');
  $u=$this->getUser();if(!$u instanceof \App\Entity\User)throw $this->createAccessDeniedException();
  $email=(string)$u->getEmail();$profil=null;$erreur=null;$indisponible=null;
  try {
   if(!$service->installe()){$indisponible='Le module Réunions n’est pas encore installé. Appliquez les migrations V101 puis V119, ou demandez à l’administrateur.';}
   else{$profil=$service->profilCompte($email);}
  } catch(\Throwable $e) {$logger->error('Ouverture Mes rubriques impossible',['exception'=>$e]);$indisponible='La page est momentanément indisponible. Réessayez après vérification des migrations et du journal serveur.';}
  if($profil&&$r->isMethod('POST')){
   if(!$this->isCsrfTokenValid('profil_rubriques_v119',$r->request->getString('_token'))){$erreur='Formulaire expiré : rechargez la page avant de valider.';}
   elseif($profil['migration_requise']){$erreur='Enregistrement impossible : appliquez la migration V119 (colonne de révision des profils).';}
   else{
    try{$service->modifierProfilV119($email,$r->request->all());$this->addFlash('success','Rubriques enregistrées pour vos prochaines invitations.');return $this->redirectToRoute('reu_mes_rubriques_v119',[],303);}
    catch(\DomainException $e){$erreur=$e->getMessage();}
    catch(\Throwable $e){$logger->error('Enregistrement Mes rubriques impossible',['exception'=>$e]);$erreur='Profil non enregistré. Vérifiez les migrations et le journal serveur.';}
   }
   try{$profil=$service->profilCompte($email);}catch(\Throwable $e){$indisponible='La page est momentanément indisponible.';}
  }
  $response=$this->render('reunion/profil_v119.html.twig',['profil'=>$profil,'erreur'=>$erreur,'indisponible'=>$indisponible,'invite'=>$profil!==null],new Response('',$erreur?422:200));
  $response->headers->set('Cache-Control','private, no-store');$response->headers->set('Referrer-Policy','no-referrer');return $response;
 }
}
