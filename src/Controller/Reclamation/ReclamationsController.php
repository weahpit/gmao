<?php
namespace App\Controller\Reclamation;
use App\Entity\Reclamation\{Ticket,Message};
use App\Entity\Logistique\Dossier;
use App\Entity\User;
use App\Service\Reclamation\GestionReclamations;
use App\Service\Logistique\StockageDocumentsExport;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response,BinaryFileResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
#[IsGranted('ROLE_USER')]
#[Route('/logistique/reclamations',name:'reclamations_')]
final class ReclamationsController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em,private GestionReclamations $gestion,private StockageDocumentsExport $stockage,private \Psr\Log\LoggerInterface $logger) {}
    private function element(string $classe,string $id): object { if(!Uuid::isValid($id))throw $this->createNotFoundException();return $this->em->find($classe,Uuid::fromString($id))??throw $this->createNotFoundException(); }
    private function installation(Request $r): ?Response { $this->gestion->exigerInterne(!$r->isMethodSafe());if($this->gestion->installe())return null;return $this->render('reclamations/installation.html.twig',['manquants'=>$this->gestion->elementsManquants()],new Response('',503)); }
    private function upload(Request $r): mixed {
        $f=$r->files->get('fichiers',$r->files->get('fichier'));$liste=$f===null?[]:(is_array($f)?$f:[$f]);
        $recus=count(array_filter($liste,static fn($v)=>$v instanceof \Symfony\Component\HttpFoundation\File\UploadedFile && $v->getError()!==UPLOAD_ERR_NO_FILE));
        $attendus=$r->request->getInt('fichiers_attendus',-1);
        if($attendus>=0 && $attendus!==$recus)throw new \InvalidArgumentException('Pièces jointes manquantes : vérifier les limites PHP/LWS et sélectionner à nouveau les fichiers.');
        if($recus>20)throw new \InvalidArgumentException('20 pièces jointes maximum par message.');return $f;
    }
    private function csrf(Request $r,string $id): void { if($r->isMethod('POST') && (int)$r->server->get('CONTENT_LENGTH',0)>0 && count($r->request->all())===0)throw new \Symfony\Component\HttpKernel\Exception\HttpException(413,'Envoi vide ou trop volumineux : vérifier les limites PHP/LWS.'); if(!$this->isCsrfTokenValid($id,$r->request->getString('_token')))throw $this->createAccessDeniedException('Formulaire expiré.'); }
    private function erreur(\Throwable $e): string { if($e instanceof \InvalidArgumentException)return $e->getMessage();$ref=bin2hex(random_bytes(6));$this->logger->error('Réclamation : '.$ref,['exception'=>$e]);return 'Opération non validée. Référence technique : '.$ref.'.'; }
    #[Route('',name:'liste',methods:['GET'])]
    public function liste(Request $r): Response {
        if($s=$this->installation($r))return $s;
        return $this->render('reclamations/liste.html.twig',$this->gestion->liste($r->query->all())+['portail'=>false,'compte'=>null,'statuts'=>Ticket::STATUTS]);
    }
    #[Route('/nouveau',name:'nouveau',methods:['GET','POST'],priority:10)]
    public function nouveau(Request $r): Response {
        if($s=$this->installation($r))return $s;$erreur=null;$v=$r->isMethod('POST')?$r->request->all():['dossier'=>$r->query->getString('dossier')];
        if($r->isMethod('POST')){$this->csrf($r,'reclamation_nouveau');try{$d=$this->element(Dossier::class,$r->request->getString('dossier'));$t=$this->gestion->creer($d,$v,$this->upload($r));return $this->redirectToRoute('reclamations_detail',['id'=>$t->getId()]);}catch(\Symfony\Component\Security\Core\Exception\AccessDeniedException $e){throw $e;}catch(\Throwable $e){$erreur=$this->erreur($e);if(!$this->em->isOpen())return new Response('Opération non validée. Réessayez après rechargement. '.htmlspecialchars($erreur,ENT_QUOTES,'UTF-8'),503);$this->em->clear();}}
         $dossiers=$this->gestion->dossiers();$choix=is_string($v['dossier']??null)?$v['dossier']:'';if(Uuid::isValid($choix)){ $choisi=$this->em->find(Dossier::class,Uuid::fromString($choix));if($choisi && $choisi->getClient() && !in_array($choisi,$dossiers,true))array_unshift($dossiers,$choisi);}
        return $this->render('reclamations/nouveau.html.twig',['portail'=>false,'compte'=>null,'dossiers'=>$dossiers,'v'=>$v,'erreur'=>$erreur,'categories'=>Ticket::CATEGORIES,'priorites'=>Ticket::PRIORITES]);
    }
    #[Route('/fichier/{id}',name:'fichier',methods:['GET'],priority:10)]
    public function fichier(string $id,Request $r): BinaryFileResponse {
        $this->gestion->exigerInterne(false);$m=$this->element(Message::class,$id);$piece=$m->getPiecesJointes()[$r->query->getInt('index',0)]??null;$p=$this->stockage->chemin($piece['fichier']??null);if(!$p)throw $this->createNotFoundException();
        $s=$this->file($p,$piece['nom']??basename($p),'attachment');$s->headers->set('Cache-Control','private, no-store');$s->headers->set('X-Content-Type-Options','nosniff');return $s;
    }
    #[Route('/{id}',name:'detail',methods:['GET','POST'])]
    public function detail(Request $r,string $id): Response {
        if($s=$this->installation($r))return $s;$t=$this->element(Ticket::class,$id);$erreur=null;
        if($r->isMethod('POST')){
            $this->csrf($r,'reclamation_'.$id);
            try{ $action=$r->request->getString('action');
                if($action==='message')$this->gestion->repondre($t,$r->request->all(),$this->upload($r));
                elseif($action==='statut')$this->gestion->statut($t,$r->request->getString('statut'),$r->request->getString('motif'),$r->request->getString('motif_format','TEXTE'));
                elseif($action==='affectation'){$uid=$r->request->getString('assigne');$u=$uid!==''?$this->element(User::class,$uid):null;$this->gestion->attribuer($t,$u,$r->request->getString('priorite'));}
                else throw new \InvalidArgumentException('Action inconnue.');
                return $this->redirectToRoute('reclamations_detail',['id'=>$id]);
            }catch(\Symfony\Component\Security\Core\Exception\AccessDeniedException $e){throw $e;}catch(\Throwable $e){$erreur=$this->erreur($e);if(!$this->em->isOpen())return new Response('Opération non validée. '.htmlspecialchars($erreur,ENT_QUOTES,'UTF-8'),503);$this->em->clear();$t=$this->element(Ticket::class,$id);}
        }
        $users=array_filter($this->em->getRepository(User::class)->findBy([],['nom'=>'ASC']),fn($u)=>$u->isActive()&&!$u->isBloque()&&array_intersect(GestionReclamations::ROLES,$u->getRoles()));
        return $this->render('reclamations/detail.html.twig',['portail'=>false,'compte'=>null,'ticket'=>$t,'erreur'=>$erreur,'statuts'=>Ticket::STATUTS,'priorites'=>Ticket::PRIORITES,'categories'=>Ticket::CATEGORIES,'collaborateurs'=>$users]+$this->gestion->messages($t,null,max(1,$r->query->getInt('message_page',1))));
    }
}
