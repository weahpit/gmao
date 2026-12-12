<?php
namespace App\Controller\Rh;
use App\Security\RhAcces;
use App\Service\Rh\ReferentielsRhV114;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_USER')]
final class ReferentielsRhV114Controller extends AbstractController {
 public function __construct(private RhAcces $acces,private ReferentielsRhV114 $references,private EntityManagerInterface $em){}
 #[Route('/rh/referentiels/{famille}',name:'rh_referentiels_v114',requirements:['famille'=>'structure|piece'],methods:['GET','POST'])]
 public function index(Request $r,string $famille):Response {
  $this->acces->exigerRh();$erreurs=[];$libelle='';
  if($r->isMethod('POST')){
   $libelle=trim((string)$r->request->get('libelle',''));
   if(!$this->isCsrfTokenValid('rh_reference_'.$famille,(string)$r->request->get('_token')))$erreurs[]='Formulaire expiré. Rechargez la page.';
   else try{$this->references->ajouter($famille,$libelle);$this->em->flush();$this->addFlash('success','Référence enregistrée.');return $this->redirectToRoute('rh_referentiels_v114',['famille'=>$famille]);}
   catch(\InvalidArgumentException $e){$erreurs[]=$e->getMessage();}
   catch(\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e){$this->addFlash('warning','Ce libellé vient déjà d’être enregistré.');return $this->redirectToRoute('rh_referentiels_v114',['famille'=>$famille]);}
  }
  return $this->render('rh/referentiels_v114.html.twig',['famille'=>$famille,'references'=>$famille==='piece'?$this->references->types():$this->references->liste($famille),'erreurs'=>$erreurs,'libelle'=>$libelle]);
 }
}
