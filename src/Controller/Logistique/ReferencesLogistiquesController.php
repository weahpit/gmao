<?php
namespace App\Controller\Logistique;

use App\Entity\Logistique\{Client, Navire, Pays, Banque, Transitaire, CompagnieNavigation};
use App\Service\References\SuppressionReference;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[IsGranted('ROLE_USER')]
#[Route('/logistique/references')]
final class ReferencesLogistiquesController extends AbstractController
{
    private const TYPES = [
        'clients'=>['classe'=>Client::class,'titre'=>'Clients','champ'=>'nom_client','getter'=>'getNomClient','setter'=>'setNomClient','max'=>255,'label'=>'Nom du client'],
        'navires'=>['classe'=>Navire::class,'titre'=>'Navires','champ'=>'nom','getter'=>'getNom','setter'=>'setNom','max'=>255,'label'=>'Nom du navire'],
        'pays'=>['classe'=>Pays::class,'titre'=>'Pays','champ'=>'libelle','getter'=>'getLibelle','setter'=>'setLibelle','max'=>255,'label'=>'Nom du pays'],
        'banques'=>['classe'=>Banque::class,'titre'=>'Banques','champ'=>'libelle','getter'=>'getLibelle','setter'=>'setLibelle','max'=>100,'label'=>'Nom de la banque'],
        'transitaires'=>['classe'=>Transitaire::class,'titre'=>'Transitaires','champ'=>'libelle','getter'=>'getLibelle','setter'=>'setLibelle','max'=>150,'label'=>'Nom du transitaire'],
        'compagnies-navigation'=>['classe'=>CompagnieNavigation::class,'titre'=>'Compagnies de navigation','champ'=>'libelle','getter'=>'getLibelle','setter'=>'setLibelle','max'=>150,'label'=>'Nom de la compagnie'],
    ];
    public function __construct(private EntityManagerInterface $em, private LoggerInterface $logger) {}

