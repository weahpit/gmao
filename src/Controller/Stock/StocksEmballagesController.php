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
        $this->acces();$admin=$this->isGranted('ROLE_ADMIN');$dg=$admin||$this->isGranted('ROLE_DG');
        if(!$this->service->disponible())return $this->render('stocks_emballages/index.html.twig',['installe'=>false,'admin'=>$admin,'dg'=>$dg]);
        $erreur=null;$saisie=[];
        if($request->isMethod('POST')){
            $saisie=$request->request->all();
            if(!$this->isCsrfTokenValid('stocks_emballages',(string)$request->request->get('_token')))throw $this->createAccessDeniedException('Session expirée. Rechargez la page.');
            $action=(string)$request->request->get('action');
            if(in_array($action,['reprise','creer'],true)||in_array($saisie['type']??'',['INITIALISATION','INVENTAIRE'],true))$this->denyAccessUnlessGranted('ROLE_ADMIN');
            try{
                [$agent,$agentId]=$this->acteur();
                if($action==='reprise'){
                    if($request->request->get('confirmer')!=='oui')throw new \InvalidArgumentException('Confirmez que la date correspond à l’inventaire source.');
                    $r=$this->service->reprendre((string)$request->request->get('date'),$agent,$agentId);
                    $message=$r['importe'].' lignes reprises, '.$r['ignore'].' déjà inventoriées et conservées. Cellules vides non renseignées.';
                }elseif($action==='creer'){
                    $parts=explode('|',(string)$request->request->get('designation'));
                    $this->service->creer($parts[0]??'',(string)$request->request->get('proprietaire'),$parts[1]??'');$message='Ligne ajoutée (ou déjà existante). Procédez à son comptage.';
                }elseif($action==='mouvement'){
                    $v=[];foreach(['stock','type','quantite','date','motif','reference','requete','cible','service','demandeur','destinataire','emplacement'] as $k)$v[$k]=(string)$request->request->get($k,'');
                    $this->service->mouvement($v,$agent,$agentId);$message=$v['type']==='SORTIE'?'Sortie comptable enregistrée et bon PDR créé. Attendre la signature DG puis le contrôle guérite avant toute sortie du site.':'Opération enregistrée.';
                }else throw new \InvalidArgumentException('Action inconnue.');
                $this->addFlash('success',$message);return $this->redirectToRoute('app_stocks_emballages');
            }catch(\InvalidArgumentException $e){$erreur=$e->getMessage();}
        }
        $lignes=$this->service->lignes();$totaux=['SACHERIE'=>['physique'=>0,'disponible'=>0,'inconnues'=>0],'PALETTES'=>['physique'=>0,'disponible'=>0,'inconnues'=>0]];
        foreach($lignes as $l){$f=$l['famille'];if($l['quantite']===null)++$totaux[$f]['inconnues'];else{$totaux[$f]['physique']+=(int)$l['quantite'];$totaux[$f]['disponible']+=(int)$l['disponible'];}}
        $filtre=(string)$request->query->get('ligne','');if($filtre!==''&&!Uuid::isValid($filtre))$filtre='';
        return $this->render('stocks_emballages/index.html.twig',['installe'=>true,'operation'=>(in_array($request->query->get('operation'),['ENTREE','SORTIE'],true)?$request->query->get('operation'):'ENTREE'),'admin'=>$admin,'dg'=>$dg,'erreur'=>$erreur,'saisie'=>$saisie,'lignes'=>$lignes,'totaux'=>$totaux,'categories'=>StockEmballagesService::CATEGORIES,'journal'=>$this->service->journal(max(1,$request->query->getInt('page',1)),$filtre),'filtre'=>$filtre,'attentes'=>$this->service->attentes(),'valides'=>$this->service->bonsValides(),'services'=>$this->em->getRepository(Services::class)->findAll(),'requete'=>(string)Uuid::v4()]);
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
        return $this->redirectToRoute('app_stocks_emballages');
    }
}
