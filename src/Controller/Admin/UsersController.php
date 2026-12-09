<?php
declare(strict_types=1);
namespace App\Controller\Admin;
use App\Entity\{User,Groupe,Services,Poste};
use App\Service\Administration\PolitiqueMotDePasse;
use App\Twig\AppExtension;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

/** Administration serveur : aucune dépendance aux anciens scripts utilisateurs absents de l’archive. */
#[IsGranted('ROLE_ADMIN')]
final class UsersController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em,private UserPasswordHasherInterface $hasher,private AppExtension $rolesProvider,private LoggerInterface $logger) {}
    private function utilisateur(string $id): User
    {
        if(!Uuid::isValid($id))throw $this->createNotFoundException('Utilisateur inconnu.');
        return $this->em->getRepository(User::class)->find($id)??throw $this->createNotFoundException('Utilisateur inconnu.');
    }
    private function relation(string $class,string $id): mixed
    {
        if($id==='')return null;
        if(!Uuid::isValid($id))throw new \InvalidArgumentException('Référence de groupe, service ou poste invalide.');
        return $this->em->getRepository($class)->find($id)??throw new \InvalidArgumentException('Une référence n’existe plus. Rechargez la page.');
    }
    #[Route('/users',name:'app_users',methods:['GET','POST'])]
    public function index(Request $request): Response
    {
        $id=$request->isMethod('POST')?$request->request->getString('id_user'):$request->query->getString('edit');
        $edition=$id!==''?$this->utilisateur($id):null;
        $formVisible=$edition!==null||$request->query->getBoolean('new')||$request->isMethod('POST');
        $allowed=array_values(array_unique(array_merge($this->rolesProvider->getAllRoles(),['ROLE_USER','ROLE_ADMIN','ROLE_DG'],$edition?->getRoles()??[])));sort($allowed);
        $values=['id_user'=>$id,'matricule'=>$edition?->getMatricule()??'','nom'=>$edition?->getNom()??'','prenoms'=>$edition?->getPrenoms()??'','email'=>$edition?->getEmail()??'','mobile'=>$edition?->getMobile()??'',
            'groupe'=>(string)$edition?->getCodeGroupe()?->getId(),'service'=>(string)$edition?->getCodeService()?->getId(),'poste'=>(string)$edition?->getCodePoste()?->getId(),
            'etat_compte'=>$edition?->isBloque() ? 'bloque' : ($edition && !$edition->isActive() ? 'inactif' : 'actif'),
            'roles'=>$edition?->getRoles()??['ROLE_USER'],'actif'=>$edition?$edition->isActive()===true:true,'bloque'=>$edition?->isBloque()===true,'admin'=>$edition?->isAdmin()===true,'signataire'=>$edition?->isSignataire()===true];
        $errors=[];
        if($request->isMethod('POST')) {
            if(!$this->isCsrfTokenValid('users_save',(string)$request->request->get('_token')))throw $this->createAccessDeniedException('Formulaire expiré. Rechargez la page.');
            foreach(['matricule','nom','prenoms','email','mobile','groupe','service','poste'] as $k)$values[$k]=trim($request->request->getString($k));
            foreach(['admin','signataire'] as $k)$values[$k]=$request->request->get($k)==='1';
            $values['roles']=$request->request->all('roles');
            $values['etat_compte']=$request->request->getString('etat_compte');
            $values['actif']=$values['etat_compte']==='actif';$values['bloque']=$values['etat_compte']==='bloque';
            try {
                if (!in_array($values['etat_compte'],['actif','bloque','inactif'],true)) throw new \InvalidArgumentException('Choisissez un état valide : actif, bloqué ou inactif.');
                foreach(['nom'=>50,'prenoms'=>255,'email'=>180,'mobile'=>50,'matricule'=>20] as $k=>$max) {
                    if(($k!=='matricule'&&$values[$k]==='')||mb_strlen($values[$k])>$max)throw new \InvalidArgumentException('Vérifiez les champs obligatoires et la longueur des informations.');
                }
                if(!filter_var($values['email'],FILTER_VALIDATE_EMAIL))throw new \InvalidArgumentException('Adresse e-mail invalide.');
                $email=mb_strtolower($values['email']);
                $existant=$this->em->createQueryBuilder()->select('u')->from(User::class,'u')->where('LOWER(u.email)=:email')->setParameter('email',$email)->getQuery()->getResult();
                foreach($existant as $e)if(!$edition||(string)$e->getId()!==(string)$edition->getId())throw new \InvalidArgumentException('Cette adresse e-mail est déjà utilisée.');
                foreach($values['roles'] as $role)if(!is_string($role)||!in_array($role,$allowed,true))throw new \InvalidArgumentException('Rôle invalide.');
                $roles=$values['roles'];$roles[]='ROLE_USER';
                if($values['admin'])$roles[]='ROLE_ADMIN';
                if($values['signataire'])$roles[]='ROLE_DG';
                $self=$edition&&(string)$edition->getId()===(string)$this->getUser()?->getId();
                if($self&&($values['bloque']||!$values['actif']||!in_array('ROLE_ADMIN',$roles,true)))throw new \InvalidArgumentException('Vous ne pouvez pas bloquer, désactiver ou retirer votre propre rôle administrateur depuis cette page.');
                $groupe=$this->relation(Groupe::class,$values['groupe']);$service=$this->relation(Services::class,$values['service']);$poste=$this->relation(Poste::class,$values['poste']);
                if($poste&&(!$service||(string)$poste->getCodeService()?->getId()!==(string)$service->getId()))throw new \InvalidArgumentException('Le poste choisi ne correspond pas au service.');
                $user=$edition??new User();$hash=null;
                if(!$edition){$secret=$request->request->getString('new_password');PolitiqueMotDePasse::verifier($secret,$request->request->getString('confirm_password'));$hash=$this->hasher->hashPassword($user,$secret);}
                $photo=$request->files->get('photo');
                if($photo&&(!$photo->isValid()||$photo->getSize()>204800||!in_array($photo->getMimeType(),['image/jpeg','image/png','image/webp'],true)||!@getimagesize($photo->getPathname())))throw new \InvalidArgumentException('Photo attendue : JPEG, PNG ou WebP, au maximum 200 Ko.');
                $user->setMatricule($values['matricule']!==''?$values['matricule']:null)->setNom($values['nom'])->setPrenoms($values['prenoms'])->setEmail($email)->setMobile($values['mobile']);
                $user->setCodeGroupe($groupe)->setCodeService($service)->setCodePoste($poste)->setCodeDirection($service?->getCodeDirection());
                $user->setRoles(array_values(array_unique($roles)))->setAdmin($values['admin'])->setSignataire($values['signataire'])->setBloque($values['bloque'])->setActive($values['actif']&&!$values['bloque']);
                if($hash!==null)$user->setPassword($hash);
                if($photo){$ext=match($photo->getMimeType()){'image/jpeg'=>'jpg','image/png'=>'png',default=>'webp'};$filename=bin2hex(random_bytes(16)).'.'.$ext;$photo->move((string)$this->getParameter('photo_users'),$filename);$user->setPhoto($filename);}
                $this->em->persist($user);$this->em->flush();
                $this->addFlash('success',$edition?'Utilisateur mis à jour. Son mot de passe est inchangé.':'Utilisateur créé.');
                return $this->redirectToRoute('app_users');
            } catch(\InvalidArgumentException $e){$errors[]=$e->getMessage();}
            catch(\Throwable){$errors[]='Enregistrement impossible. Consultez les journaux serveur.';$this->logger->error('Échec enregistrement utilisateur V92 ; vérifier les données et la configuration.');if(!$this->em->isOpen()){$this->addFlash('danger','Enregistrement impossible. Aucun changement confirmé.');return $this->redirectToRoute('app_users');}}
        }
        $search=mb_substr(trim($request->query->getString('q')),0,150);$etat=$request->query->getString('etat');
        $qb=$this->em->createQueryBuilder()->select('u','g','s','p')->from(User::class,'u')->leftJoin('u.code_groupe','g')->leftJoin('u.code_service','s')->leftJoin('u.code_poste','p');
        if($search!=='')$qb->andWhere('(LOWER(u.nom) LIKE :q OR LOWER(u.prenoms) LIKE :q OR LOWER(u.email) LIKE :q OR LOWER(u.matricule) LIKE :q)')->setParameter('q','%'.mb_strtolower($search).'%');
        if($etat==='actif')$qb->andWhere('u.active = true AND (u.bloque = false OR u.bloque IS NULL)');
        if($etat==='inactif')$qb->andWhere('(u.active = false OR u.active IS NULL) AND (u.bloque = false OR u.bloque IS NULL)');
        if($etat==='bloque')$qb->andWhere('u.bloque = true');
        $count=(int)(clone $qb)->select('COUNT(u.id)')->getQuery()->getSingleScalarResult();$pages=max(1,(int)ceil($count/25));$page=min($pages,max(1,$request->query->getInt('page',1)));
        $users=$qb->orderBy('u.nom','ASC')->addOrderBy('u.prenoms','ASC')->setFirstResult(($page-1)*25)->setMaxResults(25)->getQuery()->getResult();
        $stats=$this->em->createQueryBuilder()->select('COUNT(u.id) AS total','SUM(CASE WHEN u.active = true AND (u.bloque = false OR u.bloque IS NULL) THEN 1 ELSE 0 END) AS actifs','SUM(CASE WHEN u.bloque = true THEN 1 ELSE 0 END) AS bloques')->from(User::class,'u')->getQuery()->getSingleResult();
        $response=$this->render('admin/users/index.html.twig',['users'=>$users,'stats'=>$stats,'count'=>$count,'page'=>$page,'pages'=>$pages,'q'=>$search,'etat'=>$etat,'edition'=>$edition,'formVisible'=>$formVisible,'values'=>$values,'errors'=>$errors,'rolesDisponibles'=>$allowed,
            'groupes'=>$this->em->getRepository(Groupe::class)->findBy([],['nom_groupe'=>'ASC']),'services'=>$this->em->getRepository(Services::class)->findBy([],['libelle'=>'ASC']),'postes'=>$this->em->getRepository(Poste::class)->findBy([],['libelle'=>'ASC'])]);
        $response->headers->set('Cache-Control','private, no-store');return $response;
    }
    #[Route('/users/{id}/mot-de-passe',name:'app_users_password',methods:['POST'])]
    public function motDePasse(string $id,Request $request): Response
    {
        $target=$this->utilisateur($id);
        if(!$this->isCsrfTokenValid('users_password_'.$id,(string)$request->request->get('_token')))throw $this->createAccessDeniedException('Formulaire expiré.');
        // Limitation par session pour la réauthentification, sans stocker de secret.
        $session=$request->getSession();$attempt=$session->get('users_password_attempt',['n'=>0,'since'=>time()]);
        if(time()-(int)$attempt['since']>=300)$attempt=['n'=>0,'since'=>time()];
        try {
            if($attempt['n']>=5)throw new \InvalidArgumentException('Trop de tentatives. Patientez cinq minutes avant de réessayer.');
            ++$attempt['n'];$session->set('users_password_attempt',$attempt);
            $actor=$this->getUser();
            if(!$actor instanceof User||!$this->hasher->isPasswordValid($actor,$request->request->getString('admin_password')))throw new \InvalidArgumentException('Le mot de passe de l’administrateur est incorrect.');
            $secret=$request->request->getString('new_password');PolitiqueMotDePasse::verifier($secret,$request->request->getString('confirm_password'));
            if($this->hasher->isPasswordValid($target,$secret))throw new \InvalidArgumentException('Choisissez un mot de passe différent du mot de passe actuel de cet utilisateur.');
            $target->setPassword($this->hasher->hashPassword($target,$secret));$this->em->flush();
            $session->remove('users_password_attempt');
            $this->logger->notice('Mot de passe utilisateur modifié par un administrateur.',['acteur'=>(string)$actor->getId(),'utilisateur'=>(string)$target->getId()]);
            $this->addFlash('success','Mot de passe modifié. Aucun mot de passe n’est envoyé par e-mail.');
        } catch(\InvalidArgumentException $e){$this->addFlash('danger',$e->getMessage());}
        catch(\Throwable){$this->logger->error('Échec modification mot de passe V92.');$this->addFlash('danger','Modification impossible. Aucun changement confirmé.');}
        return $this->redirectToRoute('app_users',['edit'=>$id,'password'=>1]);
    }
}
