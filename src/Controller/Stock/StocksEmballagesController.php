<?php
namespace App\Controller\Stock;
use App\Service\Stock\StockEmballagesService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response,StreamedResponse};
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
    private function filtreConsultation(Request $request): array {
        $ligne=(string)$request->query->get('ligne','');
        if($ligne!==''&&!Uuid::isValid($ligne))throw $this->createNotFoundException('Filtre de ligne invalide.');
        $famille=(string)$request->query->get('famille','');
        if(!in_array($famille,['','PALETTES','SACHERIE'],true))throw $this->createNotFoundException('Type de stock invalide.');
        $lignes=$this->service->lignes();
        if($ligne!==''&&!array_filter($lignes,static fn(array $l): bool=>$l['id']===$ligne))throw $this->createNotFoundException('Ligne de stock introuvable.');
        $lignes=array_values(array_filter($lignes,static fn(array $l): bool=>($ligne===''||$l['id']===$ligne)&&($famille===''||$l['famille']===$famille)));
        return ['ligne'=>$ligne,'famille'=>$famille,'lignes'=>$lignes];
    }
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
        $criteres=$page==='consultation'?$this->filtreConsultation($request):['ligne'=>'','famille'=>'','lignes'=>$this->service->lignes()];
        $lignes=$criteres['lignes'];$totaux=['SACHERIE'=>['physique'=>0,'disponible'=>0,'inconnues'=>0],'PALETTES'=>['physique'=>0,'disponible'=>0,'inconnues'=>0]];
        foreach($lignes as $l){$f=$l['famille'];if($l['quantite']===null)++$totaux[$f]['inconnues'];else{$totaux[$f]['physique']+=(int)$l['quantite'];$totaux[$f]['disponible']+=(int)$l['disponible'];}}
        $filtre=$criteres['ligne'];$familleFiltre=$criteres['famille'];
        return $this->render($template,['installe'=>true,'page_module'=>$page,'operation'=>$operation,'admin'=>$admin,'dg'=>$dg,'erreur'=>$erreur,'saisie'=>$saisie,'lignes'=>$lignes,'totaux'=>$totaux,'categories'=>StockEmballagesService::CATEGORIES,'categories_saisie'=>$page==='inventaire'?StockEmballagesService::CATEGORIES:StockEmballagesService::CATEGORIES_ACTIVES,'proprietaires'=>$this->service->proprietaires(),'journal'=>$page==='consultation'?$this->service->journal(max(1,$request->query->getInt('page',1)),$filtre,$familleFiltre):['lignes'=>[],'total'=>0,'page'=>1,'pages'=>1],'filtre'=>$filtre,'famille_filtre'=>$familleFiltre,'lignes_filtre'=>$page==='consultation'?$this->service->lignes():$lignes,'attentes'=>in_array($page,['sortie','consultation'],true)?$this->service->attentes():[],'valides'=>in_array($page,['sortie','consultation'],true)?$this->service->bonsValides():[],'services'=>$page==='sortie'?$this->em->getRepository(Services::class)->findAll():[],'requete'=>(string)Uuid::v4()]);
    }
    private static function csvValeur(mixed $valeur): string {
        $texte=(string)($valeur??'');
        return preg_match('/^[\s\x00-\x1F]*[=+@-]/u',$texte)?"'".$texte:$texte;
    }
    private static function nombreExport(mixed $v): string { return $v===null?'Non renseigné':number_format((int)$v,0,',',' '); }
    private static function dateExport(?string $v): string { return $v?(new \DateTimeImmutable($v))->format('d/m/Y'):'—'; }
    #[Route('/consultation/export.csv',name:'app_stocks_emballages_csv',methods:['GET'])]
    public function exportCsv(Request $request): Response {
        $this->acces();if(!$this->service->disponible())throw $this->createNotFoundException('Module non installé.');
        $c=$this->filtreConsultation($request);
        $response=new StreamedResponse(function()use($c){
            $fh=fopen('php://output','wb');if($fh===false)throw new \RuntimeException('Flux CSV indisponible.');
            fwrite($fh,"\xEF\xBB\xBF");
            $ecrire=static function(array $ligne)use($fh): void {fputcsv($fh,array_map([self::class,'csvValeur'],$ligne),';','"','');};
            $ecrire(['Section','Date','Type stock','Propriétaire','Catégorie','Opération','Quantité (unités)','Solde comptable','Réservé','Disponible','Solde après','Statut','Motif','Référence / bon','Agent','Décision DG','Dernier inventaire']);
            foreach($c['lignes'] as $l)$ecrire(['SITUATION','',$l['famille']==='PALETTES'?'Stock Palette':'Stock Sacherie',$l['proprietaire'],StockEmballagesService::CATEGORIES[$l['famille']][$l['categorie']],'','',self::nombreExport($l['quantite']),self::nombreExport($l['reserve']),self::nombreExport($l['disponible']),'','','','','','',self::dateExport($l['date_inventaire'])]);
            foreach($this->service->journalExport($c['ligne'],$c['famille']) as $m)$ecrire(['MOUVEMENT',self::dateExport($m['date_operation']),$m['famille']==='PALETTES'?'Stock Palette':'Stock Sacherie',$m['proprietaire'],StockEmballagesService::CATEGORIES[$m['famille']][$m['categorie']],$m['type'],self::nombreExport($m['quantite']),'','','',self::nombreExport($m['apres']),$m['statut'],$m['motif'],($m['numero_bon']??'').(($m['reference']??'')!==''?' / '.$m['reference']:''),$m['agent'],($m['signature_agent']??'').' '.($m['signature_motif']??''),'']);
            fclose($fh);
        });
        $response->headers->set('Content-Type','text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition','attachment; filename="consultation-palettes-sacherie-'.date('Ymd-His').'.csv"');
        $response->headers->set('Cache-Control','private, no-store');$response->headers->set('X-Content-Type-Options','nosniff');return $response;
    }
    #[Route('/consultation/export.pdf',name:'app_stocks_emballages_export_pdf',methods:['GET'])]
    public function exportConsultationPdf(Request $request,pdfService $pdf): Response {
        $this->acces();if(!$this->service->disponible())throw $this->createNotFoundException('Module non installé.');
        $c=$this->filtreConsultation($request);$situation=[];$entrees=[];$sorties=[];$autres=[];$compteur=0;
        foreach($c['lignes'] as $l)$situation[]=[$l['famille']==='PALETTES'?'Stock Palette':'Stock Sacherie',$l['proprietaire'],StockEmballagesService::CATEGORIES[$l['famille']][$l['categorie']],self::nombreExport($l['quantite']),self::nombreExport($l['reserve']),self::nombreExport($l['disponible']),self::dateExport($l['date_inventaire'])];
        foreach($this->service->journalExport($c['ligne'],$c['famille']) as $m){
            if(++$compteur>10000)throw $this->createAccessDeniedException('Ce rapport dépasse 10 000 mouvements. Filtrez un type ou une ligne, ou utilisez le CSV complet. Aucun PDF tronqué n’est généré.');
            $ligne=[self::dateExport($m['date_operation']),$m['proprietaire'].' / '.StockEmballagesService::CATEGORIES[$m['famille']][$m['categorie']],$m['type'],self::nombreExport($m['quantite']),self::nombreExport($m['apres']),$m['statut'],($m['numero_bon']??'').' '.($m['reference']??''),$m['motif'].' / '.$m['agent']];
            if($m['type']==='ENTREE')$entrees[]=$ligne;elseif($m['type']==='SORTIE')$sorties[]=$ligne;else $autres[]=$ligne;
        }
        $libelle=$c['famille']==='PALETTES'?'Stock Palette':($c['famille']==='SACHERIE'?'Stock Sacherie':'Palettes et Sacherie');
        $criteres=[['Type de stock',$libelle],['Ligne / propriétaire / catégorie',$c['ligne']!==''?($c['lignes']? $c['lignes'][0]['proprietaire'].' / '.StockEmballagesService::CATEGORIES[$c['lignes'][0]['famille']][$c['lignes'][0]['categorie']]:'Aucune ligne compatible'):'Toutes les lignes'],['Période','Toutes les dates du filtre'],['Édition',date('d/m/Y H:i')],['Volume',count($c['lignes']).' lignes et '.$compteur.' mouvements'],['Unité','Nombre d’unités ; les cellules non inventoriées ne valent pas zéro'],['Règle comptable','Sortie déduite à l’enregistrement ; DG puis guérite, sans seconde déduction']];
        $tables=[['titre'=>'Situation actuelle par propriétaire et catégorie','entetes'=>['Type stock','Propriétaire','Catégorie','Solde comptable','Réservé','Disponible','Inventaire'],'poids'=>[15,15,23,12,10,12,13],'align'=>['L','L','L','R','R','R','C'],'lignes'=>$situation]];
        foreach(['Entrées de stock'=>$entrees,'Sorties de stock'=>$sorties,'Inventaires et changements d’état'=>$autres] as $titre=>$lignes)$tables[]=['titre'=>$titre,'entetes'=>['Date','Propriétaire / catégorie','Opération','Quantité','Solde après','Statut','Bon / référence','Motif / agent'],'poids'=>[10,23,12,9,10,12,14,25],'align'=>['C','L','L','R','R','L','L','L'],'lignes'=>$lignes];
        $bytes=$pdf->genererRapport('Consultation des stocks — '.$libelle,'Situation actuelle et historique complet des filtres',$criteres,$tables,'L');
        return new Response($bytes,200,['Content-Type'=>'application/pdf','Content-Disposition'=>'inline; filename="consultation-palettes-sacherie.pdf"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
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
