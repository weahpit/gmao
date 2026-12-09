<?php
namespace App\Controller\Administration;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
/** Aperçu uniquement : aucune interception des redirections ou des réponses API. */
final class PagesSystemeV96Controller extends AbstractController
{
 #[Route('/administration/apercu-pages-systeme/{code}',name:'citrac_pages_systeme_apercu',requirements:['code'=>'302|400|401|403|404|405|410|419|422|429|500|502|503|504'],methods:['GET'])]
 #[IsGranted('ROLE_ADMIN')]
 public function apercu(int $code): Response {
  $response=$this->render('systeme/page.html.twig',['status_code'=>$code,'preview'=>true]);
  $response->headers->set('Cache-Control','private, no-store');return $response;
 }
}
