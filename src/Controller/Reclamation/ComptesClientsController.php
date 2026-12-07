<?php
namespace App\Controller\Reclamation;
use App\Entity\Reclamation\CompteClient;
use App\Entity\Logistique\Client;
use App\Service\Reclamation\{SessionPortail,GestionReclamations};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
#[IsGranted('ROLE_ADMIN')]
final class ComptesClientsController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em,private SessionPortail $session,private GestionReclamations $gestion,private \Psr\Log\LoggerInterface $logger) {}
    #[Route('/administration/comptes-portail-clients',name:'reclamations_comptes',methods:['GET','POST'])]
    public function index(Request $r): Response {
        if(!$this->gestion->installe())return $this->render('reclamations/installation.html.twig',[],new Response('',503));$erreur=null;
        if($r->isMethod('POST')){
            $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');if(!$this->isCsrfTokenValid('comptes_portail',$r->request->getString('_token')))throw $this->createAccessDeniedException();
            try{
                $action=$r->request->getString('action');
                if($action==='creer'){
                    $id=$r->request->getString('client');if(!Uuid::isValid($id))throw new \InvalidArgumentException('Client obligatoire.');$client=$this->em->find(Client::class,Uuid::fromString($id));if(!$client)throw new \InvalidArgumentException('Client inconnu.');
                    $email=mb_strtolower(trim($r->request->getString('email')));if(strlen($email)>180||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new \InvalidArgumentException('Adresse e-mail invalide.');
                    if($this->em->getRepository(CompteClient::class)->findOneBy(['email'=>$email]))throw new \InvalidArgumentException('Un compte utilise déjà cette adresse.');
                    $nom=$this->gestion->texte($r->request->getString('nom'),150,'Nom du contact');$c=new CompteClient($client,$email,$nom,$this->session->motDePasse($r->request->getString('password')));$this->em->persist($c);
                }else{
                    $id=$r->request->getString('id');if(!Uuid::isValid($id))throw new \InvalidArgumentException('Compte invalide.');$c=$this->em->find(CompteClient::class,Uuid::fromString($id));if(!$c)throw new \InvalidArgumentException('Compte inconnu.');
                    if($action==='password')$c->changerPassword($this->session->motDePasse($r->request->getString('password')));
                    elseif($action==='actif')$c->changerActif(!$c->isActif());else throw new \InvalidArgumentException('Action inconnue.');
                }
                $this->em->flush();$this->logger->notice('Compte portail client modifié',['compte'=>(string)$c->getId(),'action'=>$action,'administrateur'=>$this->getUser()?->getUserIdentifier()]);$this->addFlash('success','Compte mis à jour. Communiquer les identifiants au contact par un canal sécurisé ; aucun e-mail automatique n’est envoyé.');return $this->redirectToRoute('reclamations_comptes');
            }catch(\Throwable $e){$erreur=$e instanceof \InvalidArgumentException?$e->getMessage():'Échec de mise à jour du compte. Consultez le journal de production.';$this->logger->error('Compte portail : échec',['exception'=>$e]);if(!$this->em->isOpen())return new Response(htmlspecialchars($erreur,ENT_QUOTES,'UTF-8'),503);$this->em->clear();}
        }
        return $this->render('reclamations/comptes.html.twig',['clients'=>$this->em->getRepository(Client::class)->findBy([],['nom_client'=>'ASC']),'comptes'=>$this->em->getRepository(CompteClient::class)->findBy([],['nom'=>'ASC']),'erreur'=>$erreur]);
    }
}
