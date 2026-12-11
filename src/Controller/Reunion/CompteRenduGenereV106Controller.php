<?php
namespace App\Controller\Reunion;
use App\Service\Reunion\{CompteRenduGenereV106,RubriquesReunionV101};
use App\Repository\Reunion\ReunionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
final class CompteRenduGenereV106Controller extends AbstractController {
 #[Route('/admin/reunions/{id}/cr-genere',name:'reu_cr_genere_v106',methods:['POST'])]
 public function modifier(string $id,Request $request,ReunionRepository $repo,CompteRenduGenereV106 $cr,\Psr\Log\LoggerInterface $logger): Response {
  if(!Uuid::isValid($id))throw $this->createNotFoundException();$r=$repo->find($id)??throw $this->createNotFoundException();
  $this->denyAccessUnlessGranted('IS_AUTHENTICATED_REMEMBERED');if(!$this->isGranted('ROLE_ADMIN')&&!$this->isGranted('ROLE_RESP_AQ'))throw $this->createAccessDeniedException();
  if(!$this->isCsrfTokenValid('cr_genere_'.$id,$request->request->getString('_token')))throw $this->createAccessDeniedException('Formulaire expiré.');
  try{match($request->request->getString('action')){'generer'=>$cr->generer($r),'publier'=>$cr->publier($r,true,$request->request->getInt('revision')),'retirer'=>$cr->publier($r,false,$request->request->getInt('revision')),default=>throw new \DomainException('Action inconnue.')};$this->addFlash('success',$request->request->getString('action')==='generer'?'Compte rendu généré. Relisez-le puis publiez-le pour les participants.':'Publication du compte rendu généré mise à jour.');}
  catch(\DomainException $e){$this->addFlash('danger',$e->getMessage());}catch(\Symfony\Component\Security\Core\Exception\AccessDeniedException $e){throw $e;}catch(\Throwable $e){$reference=bin2hex(random_bytes(5));$logger->error('Compte rendu généré indisponible',['reference'=>$reference,'reunion'=>$id,'action'=>$request->request->getString('action'),'exception'=>$e]);$this->addFlash('danger','Génération non validée. Vérifiez TCPDF, les migrations et le journal serveur. Le CR précédent est conservé. Référence : '.$reference);}
  return $this->redirectToRoute('app_admin_reunions_detail',['id'=>$id],303);
 }
 #[Route('/admin/reunions/{id}/cr-genere.pdf',name:'reu_cr_genere_pdf_v106',methods:['GET'])]
 public function telecharger(string $id,ReunionRepository $repo,CompteRenduGenereV106 $cr): Response {
  if(!Uuid::isValid($id))throw $this->createNotFoundException();$r=$repo->find($id)??throw $this->createNotFoundException();return new Response($cr->contenu($r),200,['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="CITRAC-compte-rendu-genere.pdf"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
 }
 #[Route('/admin/reunions/{id}/invitations-programmer',name:'reu_invitations_v106',methods:['POST'])]
 public function inviter(string $id,Request $request,ReunionRepository $repo,RubriquesReunionV101 $rubriques,EntityManagerInterface $em,\Psr\Log\LoggerInterface $logger): Response {
  if(!Uuid::isValid($id))throw $this->createNotFoundException();$r=$repo->find($id)??throw $this->createNotFoundException();$rubriques->autoriser($r,true);
  if(!$this->isCsrfTokenValid('inviter_'.$id,$request->request->getString('_token')))throw $this->createAccessDeniedException();
  $db=$em->getConnection();$db->beginTransaction();try{$state=$db->fetchAssociative('SELECT statut,rubriques_verrouillees FROM public.reunion WHERE id=? FOR UPDATE',[$id]);if(!$state||$state['statut']!=='en_attente'||in_array($state['rubriques_verrouillees'],[true,1,'1','t','true'],true))throw new \DomainException('Les invitations de préparation ne sont programmables qu’avant l’ouverture initiale des inscriptions.');if(!$rubriques->installe())throw new \DomainException('Appliquez la migration V101.');$n=$rubriques->inviter($r,true);$em->flush();$db->commit();$this->addFlash($n?'success':'warning',$n?$n.' nouvelle(s) invitation(s) programmée(s).':'Aucun nouveau destinataire actif. Vérifiez Envoi Invitation Réunion.');}
  catch(\DomainException $e){if($db->isTransactionActive())$db->rollBack();$this->addFlash('danger',$e->getMessage());}catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();$logger->error('Programmation invitations refusée',['exception'=>$e]);$this->addFlash('danger','Invitations non programmées. La réunion est conservée ; consultez le journal serveur.');}
  return $this->redirectToRoute('app_admin_reunions_detail',['id'=>$id],303);
 }
}
