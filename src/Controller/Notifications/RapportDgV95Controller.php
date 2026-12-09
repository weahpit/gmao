<?php
namespace App\Controller\Notifications;
use App\Service\Notifications\RapportDgV95;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
final class RapportDgV95Controller extends AbstractController
{
 #[Route('/direction/activites-citrac',name:'citrac_rapport_dg',methods:['GET'])]
 public function index(RapportDgV95 $report):Response {
  $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');$this->denyAccessUnlessGranted('ROLE_DG');[$start,$end]=$report->window(new \DateTimeImmutable());
  $response=$this->render('notifications/rapport_dg_v95.html.twig',['rows'=>$report->rows($start,$end),'start'=>$start,'end'=>$end]);$response->headers->set('Cache-Control','private, no-store');return $response;
 }
}
