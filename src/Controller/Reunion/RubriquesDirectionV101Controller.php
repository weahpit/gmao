<?php
namespace App\Controller\Reunion;
use App\Service\Reunion\{RubriquesReunionV101,DocumentsReunionV101,DiaporamaRubriquesV101};
use App\Repository\Reunion\ReunionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response,BinaryFileResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
final class RubriquesDirectionV101Controller extends AbstractController {
 #[Route('/admin/reunions/{id}/rubriques',name:'reu_rubriques_direction',methods:['GET','POST'])]
 public function index(string $id,Request $r,ReunionRepository $repo,RubriquesReunionV101 $rubriques,DocumentsReunionV101 $documents): Response {
  if(!Uuid::isValid($id))throw $this->createNotFoundException();$reunion=$repo->find($id)??throw $this->createNotFoundException();$rubriques->autoriser($reunion,!$r->isMethodSafe());$erreur=null;
  if(!$rubriques->installe())return new Response('Appliquer la migration Réunions V101.',503);
  if($r->isMethod('POST')){
   if(!$this->isCsrfTokenValid('rubriques_admin_'.$id,$r->request->getString('_token')))throw $this->createAccessDeniedException('Formulaire expiré.');
   try{
    if($r->request->getString('action')==='corriger'){$invite=$r->request->getString('invitation');if(!Uuid::isValid($invite))throw new \DomainException('Participant invalide.');$rubriques->corriger($reunion,$invite,$r->request->all());}
    elseif($r->request->getString('action')==='document'){$f=$r->files->get('document');if(!$f instanceof \Symfony\Component\HttpFoundation\File\UploadedFile)throw new \DomainException('Choisissez un fichier.');$documents->charger($reunion,$f,$r->request->getString('logo')==='1');}
    else throw new \DomainException('Action inconnue.');return $this->redirectToRoute('reu_rubriques_direction',['id'=>$id],303);
   }catch(\DomainException $e){$erreur=$e->getMessage();}
  }
  $response=$this->render('reunion/rubriques_direction_v101.html.twig',['reunion'=>$reunion,'invitations'=>$rubriques->invitations($reunion),'documents'=>$documents->liste($reunion),'erreur'=>$erreur,'logoDisponible'=>$documents->logo($reunion)!==null],new Response('',$erreur?422:200));$response->headers->set('Cache-Control','private, no-store');return $response;
 }
 #[Route('/admin/reunions/{id}/rubriques.ppsx',name:'reu_rubriques_ppsx',methods:['GET'])]
 public function ppsx(string $id,ReunionRepository $repo,RubriquesReunionV101 $rubriques,DocumentsReunionV101 $documents,DiaporamaRubriquesV101 $export): Response {
  if(!Uuid::isValid($id))throw $this->createNotFoundException();$r=$repo->find($id)??throw $this->createNotFoundException();$rubriques->autoriser($r);$logo=$documents->logo($r);if(!$logo)throw new \Symfony\Component\HttpKernel\Exception\HttpException(422,'Chargez le logo PNG/JPEG de la société avant de générer le diaporama.');
  try{$content=$export->generer($r,$rubriques->invitations($r),$logo);}catch(\DomainException $e){throw new \Symfony\Component\HttpKernel\Exception\HttpException(422,$e->getMessage());}return new Response($content,200,['Content-Type'=>'application/vnd.openxmlformats-officedocument.presentationml.slideshow','Content-Disposition'=>'attachment; filename="CITRAC-rubriques.ppsx"','Cache-Control'=>'private, no-store']);
 }
 #[Route('/admin/reunions/{id}/rubriques/document/{document}',name:'reu_rubriques_document',methods:['GET'])]
 public function document(string $id,string $document,ReunionRepository $repo,RubriquesReunionV101 $rubriques,DocumentsReunionV101 $documents): BinaryFileResponse {
  if(!Uuid::isValid($id)||!Uuid::isValid($document))throw $this->createNotFoundException();$r=$repo->find($id)??throw $this->createNotFoundException();$rubriques->autoriser($r);[$path,$row]=$documents->fichier($r,$document);$response=$this->file($path,$row['nom']);$response->headers->set('Cache-Control','private, no-store');$response->headers->set('X-Content-Type-Options','nosniff');return $response;
 }
}
