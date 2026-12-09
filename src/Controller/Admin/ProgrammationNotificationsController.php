<?php

declare(strict_types=1);
namespace App\Controller\Admin;
use App\Service\Notifications\{ProgrammationNotifications,CatalogueNotifications};
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;

#[IsGranted('ROLE_USER')]
final class ProgrammationNotificationsController extends AbstractController
{
    #[Route('/administration/notifications-email',name:'admin_notifications_email',methods:['GET','POST'])]
    public function index(Request $request,ProgrammationNotifications $service,LoggerInterface $logger): Response
    {
        if(!$this->isGranted('ROLE_ADMIN')&&!$this->isGranted('ROLE_DG'))throw $this->createAccessDeniedException('Programmation réservée aux administrateurs et à la DG.');
        $saisie=null;$disponible=true;$regles=[];$stats=[];$utilisateurs=[];
        try {
            if($request->isMethod('POST')) {
                if(!$this->isCsrfTokenValid('notifications_email',(string)$request->request->get('_token')))throw $this->createAccessDeniedException('Formulaire expiré : rechargez la page.');
                $action=$request->request->getString('action','enregistrer');
                if($action==='enregistrer') {
                    $saisie=$request->request->all('regles');
                    try {
                        $n=$service->enregistrer($saisie,$this->getUser()?->getUserIdentifier());
                        $this->addFlash('success',$n.' rubriques enregistrées. Les nouveaux événements utiliseront cette configuration.');
                        return $this->redirectToRoute('admin_notifications_email');
                    } catch(\InvalidArgumentException $e) { $this->addFlash('danger',$e->getMessage()); }
                } elseif(str_starts_with($action,'tester:')) {
                    $code=substr($action,7);
                    if(!isset(CatalogueNotifications::RUBRIQUES[$code]))throw $this->createNotFoundException('Rubrique inconnue.');
                    $n=$service->tester($code);
                    $this->addFlash($n?'success':'warning',$n?$n.' e-mail(s) de test mis en file pour les destinataires enregistrés.':'Aucun test programmé : rubrique désactivée ou aucun destinataire actif avec e-mail valide.');
                    return $this->redirectToRoute('admin_notifications_email');
                } else { throw $this->createNotFoundException('Action inconnue.'); }
            }
            $regles=$service->catalogue();$utilisateurs=$service->utilisateurs();$stats=$service->statistiques();
        } catch(\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) { throw $e; }
        catch(\Throwable) {
            $disponible=false;
            $logger->error('Page de programmation e-mail indisponible ; vérifier la migration V90 et la base.');
            $this->addFlash('danger','La programmation est indisponible. Faites appliquer la migration V90 et consultez les journaux serveur. Aucun enregistrement confirmé.');
        }
        $response=$this->render('admin/notifications/programmation.html.twig',['detailsModeles'=>\App\Service\Notifications\ModelesEmails::DETAILS,'modeles'=>\App\Service\Notifications\ModelesEmails::MODELES,'regles'=>$regles,'utilisateurs'=>$utilisateurs,'saisie'=>$saisie,'statistiques'=>$stats,'disponible'=>$disponible]);
        $response->headers->set('Cache-Control','private, no-store');return $response;
    }
}
