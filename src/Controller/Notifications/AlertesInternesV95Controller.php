<?php
namespace App\Controller\Notifications;
use App\Entity\Reunion\Reunion;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
final class AlertesInternesV95Controller extends AbstractController
{
 public function __construct(private EntityManagerInterface $em){}
 private function user(): User {
  $this->denyAccessUnlessGranted('IS_AUTHENTICATED_REMEMBERED');$u=$this->getUser();
  if(!$u instanceof User||!$u->isActive()||$u->isBloque())throw $this->createAccessDeniedException();return $u;
 }
 #[Route('/notifications/internes',name:'citrac_alertes_liste',methods:['GET'])]
 public function index(): Response {
  $u=$this->user();$db=$this->em->getConnection();
  if(!$db->fetchOne("SELECT to_regclass('public.citrac_alerte_interne')"))return $this->json(['indisponible'=>true,'non_lues'=>0,'data'=>[]]);
  $rows=$db->fetchAllAssociative('SELECT id,titre,code,cree_le,lu_le FROM public.citrac_alerte_interne WHERE user_id=? ORDER BY (lu_le IS NULL) DESC,cree_le DESC LIMIT 50',[(string)$u->getId()]);
  foreach($rows as &$r){$r['lire']=$this->generateUrl('citrac_alertes_lire',['id'=>$r['id']]);$r['ouvrir']=$this->generateUrl('citrac_alertes_ouvrir',['id'=>$r['id']]);$r['token']=$this->container->get('security.csrf.token_manager')->getToken('alerte_'.$r['id'])->getValue();}
  $response=$this->json(['non_lues'=>(int)$db->fetchOne('SELECT COUNT(*) FROM public.citrac_alerte_interne WHERE user_id=? AND lu_le IS NULL',[(string)$u->getId()]),'data'=>$rows,'tout_lire'=>$this->generateUrl('citrac_alertes_tout_lire'),'token_tout_lire'=>$this->container->get('security.csrf.token_manager')->getToken('alertes_tout_lire')->getValue()]);$response->headers->set('Cache-Control','private, no-store');return $response;
 }
 #[Route('/notifications/internes/lire-tout',name:'citrac_alertes_tout_lire',methods:['POST'],priority:10)]
 public function readAll(Request $request): Response {
  $u=$this->user();if(!$this->isCsrfTokenValid('alertes_tout_lire',$request->request->getString('_token')))throw $this->createAccessDeniedException('Formulaire expiré.');
  $db=$this->em->getConnection();if(!$db->fetchOne("SELECT to_regclass('public.citrac_alerte_interne')"))return $this->json(['message'=>'Notifications indisponibles.'],503);
  $n=$db->executeStatement('UPDATE public.citrac_alerte_interne SET lu_le=? WHERE user_id=? AND lu_le IS NULL',[(new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->format('Y-m-d H:i:s'),(string)$u->getId()]);
  $response=$this->json(['marquees'=>$n]);$response->headers->set('Cache-Control','private, no-store');return $response;
 }
 #[Route('/notifications/internes/{id}/lire',name:'citrac_alertes_lire',methods:['POST'])]
 public function read(Request $request,string $id): Response {
  $u=$this->user();if(!Uuid::isValid($id))throw $this->createNotFoundException();
  if(!$this->isCsrfTokenValid('alerte_'.$id,$request->request->getString('_token')))throw $this->createAccessDeniedException('Formulaire expiré.');
  $db=$this->em->getConnection();if(!$db->fetchOne("SELECT to_regclass('public.citrac_alerte_interne')"))return $this->json(['message'=>'Notifications indisponibles.'],503);
  if(!$db->fetchOne('SELECT id FROM public.citrac_alerte_interne WHERE id=? AND user_id=?',[$id,(string)$u->getId()]))throw $this->createNotFoundException();
  $db->executeStatement('UPDATE public.citrac_alerte_interne SET lu_le=COALESCE(lu_le,?) WHERE id=? AND user_id=?',[(new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->format('Y-m-d H:i:s'),$id,(string)$u->getId()]);
  $response=$this->json(['lu'=>true]);$response->headers->set('Cache-Control','private, no-store');return $response;
 }
 #[Route('/notifications/internes/{id}/ouvrir',name:'citrac_alertes_ouvrir',methods:['POST'])]
 public function open(Request $request,string $id): Response {
  $u=$this->user();if(!Uuid::isValid($id))throw $this->createNotFoundException();
  if(!$this->isCsrfTokenValid('alerte_'.$id,$request->request->getString('_token')))throw $this->createAccessDeniedException('Formulaire expiré.');
  $db=$this->em->getConnection();$r=$db->fetchAssociative('SELECT * FROM public.citrac_alerte_interne WHERE id=? AND user_id=?',[$id,(string)$u->getId()]);if(!$r)throw $this->createNotFoundException();
  $db->executeStatement('UPDATE public.citrac_alerte_interne SET lu_le=COALESCE(lu_le,?) WHERE id=? AND user_id=?',[(new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->format('Y-m-d H:i:s'),$id,(string)$u->getId()]);
  if(str_starts_with($r['code'],'GM_')&&Uuid::isValid((string)$r['reference_id']))return $this->redirectToRoute('gmao_detail',['id'=>(string)$r['reference_id']],303);
  if(str_starts_with($r['code'],'REU_'))return $this->meeting($id);
  return $this->redirectToRoute('app_notification_consulter',['code'=>$r['code']],303);
 }
 #[Route('/notifications/reunion/{id}',name:'citrac_alerte_reunion',methods:['GET'])]
 public function meeting(string $id): Response {
  $u=$this->user();if(!Uuid::isValid($id))throw $this->createNotFoundException();$r=$this->em->getConnection()->fetchAssociative("SELECT reference_id FROM public.citrac_alerte_interne WHERE id=? AND user_id=? AND code LIKE 'REU_%'",[$id,(string)$u->getId()]);if(!$r||!Uuid::isValid($r['reference_id']))throw $this->createNotFoundException();
  $meeting=$this->em->getRepository(Reunion::class)->find($r['reference_id']);if(!$meeting)throw $this->createNotFoundException('Réunion supprimée.');
  if($this->isGranted('ROLE_ADMIN')||$this->isGranted('ROLE_RESP_AQ'))return $this->redirectToRoute('app_admin_reunions_detail',['id'=>(string)$meeting->getId()],303);
  $presence=$this->em->getRepository(\App\Entity\Reunion\ParticipantReunion::class)->pourMonCompteReunion($u,(string)$meeting->getId());
  if($presence)return $this->redirectToRoute('app_mes_reunions_detail_v104',['id'=>(string)$meeting->getId()],303);
  $response=$this->render('notifications/reunion_v95.html.twig',['reunion'=>$meeting]);$response->headers->set('Cache-Control','private, no-store');return $response;
 }
}
