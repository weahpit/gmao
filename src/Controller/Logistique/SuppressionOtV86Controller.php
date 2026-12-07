<?php
namespace App\Controller\Logistique;
use App\Entity\Logistique\Dossier;
use App\Service\Logistique\SuppressionOtV86;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
final class SuppressionOtV86Controller extends AbstractController {
 #[Route('/logistique/embarquements/{id}/supprimer',name:'logistique_ot_supprimer',methods:['GET','POST'])]
 public function supprimer(string $id,Request $r,EntityManagerInterface $em,SuppressionOtV86 $suppression): Response {
  $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');$this->denyAccessUnlessGranted('ROLE_ADMIN');
  if(!Uuid::isValid($id)||!($d=$em->find(Dossier::class,Uuid::fromString($id))))throw $this->createNotFoundException();
  if($r->isMethod('POST')){
   if(!$this->isCsrfTokenValid('ot_supprimer_'.$id,$r->request->getString('_token')))throw $this->createAccessDeniedException('Formulaire expiré.');
   try {$resultat=$suppression->supprimer($d,$r->request->getString('confirmation'),$r->request->getString('empreinte'));$this->addFlash('success','OT supprimé ; stocks restitués et documents associés retirés.');if($resultat['fichiers_restants'])$this->addFlash('warning','Nettoyage différé de fichiers : consulter le journal de suppression n° '.$resultat['journal'].'.');return $this->redirectToRoute('enregistrement_embarquement',[],303);}
   catch(\InvalidArgumentException $e){$this->addFlash('danger',$e->getMessage());}
   catch(\Throwable $e){$this->addFlash('danger','Suppression non validée. Vérifiez les dépendances et la migration V86 ; aucune restitution partielle de stocks.');}
   return $this->redirectToRoute('logistique_ot_supprimer',['id'=>$id],303);
  }
  $impacts=$suppression->impacts($d);return $this->render('logistique/gestion/supprimer_ot_v86.html.twig',['dossier'=>$d,'impacts'=>$impacts,'empreinte'=>hash('sha256',json_encode($impacts,JSON_THROW_ON_ERROR))]);
 }
}
