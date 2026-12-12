<?php
namespace App\Controller\Rh;
use App\Service\Rh\StatistiquesDirectionV100;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
final class StatistiquesDirectionV100Controller extends AbstractController
{
 #[Route('/direction/statistiques-rh',name:'direction_statistiques_rh',methods:['GET'])]
 public function index(Request $r,StatistiquesDirectionV100 $statistiques,\App\Service\Dashboard\RegistreGadgets $registre): Response {
  $this->denyAccessUnlessGranted('IS_AUTHENTICATED_REMEMBERED');
  if(!$this->isGranted('ROLE_ADMIN')&&!$this->isGranted('ROLE_DG'))throw $this->createAccessDeniedException('Statistiques RH réservées à la Direction et à l’administrateur.');
  $annee=$r->query->getInt('annee',(int)date('Y'));if($annee<2000||$annee>(int)date('Y')+1)throw $this->createNotFoundException('Année indisponible.');
  $data=$statistiques->calculer($annee);$data['roles']=$registre->rolesDisponibles($this->getUser());$data['role']='DIRECTION';$data['anneeCourante']=(int)date('Y');$data['graphiques']=\App\Service\Rh\GraphiquesRhV102::preparer($data);
  $response=$this->render('rh/statistiques_direction_v100.html.twig',$data);$response->headers->set('Cache-Control','private, no-store');return $response;
 }
}
