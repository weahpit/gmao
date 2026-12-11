<?php
namespace App\Controller\Recherche;
use App\Entity\User;
use App\Service\Recherche\RechercheGlobaleV109;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
final class RechercheV109Controller extends AbstractController {
 private function utilisateur(): void {$this->denyAccessUnlessGranted('IS_AUTHENTICATED_REMEMBERED');$u=$this->getUser();if(!$u instanceof User||!$u->isActive()||$u->isBloque())throw $this->createAccessDeniedException();}
 private function prive(Response $r): Response {$r->headers->set('Cache-Control','private, no-store');$r->headers->set('X-Content-Type-Options','nosniff');return $r;}
 #[Route('/recherche/globale',name:'app_recherche_v109',methods:['GET'])]
 public function index(Request $r,RechercheGlobaleV109 $recherche): Response {$this->utilisateur();return $this->prive($this->json($recherche->rechercher($r->query->getString('q'),$r->query->getString('module'))));}
 #[Route('/recherche/fiche/{module}/{id}',name:'app_recherche_fiche_v109',methods:['GET'])]
 public function fiche(string $module,string $id,RechercheGlobaleV109 $recherche): Response {$this->utilisateur();$data=$recherche->fiche($module,$id);if(!$data)throw $this->createNotFoundException();return $this->prive($this->render('recherche/fiche_v109.html.twig',$data));}
 #[Route('/demande-achat/detail/{id}',name:'da_detail_recherche_v110',methods:['GET'])]
 public function demande(string $id,RechercheGlobaleV109 $recherche,\App\Repository\DemandeAchatRepository $repo): Response {
  $this->utilisateur();if(!$recherche->fiche('achats',$id))throw $this->createNotFoundException();$da=$repo->find($id);if(!$da)throw $this->createNotFoundException();
  return $this->prive($this->render('demande_achat/suivi.html.twig',['da'=>$da]));
 }
}
