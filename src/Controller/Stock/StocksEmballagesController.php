<?php
namespace App\Controller\Stock;
use App\Service\Stock\StockEmballagesService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Services;
use App\Entity\BonSortie;
use App\Services\pdfService;
#[Route('/stock/emballages')]
final class StocksEmballagesController extends AbstractController
{
    public function __construct(private StockEmballagesService $service, private EntityManagerInterface $em){}
    private function acces(): void {
        $this->denyAccessUnlessGranted('ROLE_USER');
        if(!$this->isGranted('ROLE_ADMIN')&&!$this->isGranted('ROLE_DG')&&!$this->isGranted('ROLE_DL')&&!$this->isGranted('ROLE_SAISIE_STOCK')&&!$this->isGranted('ROLE_PDR'))throw $this->createAccessDeniedException('Accès réservé aux profils stock, DL et DG.');
    }
    private function acteur(): array {
        $u=$this->getUser();return [$u->getUserIdentifier(),method_exists($u,'getId')?(string)$u->getId():''];
    }
    #[Route('',name:'app_stocks_emballages',methods:['GET','POST'])]
    public function index(Request $request): Response {
        // Compatibilité avec les liens V62–V64, y compris les anciens formulaires POST.
        $page=$request->query->get('operation')==='SORTIE'?'sortie':'entrees';
        if($request->isMethod('POST')){
            $type=(string)$request->request->get('type','');
            if(in_array($type,['INITIALISATION','INVENTAIRE','TRANSFERT'],true)||in_array($request->request->get('action'),['reprise','creer'],true))$page='inventaire';
            elseif($type==='SORTIE')$page='sortie';
            return $this->afficher($request,$page);
        }
        $this->acces();
        return $this->redirectToRoute('app_stocks_emballages_'.$page,['ligne'=>$request->query->get('ligne',''),'page'=>max(1,$request->query->getInt('page',1))]);
    }
    #[Route('/entrees',name:'app_stocks_emballages_entrees',methods:['GET','POST'])]
    public function entrees(Request $request): Response { return $this->afficher($request,'entrees'); }
    #[Route('/sortie',name:'app_stocks_emballages_sortie',methods:['GET','POST'])]
    public function sortie(Request $request): Response { return $this->afficher($request,'sortie'); }
    #[Route('/inventaire',name:'app_stocks_emballages_inventaire',methods:['GET','POST'])]
    public function inventaire(Request $request): Response { return $this->afficher($request,'inventaire'); }
    #[Route('/consultation',name:'app_stocks_emballages_consultation',methods:['GET'])]
    public function consultation(Request $request): Response { return $this->afficher($request,'consultation'); }
    private function afficher(Request $request,string $page): Response {
        $template='stocks_emballages/'.$page.'.html.twig';
        $operation=['entrees'=>'ENTREE','sortie'=>'SORTIE','inventaire'=>'INVENTAIRE','consultation'=>'CONSULTATION'][$page];
        $this->acces();$admin=$this->isGranted('ROLE_ADMIN');$dg=$admin||$this->isGranted('ROLE_DG');
        if(!$this->service->disponible())return $this->render($template,['installe'=>false,'admin'=>$admin,'dg'=>$dg,'page_module'=>$page,'operation'=>$operation]);
        $erreur=null;$saisie=['proprietaire'=>(string)$request->query->get('proprietaire','')];
        if($request->isMethod('POST')){
            $saisie=$request->request->all();
            if(!$this->isCsrfTokenValid('stocks_emballages',(string)$request->request->get('_token')))throw $this->createAccessDeniedException('Session expirée. Rechargez la page.');
            $action=(string)$request->request->get('action');
            if(in_array($action,['reprise','creer','proprietaire'],true)||in_array($saisie['type']??'',['INITIALISATION','INVENTAIRE'],true))$this->denyAccessUnlessGranted('ROLE_ADMIN');
            try{
                if($page==='consultation')throw $this->createAccessDeniedException('La consultation est en lecture seule.');
                if(!in_array($action,['mouvement','proprietaire'],true)&&$page!=='inventaire')throw new \InvalidArgumentException('Cette action est réservée à la page Inventaire.');
                if($action==='mouvement'){
                    $autorisations=['entrees'=>['ENTREE'],'sortie'=>['SORTIE'],'inventaire'=>['INITIALISATION','INVENTAIRE','TRANSFERT']];
                    if(!in_array($saisie['type']??'',$autorisations[$page]??[],true))throw new \InvalidArgumentException('Cette opération ne correspond pas à la page ouverte.');
                }
                [$agent,$agentId]=$this->acteur();
                if($action==='proprietaire'){
                    $nom=$this->service->ajouterProprietaire((string)$request->request->get('nouveau_proprietaire'));
                    $this->addFlash('success','Propriétaire '.$nom.' disponible. Ses six catégories ont été ajoutées sans modifier les quantités existantes ; les nouvelles lignes sont à inventorier.');
                    return $this->redirectToRoute('app_stocks_emballages_'.$page,['proprietaire'=>$nom]);
                }elseif($action==='reprise'){
                    if($request->request->get('confirmer')!=='oui')throw new \InvalidArgumentException('Confirmez que la date correspond à l’inventaire source.');
                    $r=$this->service->reprendre((string)$request->request->get('date'),$agent,$agentId);
                    $message=$r['importe'].' lignes reprises, '.$r['ignore'].' déjà inventoriées et conservées. Cellules vides non renseignées.';
                }elseif($action==='creer'){
                    $parts=explode('|',(string)$request->request->get('designation'));
                    $this->service->creer($parts[0]??'',(string)$request->request->get('proprietaire'),$parts[1]??'');$message='Ligne ajoutée (ou déjà existante). Procédez à son comptage.';
                }elseif($action==='mouvement'){
                    $v=[];foreach(['stock','type','quantite','date','motif','reference','requete','cible','service','demandeur','destinataire','emplacement'] as $k)$v[$k]=(string)$request->request->get($k,'');
                    if(isset($saisie['famille'],$saisie['categorie'],$saisie['proprietaire']))$v['stock']=$this->service->resoudreLigne((string)$saisie['famille'],(string)$saisie['categorie'],(string)$saisie['proprietaire'],$page==='inventaire');
                    $this->service->mouvement($v,$agent,$agentId);$message=$v['type']==='SORTIE'?'Sortie comptable enregistrée et bon PDR créé. Attendre la signature DG puis le contrôle guérite avant toute sortie du site.':'Opération enregistrée.';
                }else throw new \InvalidArgumentException('Action inconnue.');
                $this->addFlash('success',$message);return $this->redirectToRoute('app_stocks_emballages_'.$page);
            }catch(\InvalidArgumentException $e){$erreur=$e->getMessage();}
        }
        $lignes=$this->service->lignes();$totaux=['SACHERIE'=>['physique'=>0,'disponible'=>0,'inconnues'=>0],'PALETTES'=>['physique'=>0,'disponible'=>0,'inconnues'=>0]];
        foreach($lignes as $l){$f=$l['famille'];if($l['quantite']===null)++$totaux[$f]['inconnues'];else{$totaux[$f]['physique']+=(int)$l['quantite'];$totaux[$f]['disponible']+=(int)$l['disponible'];}}
        $filtre=(string)$request->query->get('ligne','');if($filtre!==''&&!Uuid::isValid($filtre))$filtre='';
        return $this->render($template,['installe'=>true,'page_module'=>$page,'operation'=>$operation,'admin'=>$admin,'dg'=>$dg,'erreur'=>$erreur,'saisie'=>$saisie,'lignes'=>$lignes,'totaux'=>$totaux,'categories'=>StockEmballagesService::CATEGORIES,'categories_saisie'=>$page==='inventaire'?StockEmballagesService::CATEGORIES:StockEmballagesService::CATEGORIES_ACTIVES,'proprietaires'=>$this->service->proprietaires(),'journal'=>$page==='consultation'?$this->service->journal(max(1,$request->query->getInt('page',1)),$filtre):['lignes'=>[],'total'=>0,'page'=>1,'pages'=>1],'filtre'=>$filtre,'attentes'=>in_array($page,['sortie','consultation'],true)?$this->service->attentes():[],'valides'=>in_array($page,['sortie','consultation'],true)?$this->service->bonsValides():[],'services'=>$page==='sortie'?$this->em->getRepository(Services::class)->findAll():[],'requete'=>(string)Uuid::v4()]);
    }
    #[Route('/bon/{id}',name:'app_stocks_emballages_bon',methods:['GET'])]
    public function bon(string $id): Response {
        $this->acces();
        if(!$this->service->disponible())throw $this->createNotFoundException('Module non installé.');
        try{$m=$this->service->bon($id);}catch(\InvalidArgumentException $e){throw $this->createNotFoundException($e->getMessage());}
        $bon=$this->em->find(BonSortie::class,$m['bon_id']);
        return $this->render('stocks_emballages/bon.html.twig',['m'=>$m,'bon'=>$bon,'categorie'=>StockEmballagesService::CATEGORIES[$m['famille']][$m['categorie']]]);
    }
    #[Route('/pdf/{id}',name:'app_stocks_emballages_pdf',methods:['GET'])]
    public function pdf(string $id,pdfService $pdf): Response {
        $this->acces();
        try{$m=$this->service->bon($id);}catch(\InvalidArgumentException $e){throw $this->createNotFoundException($e->getMessage());}
        $bon=$this->em->find(BonSortie::class,$m['bon_id']);if(!$bon)throw $this->createNotFoundException('Bon commun non rattaché.');
        $infos=['reference'=>$bon->getReference(),'date'=>$bon->getCreatedAt()?->format('d/m/Y H:i'),'service'=>$bon->getService(),'demandeur'=>$bon->getDemandeur(),'etabli_par'=>$bon->getEtabliPar(),'statut'=>$bon->getStatut(),'signe_par'=>$bon->getSignePar(),'signe_at'=>$bon->getSigneAt()?->format('d/m/Y H:i'),'cloture_par'=>$bon->getCloturePar(),'cloture_at'=>$bon->getClotureAt()?->format('d/m/Y H:i')];
        $qr=json_encode(['app'=>'CITRAC','typ'=>'BON_SORTIE','ref'=>$bon->getReference(),'tok'=>$bon->getToken()],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        $bytes=$pdf->genererBonSortie($infos,$bon->getLignes()??[],$qr);
        return new Response($bytes,200,['Content-Type'=>'application/pdf','Content-Disposition'=>'inline; filename="bon-sortie-'.$bon->getReference().'.pdf"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
    #[Route('/signature/{id}',name:'app_stocks_emballages_signature',methods:['POST'])]
    public function signature(string $id,Request $request): Response {
        $this->acces();if(!$this->isGranted('ROLE_ADMIN')&&!$this->isGranted('ROLE_DG'))throw $this->createAccessDeniedException('Signature réservée à la DG.');
        if(!$this->isCsrfTokenValid('signature_emballage_'.$id,(string)$request->request->get('_token')))throw $this->createAccessDeniedException('Session expirée.');
        $decision=(string)$request->request->get('decision');if(!in_array($decision,['valider','annuler'],true))throw $this->createNotFoundException('Décision inconnue.');
        try{[$a,$aid]=$this->acteur();$this->service->signer($id,$decision==='valider',$a,$aid,(string)$request->request->get('motif'));$this->addFlash('success','Décision enregistrée.');}
        catch(\InvalidArgumentException $e){$this->addFlash('error',$e->getMessage());}
        return $this->redirectToRoute('app_stocks_emballages_sortie');
    }
}