    private function configuration(string $type): array
    {
        $autorise=false;
        foreach (['ROLE_ADMIN','ROLE_DG','ROLE_DL','ROLE_SHIPPING','ROLE_AGENT_SHIPPING','AGENT_SHIPPING','ROLE_LOGISTIQUE','ROLE_LOGISTIQU'] as $role) if ($this->isGranted($role)) $autorise=true;
        if (!$autorise) throw $this->createAccessDeniedException();
        return self::TYPES[$type] ?? throw $this->createNotFoundException();
    }
    private function objet(array $cfg, string $id): object
    {
        if (!Uuid::isValid($id)) throw $this->createNotFoundException();
        return $this->em->find($cfg['classe'], Uuid::fromString($id)) ?? throw $this->createNotFoundException();
    }
    private function ligne(object $o, array $cfg): array
    {
        return ['id'=>(string)$o->getId(), 'nom'=>$o->{$cfg['getter']}(),
            'pays'=>$o instanceof Client ? $o->getCodePays()?->getLibelle() : null,
            'ville'=>$o instanceof Client ? $o->getVille() : null,
            'adresse'=>$o instanceof Client ? $o->getAdresseClient() : null];
    }
    #[Route('/{type}', name:'logistique_references_liste', methods:['GET'])]
    public function liste(string $type, Request $r): Response
    {
        $cfg=$this->configuration($type);
        $q=mb_substr(trim((string)$r->query->get('q','')),0,100);
        $qb=$this->em->getRepository($cfg['classe'])->createQueryBuilder('r');
        if ($type==='clients') $qb->leftJoin('r.code_pays','p')->addSelect('p');
        if ($q!=='') $qb->andWhere('LOWER(r.'.$cfg['champ'].') LIKE :q')->setParameter('q','%'.mb_strtolower($q).'%');
        $total=(int)(clone $qb)->select('COUNT(r.id)')->getQuery()->getSingleScalarResult();
        $pages=max(1,(int)ceil($total/25)); $page=min($pages,max(1,(int)$r->query->get('page',1)));
        $rows=$qb->orderBy('r.'.$cfg['champ'],'ASC')->addOrderBy('r.id','ASC')->setFirstResult(($page-1)*25)->setMaxResults(25)->getQuery()->getResult();
        return $this->render('logistique/references/liste.html.twig',[
            'type'=>$type,'cfg'=>$cfg,'catalogue'=>self::TYPES,'lignes'=>array_map(fn($o)=>$this->ligne($o,$cfg),$rows),
            'q'=>$q,'total'=>$total,'page'=>$page,'pages'=>$pages,'peutModifier'=>$this->isGranted('ROLE_ADMIN'),
        ]);
    }
    #[Route('/{type}/nouveau', name:'logistique_references_nouveau', methods:['GET','POST'], priority:10)]
    public function nouveau(string $type, Request $r): Response
    {
        $cfg=$this->configuration($type); $this->denyAccessUnlessGranted('ROLE_ADMIN');
        return $this->formulaire($type,$cfg,new ($cfg['classe'])(),$r,true);
    }
    #[Route('/{type}/{id}/modifier', name:'logistique_references_modifier', methods:['GET','POST'])]
    public function modifier(string $type, string $id, Request $r): Response
    {
        $cfg=$this->configuration($type); $this->denyAccessUnlessGranted('ROLE_ADMIN');
        return $this->formulaire($type,$cfg,$this->objet($cfg,$id),$r,false);
    }
    private function formulaire(string $type, array $cfg, object $objet, Request $r, bool $nouveau): Response
    {
        $id=$nouveau ? 'nouveau' : (string)$objet->getId();
        $v=['nom'=>(string)$objet->{$cfg['getter']}(), 'pays'=>$objet instanceof Client ? (string)($objet->getCodePays()?->getId() ?? '') : '',
            'ville'=>$objet instanceof Client ? (string)$objet->getVille() : '', 'adresse'=>$objet instanceof Client ? (string)$objet->getAdresseClient() : ''];
        $choixPays=$type==='clients' ? $this->em->getRepository(Pays::class)->findBy([],['libelle'=>'ASC']) : [];
        $erreurs=[];
        if ($r->isMethod('POST')) {
            foreach ($v as $f=>$_) $v[$f]=trim((string)$r->request->get($f,''));
            if (!$this->isCsrfTokenValid('log_ref_'.$type.'_'.$id,(string)$r->request->get('_token'))) $erreurs[]='Session expirée. Rechargez la page.';
            if ($v['nom']==='' || mb_strlen($v['nom'])>$cfg['max']) $erreurs[]='Le nom est obligatoire et limité à '.$cfg['max'].' caractères.';
            foreach (['ville','adresse'] as $f) if (mb_strlen($v[$f])>255) $erreurs[]='Ville et adresse : 255 caractères maximum.';
            $pays=null;
            if ($type==='clients' && $v['pays']!=='') {
                if (!Uuid::isValid($v['pays'])) $erreurs[]='Pays invalide.';
                else { $pays=$this->em->find(Pays::class,Uuid::fromString($v['pays'])); if (!$pays) $erreurs[]='Pays inexistant.'; }
            }
            if (!$erreurs) {
                try {
                    $objet->{$cfg['setter']}($v['nom']);
                    if ($objet instanceof Client) $objet->setCodePays($pays)->setVille($v['ville']!==''?$v['ville']:null)->setAdresseClient($v['adresse']!==''?$v['adresse']:null);
                    if ($nouveau) $this->em->persist($objet);
                    $this->em->flush();
                    $this->logger->notice('Référence logistique enregistrée',['type'=>$type,'id'=>(string)$objet->getId(),'creation'=>$nouveau,'auteur'=>$this->getUser()->getUserIdentifier()]);
                    $this->addFlash('success',$nouveau ? 'Référence créée.' : 'Référence modifiée.');
                    return $this->redirectToRoute('logistique_references_liste',['type'=>$type]);
                } catch (\Throwable $e) {
                    $reference=bin2hex(random_bytes(4)); $this->logger->error('Référence logistique '.$reference,['exception'=>$e,'type'=>$type]);
                    $erreurs[]='Enregistrement refusé par la base. Référence technique : '.$reference.'.';
                }
            }
        }
        return $this->render('logistique/references/form.html.twig',[
            'type'=>$type,'cfg'=>$cfg,'catalogue'=>self::TYPES,'id'=>$id,'nouveau'=>$nouveau,'v'=>$v,'erreurs'=>$erreurs,
            'pays'=>$choixPays,
        ]);
    }
    #[Route('/{type}/{id}/supprimer', name:'logistique_references_supprimer', methods:['POST'])]
    public function supprimer(string $type, string $id, Request $r, SuppressionReference $suppression): Response
    {
        $cfg=$this->configuration($type); $this->denyAccessUnlessGranted('ROLE_ADMIN');
        if (!$this->isCsrfTokenValid('log_ref_delete_'.$type.'_'.$id,(string)$r->request->get('_token'))) throw $this->createAccessDeniedException('Session expirée.');
        if ($r->request->get('confirmer')!=='oui') {
            $this->addFlash('warning','Confirmez la suppression.');
            return $this->redirectToRoute('logistique_references_liste',['type'=>$type]);
        }
        $objet=$this->objet($cfg,$id);
        try { $suppression->supprimer($objet,$this->getUser()->getUserIdentifier()); $this->addFlash('success','Référence supprimée sans effacer les données liées.'); }
        catch (\DomainException $e) { $this->addFlash('warning',$e->getMessage()); }
        catch (\Throwable $e) { $ref=bin2hex(random_bytes(4));$this->logger->error('Suppression référence logistique '.$ref,['exception'=>$e,'type'=>$type,'id'=>$id]);$this->addFlash('danger','Suppression refusée. Référence technique : '.$ref.'.'); }
        return $this->redirectToRoute('logistique_references_liste',['type'=>$type]);
    }
}
