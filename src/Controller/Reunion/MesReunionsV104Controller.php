<?php
namespace App\Controller\Reunion;
use App\Entity\User;
use App\Entity\Reunion\Reunion;
use App\Entity\Reunion\ParticipantReunion;
use App\Repository\Reunion\ParticipantReunionRepository;
use App\Service\Reunion\ConsultationParticipantsV104;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response,BinaryFileResponse};
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[Route('/mon-espace/reunions')]
#[IsGranted('ROLE_USER')]
final class MesReunionsV104Controller extends AbstractController {
 public function __construct(private ParticipantReunionRepository $participants,private ConsultationParticipantsV104 $consultation,#[Autowire('%kernel.project_dir%')]private string $racine,#[Autowire('%reunion_comptes_rendus%')]private string $dossier){}
 private function utilisateur(): User {$u=$this->getUser();if(!$u instanceof User||!$u->isActive()||$u->isBloque())throw $this->createAccessDeniedException();return $u;}
 private function presence(string $id): ParticipantReunion {
  if(!\Symfony\Component\Uid\Uuid::isValid($id))throw $this->createNotFoundException();
  $p=$this->participants->pourMonCompteReunion($this->utilisateur(),$id);if(!$p)throw $this->createNotFoundException('Réunion absente de vos participations.');return $p;
 }
 private function prive(Response $response): Response {$response->headers->set('Cache-Control','private, no-store');$response->headers->set('Referrer-Policy','no-referrer');return $response;}
 #[Route('',name:'app_mes_reunions_v104',methods:['GET'])]
 public function index(Request $request): Response {
  $user=$this->utilisateur();$page=max(1,$request->query->getInt('page',1));$total=$this->participants->compterMonCompte($user);$pages=max(1,(int)ceil($total/20));$page=min($page,$pages);
  return $this->prive($this->render('reunion/mes_reunions_v104.html.twig',['participations'=>$this->participants->pourMonCompte($user,$page),'page'=>$page,'pages'=>$pages,'total'=>$total]));
 }
 #[Route('/{id}',name:'app_mes_reunions_detail_v104',methods:['GET'])]
 public function detail(string $id,?\App\Service\Reunion\CompteRenduGenereV106 $cr=null): Response {
  $presence=$this->presence($id);$reunion=$presence->getReunion();
  return $this->prive($this->render('reunion/ma_reunion_detail_v104.html.twig',['reunion'=>$reunion,'presence'=>$presence,'participantsLecture'=>$this->consultation->liste($reunion),'crGenere'=>$cr?->informations($reunion)]));
 }
 #[Route('/{id}/compte-rendu-genere.pdf',name:'app_mes_reunions_cr_genere_v106',methods:['GET'])]
 public function genere(string $id,\App\Service\Reunion\CompteRenduGenereV106 $cr): Response {
  $r=$this->presence($id)->getReunion();return $this->prive(new Response($cr->contenu($r,true),200,['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="CITRAC-compte-rendu-genere.pdf"','X-Content-Type-Options'=>'nosniff']));
 }
 #[Route('/{id}/compte-rendu',name:'app_mes_reunions_cr_v104',methods:['GET'])]
 public function compteRendu(string $id): Response {
  $reunion=$this->presence($id)->getReunion();if(!$reunion->isCompteRenduConsultable())throw $this->createNotFoundException('Compte rendu non publié.');
  $name=(string)$reunion->getCompteRendu();if($name===''||basename($name)!==$name)throw $this->createNotFoundException();$path=$this->racine.'/public/'.$this->dossier.$name;
  if(!is_file($path))throw $this->createNotFoundException('Compte rendu indisponible.');
  return $this->prive(new BinaryFileResponse($path,200,['Content-Type'=>'application/pdf','Content-Disposition'=>'inline; filename="compte-rendu.pdf"','X-Content-Type-Options'=>'nosniff']));
 }
}
