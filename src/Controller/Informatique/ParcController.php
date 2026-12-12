<?php
namespace App\Controller\Informatique;
use App\Entity\Informatique\{Materiel,Affectation,Licence,Installation,Journal};
use App\Entity\{Services,Equipement};
use App\Service\Informatique\{AccesParc,GestionParc};
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response,StreamedResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/maintenance/informatique',name:'parc_it_')]
final class ParcController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em,private AccesParc $acces,private GestionParc $gestion,private LoggerInterface $logger,private \Symfony\Component\HttpFoundation\RequestStack $requests,private \App\Service\Informatique\LocalisationParc $localisations,private \App\Service\Informatique\NumerotationInventaireV99 $numerotation,private \App\Service\Informatique\EtatsParcV113 $etatsParc) {}
    private function lecture(): void {
        // La consultation accepte une session « Se souvenir de moi » ; les écritures
        // restent soumises à une authentification complète et aux droits métier.
        $request = $this->requests->getCurrentRequest();
        $this->denyAccessUnlessGranted($request?->isMethodSafe() ? 'IS_AUTHENTICATED_REMEMBERED' : 'IS_AUTHENTICATED_FULLY');
        $this->acces->exiger($this->acces->lecture());
    }
    private function csrf(Request $r,string $id): void { if(!$this->isCsrfTokenValid($id,(string)$r->request->get('_token')))throw $this->createAccessDeniedException('Formulaire expiré. Rechargez la page.'); }
    private array $tablesAbsentes = [];
    private function present(): bool {
        $this->tablesAbsentes = [];
        foreach (['public.equipement','public.services','public."user"','maintenance.gmao_dossier','maintenance.it_materiel','maintenance.it_affectation','maintenance.it_licence','maintenance.it_installation','maintenance.it_journal','maintenance.it_plan_localisation','maintenance.it_zone_plan','public.rh_employe'] as $table) {
            if ($this->em->getConnection()->fetchOne('SELECT to_regclass(?)::text',[$table]) === null) $this->tablesAbsentes[] = $table;
        }
        if($this->tablesAbsentes===[] && $this->em->getConnection()->fetchOne("SELECT 1 FROM information_schema.columns WHERE table_schema='maintenance' AND table_name='it_materiel' AND column_name='zone_plan_id'")===false)$this->tablesAbsentes[]='maintenance.it_materiel.zone_plan_id';
        foreach([['it_materiel','cpu'],['it_materiel','ram'],['it_materiel','os'],['it_materiel','domaine'],['it_materiel','disque_dur'],['it_materiel','photo_fichier'],['it_affectation','employe_id'],['it_plan_localisation','archive'],['it_plan_localisation','fond_fichier'],['it_zone_plan','secteur']] as [$table,$col])if($this->em->getConnection()->fetchOne("SELECT 1 FROM information_schema.columns WHERE table_schema='maintenance' AND table_name=? AND column_name=?",[$table,$col])===false)$this->tablesAbsentes[]='maintenance.'.$table.'.'.$col;
        return $this->tablesAbsentes === [];
    }
    private function absent(): Response {
        $response = $this->render('informatique/installation.html.twig',[
            'tables_absentes'=>$this->isGranted('ROLE_ADMIN')?$this->tablesAbsentes:[],
            'gestion'=>$this->acces->gestion(),
        ],new Response('',503));
        $response->headers->set('Cache-Control','no-store, private');
        return $response;
    }
    private function objet(string $classe,string $id): mixed { if(!Uuid::isValid($id))throw $this->createNotFoundException();$o=$this->em->find($classe,Uuid::fromString($id));if(!$o)throw $this->createNotFoundException();return $o; }
    private function erreur(\Throwable $e): array {
        if($e instanceof \Symfony\Component\Security\Core\Exception\AccessDeniedException)throw $e;
        $code=bin2hex(random_bytes(5));$this->logger->error('Parc informatique '.$code,['exception'=>$e]);
        $messages=\App\Service\Informatique\ErreursSaisieV99::messages($e);
        if(!$e instanceof \DomainException)$messages[]='Référence technique : '.$code.'.';
        foreach($messages as $message)$this->addFlash('danger',$message);return $messages;
    }
    #[Route('/etats',name:'etats',methods:['GET','POST'],priority:30)]
    public function etats(Request $r): Response {
        $this->lecture();$this->acces->exiger($this->acces->gestion());if(!$this->present())return $this->absent();
        if($r->isMethod('POST')){$this->csrf($r,'it_etats_v113');try{$this->etatsParc->ajouter($r->request->get('libelle'));$this->addFlash('success','Nouvel état ajouté au parc.');}catch(\DomainException $e){$this->addFlash('danger',$e->getMessage());}return $this->redirectToRoute('parc_it_etats',[],303);}
        $response=$this->render('informatique/etats_v113.html.twig',['etats'=>$this->etatsParc->liste(),'installe'=>$this->etatsParc->installe(),'gestion'=>true]);$response->headers->set('Cache-Control','private, no-store');return $response;
    }
    #[Route('/numerotation',name:'numerotation',methods:['GET'],priority:30)]
    public function numerotation(Request $r): Response {
        $this->lecture();$this->acces->exiger($this->acces->gestion());if(!$this->present())return $this->absent();
        try{$prefixe=\App\Service\Informatique\NumerotationInventaireV99::prefixe($r->query->getString('categorie','ORDINATEUR'));$response=$this->json(['numero'=>$this->numerotation->proposer($prefixe),'reserve'=>false]);}
        catch(\DomainException $e){$response=$this->json(['erreur'=>$e->getMessage()],422);}
        $response->headers->set('Cache-Control','private, no-store');return $response;
    }
    private function query(Request $r): array {
        $q=mb_substr(trim((string)$r->query->get('q','')),0,100);$etat=(string)$r->query->get('etat','');$categorie=(string)$r->query->get('categorie','');
        $qb=$this->em->getRepository(Materiel::class)->createQueryBuilder('m')->leftJoin('m.service','s')->addSelect('s')->leftJoin('m.equipement','e')->addSelect('e');
        if($q!=='')$qb->andWhere('LOWER(m.designation) LIKE :q OR LOWER(m.numeroInventaire) LIKE :q OR LOWER(m.numeroSerie) LIKE :q OR LOWER(m.localisation) LIKE :q')->setParameter('q','%'.mb_strtolower($q).'%');
        if(array_key_exists($etat,$this->etatsParc->liste()))$qb->andWhere('m.etat=:etat')->setParameter('etat',$etat);else $etat='';
        if(isset(Materiel::CATEGORIES[$categorie]))$qb->andWhere('m.categorie=:cat')->setParameter('cat',$categorie);else $categorie='';
        $z=$r->query->getString('zone_plan');if($z!==''){if(!Uuid::isValid($z))throw $this->createNotFoundException();$qb->andWhere('m.zonePlan=:zone')->setParameter('zone',Uuid::fromString($z));}
        if($r->query->getString('hors_plan')==='1')$qb->andWhere('m.zonePlan IS NULL');
        return [$qb,$q,$etat,$categorie];
    }
    #[Route('/',name:'dashboard',methods:['GET'])]
    #[Route('',name:'accueil_sans_slash',methods:['GET'])]
    public function dashboard(): Response {
        $this->lecture();if(!$this->present())return $this->absent();
        $stats=$this->em->createQuery('SELECT m.etat AS etat,COUNT(m.id) AS nombre FROM App\\Entity\\Informatique\\Materiel m GROUP BY m.etat')->getArrayResult();
        $aujourdhui=new \DateTimeImmutable('today');$limite=$aujourdhui->modify('+30 days');
        $garanties=$this->em->getRepository(Materiel::class)->createQueryBuilder('m')->where('m.finGarantie BETWEEN :debut AND :fin')->andWhere("m.etat <> 'REFORME'")->setParameter('debut',$aujourdhui)->setParameter('fin',$limite)->orderBy('m.finGarantie','ASC')->setMaxResults(10)->getQuery()->getResult();
        $licences=$this->em->getRepository(Licence::class)->createQueryBuilder('l')->where('l.expiration <= :limite')->setParameter('limite',$limite)->orderBy('l.expiration','ASC')->setMaxResults(10)->getQuery()->getResult();
        $cout=$this->em->createQuery('SELECT COALESCE(SUM(m.coutAchat),0) FROM App\\Entity\\Informatique\\Materiel m')->getSingleScalarResult();
        return $this->render('informatique/dashboard.html.twig',compact('stats','garanties','licences','cout')+['etats'=>$this->etatsParc->liste(),'gestion'=>$this->acces->gestion()]);
    }
    #[Route('/materiels',name:'materiels',methods:['GET'])]
    public function materiels(Request $r): Response {
        $this->lecture();if(!$this->present())return $this->absent();[$qb,$q,$etat,$categorie]=$this->query($r);$total=(int)(clone $qb)->select('COUNT(m.id)')->getQuery()->getSingleScalarResult();$pages=max(1,(int)ceil($total/25));$page=min($pages,max(1,(int)$r->query->get('page',1)));
        $materiels=$qb->orderBy('m.designation','ASC')->addOrderBy('m.id','ASC')->setMaxResults(25)->setFirstResult(($page-1)*25)->getQuery()->getResult();return $this->render('informatique/materiels.html.twig',compact('materiels','total','pages','page','q','etat','categorie')+['zonePlanFiltre'=>$r->query->getString('zone_plan'),'horsPlanFiltre'=>$r->query->getString('hors_plan'),'etats'=>$this->etatsParc->liste(),'categories'=>Materiel::CATEGORIES,'gestion'=>$this->acces->gestion()]);
    }
    #[Route('/export.csv',name:'csv',methods:['GET'])]
    public function csv(Request $r): Response {
        $this->lecture();if(!$this->present())return $this->absent();[$qb]=$this->query($r);$etats=$this->etatsParc->liste();
        $response=new StreamedResponse(function()use($qb,$etats){$fh=fopen('php://output','wb');fwrite($fh,"\xEF\xBB\xBF");$ecrire=static function(array $v)use($fh){$v=array_map(static function($x){$s=(string)$x;return preg_match('/^[\s]*[=+@-]/u',$s)?"'".$s:$s;},$v);fputcsv($fh,$v,';','"','');};$ecrire(['Inventaire','Désignation','Catégorie','Série','État','Service','Localisation','Zone plan','Achat','Garantie','Coût FCFA']);foreach($qb->orderBy('m.numeroInventaire','ASC')->getQuery()->toIterable() as $m)$ecrire([$m->getNumeroInventaire(),$m->getDesignation(),Materiel::CATEGORIES[$m->getCategorie()]??$m->getCategorie(),$m->getNumeroSerie(),$etats[$m->getEtat()]??$m->getEtat(),$m->getService()?->getLibelle(),$m->getLocalisation(),$m->getZonePlan()?->getCode(),$m->getDateAchat()?->format('d/m/Y'),$m->getFinGarantie()?->format('d/m/Y'),$m->getCoutAchat()]);fclose($fh);});
        $response->headers->set('Content-Type','text/csv; charset=UTF-8');$response->headers->set('Content-Disposition','attachment; filename="parc-informatique-'.date('Ymd').'.csv"');$response->headers->set('Cache-Control','private, no-store');$response->headers->set('X-Content-Type-Options','nosniff');return $response;
    }
    #[Route('/materiel/nouveau',name:'nouveau',methods:['GET','POST'],priority:10)]
    public function nouveau(Request $r): Response { return $this->formulaire(null,$r); }
    #[Route('/materiel/{id}/modifier',name:'modifier',methods:['GET','POST'])]
    public function modifier(string $id,Request $r): Response {
        $this->lecture();$this->acces->exiger($this->acces->gestion());if(!$this->present())return $this->absent();return $this->formulaire($this->objet(Materiel::class,$id),$r);
    }
    private function formulaire(?Materiel $m,Request $r): Response {
        $this->lecture();$this->acces->exiger($this->acces->gestion());if(!$this->present())return $this->absent();$id=$m?(string)$m->getId():'nouveau';$v=$m?['numero_inventaire'=>$m->getNumeroInventaire(),'nom'=>$m->getDesignation(),'modele'=>$m->getModele(),'categorie'=>$m->getCategorie(),'numero_serie'=>$m->getNumeroSerie(),'localisation'=>$m->getLocalisation(),'zone_plan'=>(string)$m->getZonePlan()?->getId(),'service'=>(string)$m->getService()?->getId(),'date_achat'=>$m->getDateAchat()?->format('Y-m-d'),'fin_garantie'=>$m->getFinGarantie()?->format('Y-m-d'),'cout_achat'=>$m->getCoutAchat(),'cpu'=>$m->getCpu(),'ram'=>$m->getRam(),'os'=>$m->getOs(),'domaine'=>$m->getDomaine(),'disque_dur'=>$m->getDisqueDur(),'specifications'=>$m->getSpecifications()]:['cout_achat'=>0];
        $erreurs=[];
        // Snapshot d’affichage : aucun proxy/lazy-loading après un flush en échec.
        $zoneAffichage=$m?->getZonePlan();
        $ficheAffichage=$m?['id'=>(string)$m->getId(),'designation'=>$m->getDesignation(),'photoFichier'=>$m->getPhotoFichier(),'zonePlan'=>$zoneAffichage?['id'=>(string)$zoneAffichage->getId(),'libelle'=>$zoneAffichage->getLibelle(),'plan'=>['archive'=>$zoneAffichage->getPlan()->isArchive(),'titre'=>$zoneAffichage->getPlan()->getTitre()]]:null]:null;
        $equipements=$m?[]:$this->em->getRepository(Equipement::class)->createQueryBuilder('e')->where('NOT EXISTS (SELECT it.id FROM App\Entity\Informatique\Materiel it WHERE it.equipement=e)')->orderBy('e.nom','ASC')->getQuery()->getResult();
        $services=$this->em->getRepository(Services::class)->findBy([],['libelle'=>'ASC']);$zonesPlan=$this->localisations->zones();
        if(!$m&&!$r->isMethod('POST'))$v+=['inventaire_auto'=>'1','numero_inventaire'=>$this->numerotation->proposer('ORD')];
        if($r->isMethod('POST')){
            $this->csrf($r,'it_form_'.$id);$v=$r->request->all();
            try{$m=$this->gestion->sauvegarder($m,$v,$r->files->get('photo'));$this->addFlash('success','Fiche matériel enregistrée ; photo conservée ou mise à jour.');return $this->redirectToRoute('parc_it_detail',['id'=>(string)$m->getId()],303);}
            catch(\Throwable $e){$m=$ficheAffichage;$erreurs=$this->erreur($e);if($r->files->get('photo'))$erreurs[]='Choisissez à nouveau la photo avant de réessayer.';}
        }
        $response=$this->render('informatique/form.html.twig',compact('m','v','id','erreurs','services','equipements','zonesPlan')+['categories'=>Materiel::CATEGORIES,'gestion'=>true],new Response('', $erreurs?422:200));
        $response->headers->set('Cache-Control','private, no-store');return $response;
    }

    #[Route('/materiel/{id}/photo',name:'photo',methods:['GET'])]
    public function photo(string $id,\App\Service\Informatique\PhotosMateriel $photos): Response {
        $this->lecture();if(!$this->present())return $this->absent();$m=$this->objet(Materiel::class,$id);$f=$photos->chemin($m->getPhotoFichier());if(!$f)throw $this->createNotFoundException('Photo non disponible.');
        $response=$this->file($f,basename($f),'inline');$response->headers->set('Cache-Control','private, no-store');$response->headers->set('X-Content-Type-Options','nosniff');return $response;
    }
    #[Route('/materiel/{id}/photo',name:'photo_modifier',methods:['POST'])]
    public function modifierPhoto(string $id,Request $r): Response {
        $this->lecture();$this->acces->exiger($this->acces->gestion());if(!$this->present())return $this->absent();$this->csrf($r,'it_photo_'.$id);$m=$this->objet(Materiel::class,$id);
        try{$this->gestion->mettreAJourPhoto($m,$r->request->all(),$r->files->get('photo'));$this->addFlash('success','Photo mise à jour ; bénéficiaire, état et localisation conservés.');}
        catch(\Throwable $e){$this->erreur($e);}return $this->redirectToRoute('parc_it_detail',['id'=>$id],303);
    }
    #[Route('/materiel/{id}',name:'detail',methods:['GET'])]
    public function detail(string $id,Request $r): Response {
        $this->lecture();if(!$this->present())return $this->absent();$m=$this->objet(Materiel::class,$id);$affectation=$this->gestion->active($m);$historique=$this->em->getRepository(Affectation::class)->findBy(['materiel'=>$m],['debut'=>'DESC']);
        $installations=$this->em->getRepository(Installation::class)->findBy(['materiel'=>$m],['installedAt'=>'DESC']);
        $qb=$this->em->getRepository(Journal::class)->createQueryBuilder('j')->where('j.materiel=:m')->setParameter('m',$m);$total=(int)(clone $qb)->select('COUNT(j.id)')->getQuery()->getSingleScalarResult();$pages=max(1,(int)ceil($total/30));$page=min($pages,max(1,(int)$r->query->get('page',1)));$journal=$qb->orderBy('j.createdAt','DESC')->addOrderBy('j.id','DESC')->setFirstResult(($page-1)*30)->setMaxResults(30)->getQuery()->getResult();
        $dossiers=$this->em->getRepository(\App\Entity\Gmao\Dossier::class)->findBy(['equipement'=>$m->getEquipement()],['createdAt'=>'DESC'],20);
        $gestion=$this->acces->gestion();return $this->render('informatique/detail.html.twig',compact('m','affectation','historique','installations','journal','dossiers','gestion','total','pages','page')+['zonesPlan'=>$gestion?$this->localisations->zones():[],'etats'=>$this->etatsParc->liste(),'categories'=>Materiel::CATEGORIES,'employes'=>$gestion?$this->em->getRepository(\App\Entity\Rh\Employe::class)->createQueryBuilder('ep')->select('ep.id,ep.nom,ep.prenoms,ep.matricule')->where('ep.statut=:actif')->andWhere('ep.dateSortie IS NULL OR ep.dateSortie>:jour')->setParameter('actif','actif')->setParameter('jour',new \DateTimeImmutable('today'))->orderBy('ep.nom','ASC')->addOrderBy('ep.prenoms','ASC')->getQuery()->getArrayResult():[],'services'=>$gestion?$this->em->getRepository(Services::class)->findBy([],['libelle'=>'ASC']):[],'licences'=>$gestion?$this->em->getRepository(Licence::class)->findBy([],['logiciel'=>'ASC']):[]]);
    }
    #[Route('/materiel/{id}/action',name:'action',methods:['POST'])]
    public function action(string $id,Request $r): Response {
        $this->lecture();$this->acces->exiger($this->acces->gestion());if(!$this->present())return $this->absent();$this->csrf($r,'it_action_'.$id);$m=$this->objet(Materiel::class,$id);try{$this->gestion->action($m,(string)$r->request->get('action'),$r->request->all());$this->addFlash('success','Opération enregistrée dans l’historique.');}catch(\Throwable $e){$this->erreur($e);}return $this->redirectToRoute('parc_it_detail',['id'=>$id]);
    }
    #[Route('/licences',name:'licences',methods:['GET'])]
    public function licences(Request $r): Response {
        $this->lecture();if(!$this->present())return $this->absent();$total=$this->em->getRepository(Licence::class)->count([]);$pages=max(1,(int)ceil($total/25));$page=min($pages,max(1,(int)$r->query->get('page',1)));$licences=$this->em->getRepository(Licence::class)->findBy([],['logiciel'=>'ASC'],25,($page-1)*25);$utilisees=[];foreach($licences as $l)$utilisees[(string)$l->getId()]=$this->em->getRepository(Installation::class)->count(['licence'=>$l,'active'=>true]);return $this->render('informatique/licences.html.twig',compact('licences','utilisees','total','pages','page')+['gestion'=>$this->acces->gestion()]);
    }
    #[Route('/licence/nouvelle',name:'licence_nouvelle',methods:['GET','POST'],priority:10)]
    public function licenceNouvelle(Request $r): Response { return $this->formLicence(null,$r); }
    #[Route('/licence/{id}/modifier',name:'licence_modifier',methods:['GET','POST'])]
    public function licenceModifier(string $id,Request $r): Response { $this->lecture();$this->acces->exiger($this->acces->gestion());if(!$this->present())return $this->absent();return $this->formLicence($this->objet(Licence::class,$id),$r); }
    private function formLicence(?Licence $l,Request $r): Response {
        $this->lecture();$this->acces->exiger($this->acces->gestion());if(!$this->present())return $this->absent();$id=$l?(string)$l->getId():'nouvelle';$v=$l?['reference'=>$l->getReference(),'logiciel'=>$l->getLogiciel(),'editeur'=>$l->getEditeur(),'places'=>$l->getPlaces(),'expiration'=>$l->getExpiration()?->format('Y-m-d'),'notes'=>$l->getNotes()]:['places'=>1];
        if($r->isMethod('POST')){$this->csrf($r,'it_licence_'.$id);$v=$r->request->all();try{$l=$this->gestion->licence($l,$v);$this->logger->notice('Licence parc enregistrée',['id'=>(string)$l->getId(),'auteur'=>$this->acces->auteur()]);$this->addFlash('success','Licence enregistrée.');return $this->redirectToRoute('parc_it_licences');}catch(\Throwable $e){$this->erreur($e);}}
        return $this->render('informatique/licence_form.html.twig',compact('v','id')+['gestion'=>true]);
    }
}
