<?php
namespace App\Controller\Reunion;
use App\Service\Reunion\{RubriquesReunionV101,DocumentsReunionV101,DiaporamaRubriquesV101,OrdrePassageV105};
use App\Repository\Reunion\ReunionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response,BinaryFileResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
final class RubriquesDirectionV101Controller extends AbstractController {
 #[Route('/admin/reunions/{id}/rubriques',name:'reu_rubriques_direction',methods:['GET','POST'])]
 public function index(string $id,Request $r,ReunionRepository $repo,RubriquesReunionV101 $rubriques,DocumentsReunionV101 $documents,OrdrePassageV105 $ordre,\Psr\Log\LoggerInterface $logger): Response {
  if(!Uuid::isValid($id))throw $this->createNotFoundException();$reunion=$repo->find($id)??throw $this->createNotFoundException();$rubriques->autoriser($reunion,!$r->isMethodSafe(),$r->request->getString('action')==='ordre');$erreur=null;
  if(!$rubriques->installe())return new Response('Appliquer la migration Réunions V101.',503);
  if($r->isMethod('POST')){
   if(!$this->isCsrfTokenValid('rubriques_admin_'.$id,$r->request->getString('_token')))throw $this->createAccessDeniedException('Formulaire expiré.');
   try{
    if($r->request->getString('action')==='corriger'){$invite=$r->request->getString('invitation');if(!Uuid::isValid($invite))throw new \DomainException('Participant invalide.');$rubriques->corriger($reunion,$invite,$r->request->all());}
    elseif($r->request->getString('action')==='renvoyer'){$invite=$r->request->getString('invitation');if($invite!==''&&!Uuid::isValid($invite))throw new \DomainException('Invitation invalide.');$nb=$rubriques->renvoyerV119($reunion,$invite?:null);$this->addFlash('success',sprintf('%d invitation(s) mise(s) en file d’envoi. Contributions conservées.',$nb));}
    elseif($r->request->getString('action')==='ordre'){$ordre->enregistrer($reunion,$r->request->all('ordre'));$this->addFlash('success','Ordre par défaut enregistré et appliqué aux listes et exports.');}
    elseif($r->request->getString('action')==='document'){$f=$r->files->get('document');if(!$f instanceof \Symfony\Component\HttpFoundation\File\UploadedFile)throw new \DomainException('Choisissez un fichier.');$documents->charger($reunion,$f,$r->request->getString('logo')==='1');}
    else throw new \DomainException('Action inconnue.');return $this->redirectToRoute('reu_rubriques_direction',['id'=>$id],303);
   }catch(\DomainException $e){$erreur=$e->getMessage();}catch(\Symfony\Component\Security\Core\Exception\AccessDeniedException $e){throw $e;}catch(\Throwable $e){$reference=bin2hex(random_bytes(5));$logger->error('Écriture rubriques refusée',['reference'=>$reference,'reunion'=>$id,'action'=>$r->request->getString('action'),'exception'=>$e]);$erreur='Enregistrement non validé. Vérifiez les migrations et le journal serveur. Référence : '.$reference;}
  }
  $response=$this->render('reunion/rubriques_direction_v101.html.twig',['reunion'=>$reunion,'invitations'=>$rubriques->invitations($reunion),'documents'=>$documents->liste($reunion),'erreur'=>$erreur,'logoDisponible'=>$documents->logo($reunion)!==null,'ordreDisponible'=>$ordre->installe()],new Response('',$erreur?422:200));$response->headers->set('Cache-Control','private, no-store');return $response;
 }
 #[Route('/admin/reunions/{id}/rubriques.pptx',name:'reu_rubriques_pptx',methods:['GET'])]
 #[Route('/admin/reunions/{id}/rubriques.ppsx',name:'reu_rubriques_ppsx',methods:['GET'])]
 public function ppsx(string $id,Request $request,ReunionRepository $repo,RubriquesReunionV101 $rubriques,DocumentsReunionV101 $documents,DiaporamaRubriquesV101 $export): Response {
  if(!Uuid::isValid($id))throw $this->createNotFoundException();$r=$repo->find($id)??throw $this->createNotFoundException();$rubriques->autoriser($r);if(!$rubriques->installe()){$request->attributes->set('_citrac_erreur_message_systeme','Symfony / Réunions : la migration V101 doit être appliquée avant l’export.');throw new \Symfony\Component\HttpKernel\Exception\HttpException(503,'Module Réunions incomplet.');}$logo=$documents->logo($r);if(!$logo){$request->attributes->set('_citrac_erreur_message_systeme','Symfony / Réunions : aucun logo société disponible. Chargez une image PNG ou JPEG dans Rubriques, corrections et documents.');throw new \Symfony\Component\HttpKernel\Exception\HttpException(422,'Logo société requis.');}
  $format=$request->attributes->get('_route')==='reu_rubriques_pptx'?'pptx':'ppsx';
  try{$content=$export->generer($r,$rubriques->invitations($r),$logo,$format);}catch(\DomainException $e){$request->attributes->set('_citrac_erreur_message_systeme','Symfony / Réunions : '.$e->getMessage());throw new \Symfony\Component\HttpKernel\Exception\HttpException(422,$e->getMessage(),$e);}catch(\RuntimeException $e){$request->attributes->set('_citrac_erreur_message_systeme','Symfony / Réunions : export indisponible. Vérifiez le thème cacao, la lecture du logo et les droits d’écriture du stockage temporaire.');throw new \Symfony\Component\HttpKernel\Exception\HttpException(503,'Export Réunions indisponible.',$e);}return new Response($content,200,['Content-Type'=>'application/vnd.openxmlformats-officedocument.presentationml.'.($format==='pptx'?'presentation':'slideshow'),'Content-Disposition'=>'attachment; filename="CITRAC-rubriques.'.$format.'"','Cache-Control'=>'private, no-store']);
 }
 #[Route('/admin/reunions/{id}/rubriques/document/{document}',name:'reu_rubriques_document',methods:['GET'])]
 public function document(string $id,string $document,ReunionRepository $repo,RubriquesReunionV101 $rubriques,DocumentsReunionV101 $documents): BinaryFileResponse {
  if(!Uuid::isValid($id)||!Uuid::isValid($document))throw $this->createNotFoundException();$r=$repo->find($id)??throw $this->createNotFoundException();$rubriques->autoriser($r);[$path,$row]=$documents->fichier($r,$document);$response=$this->file($path,$row['nom']);$response->headers->set('Cache-Control','private, no-store');$response->headers->set('X-Content-Type-Options','nosniff');return $response;
 }
}
