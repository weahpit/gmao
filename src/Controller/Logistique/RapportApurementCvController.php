<?php

declare(strict_types=1);
namespace App\Controller\Logistique;
use App\Service\Logistique\{ApurementCvs,ApurementCvsExport};
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;

#[IsGranted('ROLE_USER')]
final class RapportApurementCvController extends AbstractController
{
    public function __construct(private ApurementCvs $apurement, private ApurementCvsExport $export, private LoggerInterface $logger) {}
    private function autoriser(): void
    {
        foreach(['ROLE_ADMIN','ROLE_DG','AGENT_SHIPPING','ROLE_AGENT_SHIPPING','ROLE_LOGISTIQUE','ROLE_LOGISTIQU','ROLE_SHIPPING','ROLE_DL'] as $role) if($this->isGranted($role)) return;
        throw $this->createAccessDeniedException('Accès réservé aux opérations logistiques.');
    }
    private function donnees(Request $r): array
    {
        try { return $this->apurement->donnees(trim($r->query->getString('deblocage',''))); }
        catch(\InvalidArgumentException $e) { throw $this->createNotFoundException($e->getMessage()); }
    }
    #[Route('/logistique/rapports/apurement-cv',name:'logistique_apurement_cv',methods:['GET'])]
    public function index(Request $request): Response
    {
        $this->autoriser();
        $response=$this->render('logistique/rapports/apurement_cv.html.twig',$this->donnees($request));
        $response->headers->set('Cache-Control','private, no-store');return $response;
    }
    #[Route('/logistique/rapports/apurement-cv/export/{format}',name:'logistique_apurement_cv_export',requirements:['format'=>'pdf|xlsx'],methods:['GET'])]
    public function exporter(Request $request,string $format): Response
    {
        $this->autoriser();$data=$this->donnees($request);
        try {
            $bytes=$format==='pdf'?$this->export->pdf($data):$this->export->xlsx($data);
            return new Response($bytes,200,['Content-Type'=>$format==='pdf'?'application/pdf':'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','Content-Disposition'=>'attachment; filename="CITRAC-Apurement-CV-'.$data['editeLe']->format('Ymd-His').'.'.$format.'"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
        } catch(\Throwable $e) {
            $ref=bin2hex(random_bytes(6));$this->logger->error('Export apurement CV impossible {reference}',['reference'=>$ref,'format'=>$format,'exception'=>$e]);
            $this->addFlash('danger','Export '.strtoupper($format).' impossible. Référence : '.$ref.'. Consultez le journal serveur.');
            return $this->redirectToRoute('logistique_apurement_cv',['deblocage'=>$data['filtre']]);
        }
    }
}
