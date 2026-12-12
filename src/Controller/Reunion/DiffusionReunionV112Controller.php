<?php
namespace App\Controller\Reunion;
use App\Entity\Reunion\{Reunion,ParticipantReunion};
use App\Repository\Reunion\ReunionRepository;
use App\Service\Reunion\{DiffusionReunionV112,TransportWhatsAppV112,RubriquesReunionV101,CompteRenduGenereV106};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
#[Route('/admin/reunions')]
#[IsGranted(new \Symfony\Component\ExpressionLanguage\Expression("is_granted('ROLE_ADMIN') or is_granted('ROLE_RESP_AQ')"))]
final class DiffusionReunionV112Controller extends AbstractController {
 public function __construct(private EntityManagerInterface $em,private RubriquesReunionV101 $rubriques,private DiffusionReunionV112 $diffusion){}
 private function reunion(string $id,ReunionRepository $repo): Reunion {$r=$repo->find($id);if(!$r)throw $this->createNotFoundException();$this->rubriques->autoriser($r,false);return $r;}
 private function csrf(Request $q,string $key): void {if(!$this->isCsrfTokenValid($key,$q->request->getString('_token')))throw $this->createAccessDeniedException('Session expirée.');}
 private function retour(string $id): Response {return $this->redirectToRoute('app_admin_reunions_detail',['id'=>$id],303);}
 #[Route('/{id}/contacts-exterieurs',name:'reunion_contacts_v112',methods:['POST'])]
 public function contact(string $id,Request $q,ReunionRepository $repo): Response {$r=$this->reunion($id,$repo);$this->csrf($q,'contact_v112_'.$id);try{$this->diffusion->ajouter($r,$q->request->all());$this->addFlash('success','Contact extérieur ajouté ; aucune présence n’est créée automatiquement.');}catch(\DomainException $e){$this->addFlash('danger',$e->getMessage());}return $this->retour($id);}
 #[Route('/{id}/participants/{participant}/email',name:'reunion_email_v112',methods:['POST'])]
 public function email(string $id,string $participant,Request $q,ReunionRepository $repo): Response {
  $r=$this->reunion($id,$repo);$this->csrf($q,'email_v112_'.$participant);$p=$this->em->getRepository(ParticipantReunion::class)->findOneBy(['id'=>$participant,'reunion'=>$r]);if(!$p)throw $this->createNotFoundException();
  try{$p->setEmail(DiffusionReunionV112::email($q->request->getString('email')));$this->em->flush();$this->addFlash('success','Email du participant mis à jour.');}catch(\DomainException $e){$this->addFlash('danger',$e->getMessage());}return $this->retour($id);
 }
 #[Route('/{id}/diffusion-cloture',name:'reunion_cloture_diffusion_v112',methods:['POST'])]
 public function cloture(string $id,Request $q,ReunionRepository $repo,CompteRenduGenereV106 $cr): Response {
  $r=$this->reunion($id,$repo);$this->csrf($q,'diffusion_v112_'.$id);try{
   $dest=$this->diffusion->presents($r,$q->request->all('participants'));$demande=$q->request->getString('demande');if(!preg_match('/^[a-f0-9]{32}$/D',$demande))throw new \DomainException('Rechargez le formulaire avant l’envoi.');
   $message=trim($q->request->getString('message'));if(mb_strlen($message)>4000)throw new \DomainException('Message : 4 000 caractères maximum.');$pdf=null;
   if($q->request->getString('joindre_cr')==='1'){
    $version=$q->request->getString('version_cr');if($version==='genere'){$info=$cr->informations($r);if(!$info||!$info['publie'])throw new \DomainException('Publiez le CR généré avant sa diffusion.');$pdf=$cr->contenu($r,true);}
    elseif($version==='charge'){if(!$r->getCompteRendu()||!$r->isCompteRenduPublie())throw new \DomainException('Publiez le PDF chargé avant sa diffusion.');$nom=$r->getCompteRendu();if(basename($nom)!==$nom)throw new \DomainException('Nom PDF invalide.');$path=$this->getParameter('kernel.project_dir').'/public/'.$this->getParameter('reunion_comptes_rendus').$nom;if(!is_file($path)||filesize($path)>15*1024*1024)throw new \DomainException('PDF absent ou supérieur à 15 Mo.');$pdf=file_get_contents($path);}
    else throw new \DomainException('Choisissez la version du compte rendu.');if(!is_string($pdf)||!str_starts_with($pdf,'%PDF-')||strlen($pdf)>15*1024*1024)throw new \DomainException('PDF invalide.');
   }
   $db=$this->em->getConnection();$db->beginTransaction();try {
   $this->em->refresh($r,\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);
   if(!$r->isCloturee()){$this->rubriques->autoriser($r,true,true);$this->rubriques->transition($r,Reunion::STATUT_CLOTUREE);}
   $lien=$this->generateUrl('app_presence_reunion',['jeton'=>$r->getJeton()],UrlGeneratorInterface::ABSOLUTE_URL);
   $texte='La réunion « '.$r->getTitre().' » est clôturée. Merci de votre participation.'.($message!==''?"\n\n".$message:'')."\n\nPage de la réunion : ".$lien.($pdf!==null?"\nCompte rendu publié joint.":'');
   $n=$this->diffusion->programmer($r,'EMAIL',$dest,['sujet'=>'CITRAC — Clôture : '.$r->getTitre(),'texte'=>$texte,'pdf'=>$pdf!==null?base64_encode($pdf):null],$this->getUser()->getUserIdentifier(),$demande);
   $db->commit();}catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();throw $e;}
   $this->addFlash('success',$n.' mail(s) programmé(s) uniquement pour les présents sélectionnés. Aucun envoi immédiat : le traitement de la file doit être actif.');
  }catch(\DomainException $e){$this->addFlash('danger',$e->getMessage());}return $this->retour($id);
 }
 #[Route('/{id}/invitations-whatsapp',name:'reunion_whatsapp_v112',methods:['POST'])]
 public function whatsapp(string $id,Request $q,ReunionRepository $repo,TransportWhatsAppV112 $transport): Response {
  $r=$this->reunion($id,$repo);$this->csrf($q,'whatsapp_v112_'.$id);try{
   $auto=$q->request->getString('mode')==='api';if($auto&&(!$transport->configure()||$q->request->getString('consentement')!=='1'))throw new \DomainException('Configurez l’API officielle et confirmez le consentement des utilisateurs sélectionnés.');
   $dest=$this->diffusion->whatsapp($r,$q->request->all('utilisateurs'),$q->request->all('contacts'),$auto);$lien=$this->generateUrl('app_presence_reunion',['jeton'=>$r->getJeton()],UrlGeneratorInterface::ABSOLUTE_URL);$texte=$this->diffusion->texteInvitation($r,$lien);
   if($auto){$n=$this->diffusion->programmer($r,'WHATSAPP',$dest,['texte'=>$texte],$this->getUser()->getUserIdentifier(),$q->request->getString('demande'));$this->addFlash('success',$n.' invitation(s) WhatsApp programmée(s). Acceptation et livraison par Meta sont distinctes.');return $this->retour($id);}
   foreach($dest as &$d)$d['url']='https://wa.me/'.$d['destinataire'].'?text='.rawurlencode($texte);unset($d);$response=$this->render('reunion/whatsapp_v112.html.twig',['reunion'=>$r,'destinataires'=>$dest]);$response->headers->set('Cache-Control','private, no-store');return $response;
  }catch(\DomainException $e){$this->addFlash('danger',$e->getMessage());return $this->retour($id);}
 }
}
