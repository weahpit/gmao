<?php
namespace App\Controller\Reclamation;
use App\Entity\Reclamation\{Ticket,Message};
use App\Entity\Logistique\Dossier;
use App\Service\Reclamation\{GestionReclamations,SessionPortail};
use App\Service\Logistique\StockageDocumentsExport;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
#[Route('/portail-tickets',name:'portail_tickets_')]
final class PortailController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em,private GestionReclamations $gestion,private SessionPortail $session,private StockageDocumentsExport $stockage,private \Psr\Log\LoggerInterface $logger) {}
    private function element(string $classe,string $id): object { if(!Uuid::isValid($id))throw $this->createNotFoundException();return $this->em->find($classe,Uuid::fromString($id))??throw $this->createNotFoundException(); }
    private function upload(Request $r): mixed {
        $f=$r->files->get('fichiers',$r->files->get('fichier'));$liste=$f===null?[]:(is_array($f)?$f:[$f]);
        $recus=count(array_filter($liste,static fn($v)=>$v instanceof \Symfony\Component\HttpFoundation\File\UploadedFile && $v->getError()!==UPLOAD_ERR_NO_FILE));
        $attendus=$r->request->getInt('fichiers_attendus',-1);
        if($attendus>=0 && $attendus!==$recus)throw new \InvalidArgumentException('Pièces jointes manquantes : vérifier les limites PHP/LWS et sélectionner à nouveau les fichiers.');
        if($recus>20)throw new \InvalidArgumentException('20 pièces jointes maximum par message.');return $f;
    }
    private function csrf(Request $r,string $id): void { if($r->isMethod('POST') && (int)$r->server->get('CONTENT_LENGTH',0)>0 && count($r->request->all())===0)throw new \Symfony\Component\HttpKernel\Exception\HttpException(413,'Envoi vide ou trop volumineux : vérifier les limites PHP/LWS.'); if(!$this->isCsrfTokenValid($id,$r->request->getString('_token')))throw $this->createAccessDeniedException('Formulaire expiré.'); }
    private function disponible(): ?Response { if($this->gestion->installe())return null;return $this->render('reclamations/indisponible.html.twig',[],new Response('',503)); }
    private function prive(Response $r): Response { $r->headers->set('Cache-Control','private, no-store');$r->headers->set('X-Robots-Tag','noindex, nofollow');$r->headers->set('Referrer-Policy','same-origin');return $r; }
    private function erreur(\Throwable $e): string { if($e instanceof \InvalidArgumentException)return $e->getMessage();$ref=bin2hex(random_bytes(6));$this->logger->error('Portail réclamations : '.$ref,['exception'=>$e]);return 'Opération non validée. Contactez CITRAC avec la référence '.$ref.'.'; }
    #[Route('/connexion',name:'connexion',methods:['GET','POST'],priority:20)]
    public function connexion(Request $r): Response {
        if($s=$this->disponible())return $s;if($this->session->compte($r))return $this->redirectToRoute('portail_tickets_liste');$erreur=null;
        if($r->isMethod('POST')){$this->csrf($r,'portail_connexion');$email=$r->request->getString('email');$password=$r->request->getString('password');
            if(strlen($email)<=180&&strlen($password)<=72&&$this->session->connexion($r,$email,$password))return $this->redirectToRoute('portail_tickets_liste');
            $erreur='Connexion refusée. Vérifiez vos identifiants ou réessayez plus tard. Pour un accès, contactez CITRAC.';
        }
        return $this->prive($this->render('reclamations/connexion.html.twig',['erreur'=>$erreur]));
    }
    #[Route('/deconnexion',name:'deconnexion',methods:['POST'],priority:20)]
    public function deconnexion(Request $r): Response { $this->csrf($r,'portail_deconnexion');$this->session->deconnexion($r);return $this->redirectToRoute('portail_tickets_connexion'); }
    #[Route('',name:'liste',methods:['GET'])]
    public function liste(Request $r): Response {
        if($s=$this->disponible())return $s;$c=$this->session->compte($r);if(!$c)return $this->redirectToRoute('portail_tickets_connexion');
        return $this->prive($this->render('reclamations/liste.html.twig',$this->gestion->liste($r->query->all(),$c)+['portail'=>true,'compte'=>$c,'statuts'=>Ticket::STATUTS]));
    }
    #[Route('/nouveau',name:'nouveau',methods:['GET','POST'],priority:20)]
    public function nouveau(Request $r): Response {
        if($s=$this->disponible())return $s;$c=$this->session->compte($r);if(!$c)return $this->redirectToRoute('portail_tickets_connexion');$erreur=null;$v=$r->isMethod('POST')?$r->request->all():[];
        if($r->isMethod('POST')){$this->csrf($r,'reclamation_nouveau');try{
            $d=$this->element(Dossier::class,$r->request->getString('dossier'));
            $t=$this->gestion->creer($d,$v,$this->upload($r),$c);return $this->redirectToRoute('portail_tickets_detail',['id'=>$t->getId()]);
        }catch(\Symfony\Component\Security\Core\Exception\AccessDeniedException $e){throw $this->createNotFoundException();}catch(\Throwable $e){$erreur=$this->erreur($e);if(!$this->em->isOpen())return $this->prive(new Response(htmlspecialchars($erreur,ENT_QUOTES,'UTF-8'),503));$this->em->clear();$c=$this->session->compte($r);if(!$c)return $this->redirectToRoute('portail_tickets_connexion');}}
        return $this->prive($this->render('reclamations/nouveau.html.twig',['portail'=>true,'compte'=>$c,'dossiers'=>$this->gestion->dossiers($c),'v'=>$v,'erreur'=>$erreur,'categories'=>Ticket::CATEGORIES,'priorites'=>Ticket::PRIORITES]));
    }
    #[Route('/fichier/{id}',name:'fichier',methods:['GET'],priority:20)]
    public function fichier(Request $r,string $id): Response {
        if($s=$this->disponible())return $s;$c=$this->session->compte($r);if(!$c)return $this->redirectToRoute('portail_tickets_connexion');$m=$this->element(Message::class,$id);
        if($m->isInterne() || (string)$m->getTicket()->getClient()->getId()!==(string)$c->getClient()->getId())throw $this->createNotFoundException();
        $piece=$m->getPiecesJointes()[$r->query->getInt('index',0)]??null;$p=$this->stockage->chemin($piece['fichier']??null);if(!$p)throw $this->createNotFoundException();$s=$this->file($p,$piece['nom']??basename($p),'attachment');$s->headers->set('X-Content-Type-Options','nosniff');return $this->prive($s);
    }
    #[Route('/mot-de-passe',name:'password',methods:['GET','POST'],priority:20)]
    public function password(Request $r): Response {
        if($s=$this->disponible())return $s;$c=$this->session->compte($r);if(!$c)return $this->redirectToRoute('portail_tickets_connexion');$erreur=null;
        if($r->isMethod('POST')){$this->csrf($r,'portail_password');try{
            if(!password_verify($r->request->getString('ancien'),$c->getPassword()))throw new \InvalidArgumentException('Mot de passe actuel incorrect.');
            if($r->request->getString('nouveau')!==$r->request->getString('confirmation'))throw new \InvalidArgumentException('Les nouveaux mots de passe ne correspondent pas.');
            $c->changerPassword($this->session->motDePasse($r->request->getString('nouveau')));$this->em->flush();$this->session->deconnexion($r);return $this->redirectToRoute('portail_tickets_connexion');
        }catch(\Throwable $e){$erreur=$this->erreur($e);if(!$this->em->isOpen())return $this->prive(new Response(htmlspecialchars($erreur,ENT_QUOTES,'UTF-8'),503));$this->em->clear();$c=$this->session->compte($r);if(!$c)return $this->redirectToRoute('portail_tickets_connexion');}}
        return $this->prive($this->render('reclamations/password.html.twig',['portail'=>true,'compte'=>$c,'erreur'=>$erreur]));
    }
    #[Route('/{id}',name:'detail',methods:['GET','POST'])]
    public function detail(Request $r,string $id): Response {
        if($s=$this->disponible())return $s;$c=$this->session->compte($r);if(!$c)return $this->redirectToRoute('portail_tickets_connexion');$t=$this->element(Ticket::class,$id);
        if((string)$t->getClient()->getId()!==(string)$c->getClient()->getId())throw $this->createNotFoundException();$erreur=null;
        if($r->isMethod('POST')){$this->csrf($r,'reclamation_'.$id);try{
            $this->gestion->repondre($t,$r->request->all(),$this->upload($r),$c);return $this->redirectToRoute('portail_tickets_detail',['id'=>$id]);
        }catch(\Symfony\Component\Security\Core\Exception\AccessDeniedException $e){throw $this->createNotFoundException();}catch(\Throwable $e){$erreur=$this->erreur($e);if(!$this->em->isOpen())return $this->prive(new Response(htmlspecialchars($erreur,ENT_QUOTES,'UTF-8'),503));$this->em->clear();$c=$this->session->compte($r);if(!$c)return $this->redirectToRoute('portail_tickets_connexion');$t=$this->element(Ticket::class,$id);if((string)$t->getClient()->getId()!==(string)$c->getClient()->getId())throw $this->createNotFoundException();}}
        return $this->prive($this->render('reclamations/detail.html.twig',['portail'=>true,'compte'=>$c,'ticket'=>$t,'erreur'=>$erreur,'statuts'=>Ticket::STATUTS,'priorites'=>Ticket::PRIORITES,'categories'=>Ticket::CATEGORIES,'collaborateurs'=>[]]+$this->gestion->messages($t,$c,max(1,$r->query->getInt('message_page',1)))));
    }
}
