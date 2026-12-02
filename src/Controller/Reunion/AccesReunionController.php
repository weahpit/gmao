<?php
namespace App\Controller\Reunion;
use App\Entity\Reunion\Reunion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
final class AccesReunionController extends AbstractController {
    #[Route('/presence/reunion/{jeton}/acces', name:'app_presence_reunion_acces', methods:['GET','POST'])]
    public function acces(string $jeton, Request $r, EntityManagerInterface $em): Response {
        $reunion=$em->getRepository(Reunion::class)->findParJeton($jeton);
        if (!$reunion) throw $this->createNotFoundException();
        $erreur=null; $status=200;
        if ($r->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('reunion_acces_'.$jeton,(string)$r->request->get('_token'))) { $erreur='Session expirée. Rechargez la page.'; $status=403; }
            else {
                $db=$em->getConnection(); $ip=(string)$r->getClientIp(); $limite=false;
                foreach ([$ip=>100, $ip.'|'.$jeton=>10] as $cle=>$max) {
                    $n=$db->fetchOne("INSERT INTO reunion_acces_tentative (cle,fenetre,nombre) VALUES (?,CURRENT_TIMESTAMP,1) ON CONFLICT(cle) DO UPDATE SET nombre=CASE WHEN reunion_acces_tentative.fenetre < CURRENT_TIMESTAMP - INTERVAL '15 minutes' THEN 1 ELSE reunion_acces_tentative.nombre+1 END, fenetre=CASE WHEN reunion_acces_tentative.fenetre < CURRENT_TIMESTAMP - INTERVAL '15 minutes' THEN CURRENT_TIMESTAMP ELSE reunion_acces_tentative.fenetre END RETURNING nombre",[hash('sha256',$cle)]);
                    if ((int)$n>$max) $limite=true;
                }
                if ($limite) { $erreur='Trop de tentatives. Réessayez dans 15 minutes.'; $status=429; }
                else {
                    $code=strtoupper(trim((string)$r->request->get('code')));
                    if (preg_match('/^[A-Z0-9]{4}$/D',$code) && $reunion->getCodeAcces() && hash_equals($reunion->getCodeAcces(),$code)) {
                        $r->getSession()->migrate(true);
                        $r->getSession()->set('reunion_acces_'.$jeton,['expire'=>time()+28800,'code'=>hash('sha256',$code)]);
                        return $this->redirectToRoute('app_presence_reunion',['jeton'=>$jeton]);
                    }
                    $erreur='Code incorrect.'; $status=403;
                }
            }
        }
        $response=$this->render('reunion/acces.html.twig',['jeton'=>$jeton,'erreur'=>$erreur],new Response('', $status));
        $response->headers->set('Cache-Control','no-store, private');
        if ($status===429) $response->headers->set('Retry-After','900');
        return $response;
    }
}
