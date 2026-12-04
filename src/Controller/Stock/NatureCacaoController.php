<?php
namespace App\Controller\Stock;
use App\Entity\Stock\NatureCacao;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_ADMIN')]
final class NatureCacaoController extends AbstractController {
 #[Route('/administration/natures-cacao',name:'nature_cacao_index',methods:['GET','POST'])]
 public function index(Request $r,EntityManagerInterface $em): Response {
  $erreurs=[];
  if ($r->isMethod('POST')) {
   if (!$this->isCsrfTokenValid('nature_cacao',(string)$r->request->get('_token'))) throw $this->createAccessDeniedException();
   $code=mb_strtoupper(trim($r->request->getString('code')));$libelle=trim($r->request->getString('libelle'));
   if (!preg_match('/^[A-Z][A-Z0-9_-]{0,19}$/D',$code)) $erreurs[]='Code attendu : 1 à 20 lettres/chiffres, tiret ou underscore.';
   if ($libelle===''||mb_strlen($libelle)>150||str_contains($libelle,chr(0))) $erreurs[]='Libellé obligatoire, 150 caractères maximum.';
   if (!$erreurs) {
    $nature=$em->getRepository(NatureCacao::class)->findOneBy(['code'=>$code])??new NatureCacao();
    $nature->setCode($code)->setLibelle($libelle)->setActif($r->request->getString('actif')==='1');
    try {$em->persist($nature);$em->flush();$this->addFlash('success','Nature enregistrée.');return $this->redirectToRoute('nature_cacao_index');}
    catch(\Throwable $e) {$erreurs[]='Enregistrement refusé : vérifier le journal de production.';}
   }
  }
  return $this->render('dechargement_cacao/natures.html.twig',['natures'=>$em->getRepository(NatureCacao::class)->findBy([],['code'=>'ASC']),'erreurs'=>$erreurs]);
 }
}
