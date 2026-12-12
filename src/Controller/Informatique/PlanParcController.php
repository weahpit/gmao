<?php
namespace App\Controller\Informatique;
use App\Entity\Informatique\{PlanLocalisation,ZonePlan,Materiel,Affectation};
use App\Service\Informatique\{AccesParc,LocalisationParc};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
use Psr\Log\LoggerInterface;
#[Route('/maintenance/informatique',name:'parc_it_')]
final class PlanParcController extends AbstractController {
    public function __construct(private EntityManagerInterface $em,private AccesParc $acces,private LocalisationParc $localisations,private LoggerInterface $logger,private \App\Service\Informatique\EtatsParcV113 $etatsParc) {}
    private function autoriser(bool $ecriture=false): void {
        $this->denyAccessUnlessGranted($ecriture?'IS_AUTHENTICATED_FULLY':'IS_AUTHENTICATED_REMEMBERED');$this->acces->exiger($ecriture?$this->acces->gestion():$this->acces->lecture());
    }
    private function installe(): bool {
        foreach(['maintenance.it_plan_localisation','maintenance.it_zone_plan','maintenance.it_materiel','maintenance.it_journal','maintenance.it_journal_plan'] as $t)if($this->em->getConnection()->fetchOne('SELECT to_regclass(?)::text',[$t])===null)return false;
        foreach([['it_materiel','photo_fichier'],['it_plan_localisation','archive'],['it_plan_localisation','fond_fichier'],['it_zone_plan','secteur']] as [$table,$col])if($this->em->getConnection()->fetchOne("SELECT 1 FROM information_schema.columns WHERE table_schema='maintenance' AND table_name=? AND column_name=?",[$table,$col])===false)return false;
        return $this->em->getConnection()->fetchOne("SELECT 1 FROM information_schema.columns WHERE table_schema='maintenance' AND table_name='it_materiel' AND column_name='zone_plan_id'")!==false;
    }
    private function absent(): Response { return $this->render('informatique/plan_installation.html.twig',['gestion'=>$this->acces->gestion()],new Response('',503)); }
    private function element(string $classe,string $id): object {
        if(!Uuid::isValid($id))throw $this->createNotFoundException();return $this->em->find($classe,Uuid::fromString($id))??throw $this->createNotFoundException();
    }
    #[Route('/plans/{id}/fond',name:'plan_fond',methods:['GET'])]
    public function fond(string $id,\App\Service\Logistique\StockageDocumentsExport $stockage): Response {
        $this->autoriser();if(!$this->installe())return $this->absent();$plan=$this->element(PlanLocalisation::class,$id);$path=$stockage->chemin($plan->getFondFichier());if(!$path)throw $this->createNotFoundException();
        $response=$this->file($path,basename($path),'inline');$response->headers->set('Cache-Control','private, no-store');$response->headers->set('X-Content-Type-Options','nosniff');return $response;
    }
    #[Route('/plan',name:'plan',methods:['GET'])]
    public function plan(Request $r): Response {
        $this->autoriser();if(!$this->installe())return $this->absent();
        $plans=$this->em->getRepository(PlanLocalisation::class)->findBy([],['titre'=>'ASC']);
        $pid=$r->query->getString('plan');$plan=$pid!==''?$this->element(PlanLocalisation::class,$pid):null;if(!$plan){foreach($plans as $p)if(!$p->isArchive()){$plan=$p;break;}$plan??=$plans[0]??null;}
        if(!$plan)return $this->render('informatique/plans/vide.html.twig',['gestion'=>$this->acces->gestion()]);
        $zones=$this->em->getRepository(ZonePlan::class)->findBy(['plan'=>$plan],['y'=>'ASC','x'=>'ASC']);
        $sid=$r->query->getString('zone');$selection=$sid!==''?$this->element(ZonePlan::class,$sid):null;
        if($selection && (string)$selection->getPlan()->getId()!==(string)$plan->getId())throw $this->createNotFoundException();
        $horsPlan=$r->query->getString('hors_plan')==='1';if($horsPlan)$selection=null;
        $q=mb_substr(trim($r->query->getString('q')),0,100);
        $counts=$this->em->getRepository(Materiel::class)->createQueryBuilder('m')->select('IDENTITY(m.zonePlan) AS zone_id,COUNT(m.id) AS nombre')->join('m.zonePlan','z')->where('z.plan=:plan')->setParameter('plan',$plan)->groupBy('m.zonePlan')->getQuery()->getArrayResult();
        $effectifs=[];$surPlan=0;foreach($counts as $c){$effectifs[(string)$c['zone_id']]=(int)$c['nombre'];$surPlan+=(int)$c['nombre'];}
        // Une requête pour les bénéficiaires actifs de tous les locaux, sans N+1.
        $lignesBeneficiaires=$this->em->getRepository(Affectation::class)->createQueryBuilder('a')
            ->select('IDENTITY(m.zonePlan) AS zone_id,a.beneficiaire AS nom')
            ->join('a.materiel','m')->join('m.zonePlan','z')
            ->where('z.plan=:plan')->andWhere('a.fin IS NULL')
            ->setParameter('plan',$plan)->orderBy('a.beneficiaire','ASC')->getQuery()->getArrayResult();
        $beneficiaires=[];
        foreach($lignesBeneficiaires as $b){
            $nom=trim((string)$b['nom']);$cle=(string)$b['zone_id'];
            if($nom!=='' && !in_array($nom,$beneficiaires[$cle]??[],true))$beneficiaires[$cle][]=$nom;
        }
        $sansZone=(int)$this->em->getRepository(Materiel::class)->count(['zonePlan'=>null]);
        $qb=$this->em->getRepository(Materiel::class)->createQueryBuilder('m')->leftJoin('m.zonePlan','z')->addSelect('z')->leftJoin('m.service','s')->addSelect('s');
        if($horsPlan)$qb->andWhere('m.zonePlan IS NULL');elseif($selection)$qb->andWhere('m.zonePlan=:zone')->setParameter('zone',$selection);else $qb->andWhere('z.plan=:plan')->setParameter('plan',$plan);
        if($q!=='')$qb->andWhere('LOWER(m.designation) LIKE :q OR LOWER(m.numeroInventaire) LIKE :q OR LOWER(m.numeroSerie) LIKE :q')->setParameter('q','%'.mb_strtolower($q).'%');
        $total=(int)(clone $qb)->select('COUNT(m.id)')->getQuery()->getSingleScalarResult();$pages=max(1,(int)ceil($total/25));$page=min($pages,max(1,$r->query->getInt('page',1)));
        $materiels=$qb->orderBy('m.designation','ASC')->addOrderBy('m.id','ASC')->setMaxResults(25)->setFirstResult(($page-1)*25)->getQuery()->getResult();
        $response=$this->render('informatique/plan.html.twig',compact('plans','plan','zones','selection','horsPlan','q','effectifs','beneficiaires','surPlan','sansZone','total','pages','page','materiels')+['gestion'=>$this->acces->gestion(),'etats'=>$this->etatsParc->liste()]);
        $response->headers->set('Cache-Control','private, no-store');return $response;
    }
    #[Route('/materiel/{id}/localiser',name:'localiser',methods:['POST'])]
    public function localiser(Request $r,string $id): Response {
        $this->autoriser(true);if(!$this->installe())return $this->absent();
        if(!$this->isCsrfTokenValid('it_localiser_'.$id,$r->request->getString('_token')))throw $this->createAccessDeniedException('Formulaire expiré.');
        $m=$this->element(Materiel::class,$id);
        try{$this->localisations->deplacer($m,$r->request->all());$this->addFlash('success','Localisation physique enregistrée ; bénéficiaire et état conservés.');}
        catch(\Symfony\Component\Security\Core\Exception\AccessDeniedException $e){throw $e;}
        catch(\DomainException $e){$this->addFlash('danger',$e->getMessage());}
        catch(\Throwable $e){$ref=bin2hex(random_bytes(6));$this->logger->error('Localisation parc '.$ref,['exception'=>$e]);$this->addFlash('danger','Écriture non validée. Référence technique : '.$ref);}
        return $this->redirectToRoute('parc_it_detail',['id'=>$id],Response::HTTP_SEE_OTHER);
    }
}
