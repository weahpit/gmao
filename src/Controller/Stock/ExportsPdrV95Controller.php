<?php
namespace App\Controller\Stock;
use App\Service\Stock\{AccesStockPdr,InventairePdrV95,OperationsPdrV95,ExportTableauV95};
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
final class ExportsPdrV95Controller extends AbstractController
{
 public function __construct(private AccesStockPdr $acces,private InventairePdrV95 $inventory,private OperationsPdrV95 $operations,private ExportTableauV95 $export) {}
 private function date(Request $r): \DateTimeImmutable
 {
  $this->denyAccessUnlessGranted('IS_AUTHENTICATED_REMEMBERED');if(!$this->acces->peutVoir())throw $this->createAccessDeniedException();
  $text=$r->query->getString('date',(new \DateTimeImmutable('now',new \DateTimeZone('Africa/Abidjan')))->format('Y-m-d'));$d=\DateTimeImmutable::createFromFormat('!Y-m-d',$text,new \DateTimeZone('Africa/Abidjan'));
  if(!$d||$d->format('Y-m-d')!==$text)throw new \InvalidArgumentException('Date invalide.');return $d;
 }
 #[Route('/inventaires/export/{format}',name:'pdr_inventaire_export',requirements:['format'=>'xlsx|pdf'],methods:['GET'])]
 public function inventory(Request $r,string $format): Response
 {
  try{$d=$this->date($r);}catch(\InvalidArgumentException $e){return new Response($e->getMessage(),422);}
  $rows=[];foreach($this->inventory->extraire($d) as $a)$rows[]=[$a['nom'],$a['reference'],$a['code'],$a['entree'],$a['sortie'],$a['actuel'],$a['seuil'],$a['statut'],$a['anomalies'],$a['non_repartis']];
  return $this->exportResponse($format,'inventaire-pdr',$d,['Article','Référence','Code','Entrées','Sorties','Stock calculé','Seuil','État','Anomalies','Non répartis'],$rows);
 }
 #[Route('/stock/pdr/operations/export/{format}',name:'pdr_operations_export',requirements:['format'=>'xlsx|pdf'],methods:['GET'])]
 public function operations(Request $r,string $format): Response
 {
  try{$d=$this->date($r);}catch(\InvalidArgumentException $e){return new Response($e->getMessage(),422);}
  $rows=array_map(static fn($r)=>array_values($r),$this->operations->extraire($d));
  return $this->exportResponse($format,'operations-pdr',$d,['Article','Référence','Nature','Quantité','Service','Bon','Avant','Après','Heure','Observation'],$rows);
 }
 private function exportResponse(string $format,string $name,\DateTimeImmutable $d,array $headers,array $rows): Response
 {
  $title=$name==='inventaire-pdr'?'Inventaire PDR':'Opérations journalières PDR';$subtitle='Date : '.$d->format('d/m/Y').' — Heure d’Abidjan';
  $bytes=$format==='pdf'?$this->export->pdf($title,$subtitle,$headers,$rows):$this->export->xlsx($title,$subtitle,$headers,$rows);
  return new Response($bytes,200,['Content-Type'=>$format==='pdf'?'application/pdf':'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','Content-Disposition'=>'attachment; filename="'.$name.'-'.$d->format('Y-m-d').'.'.$format.'"','Cache-Control'=>'private, no-store']);
 }
 #[Route('/stock/pdr/operations/liste',name:'pdr_operations_liste',methods:['GET'])]
 public function list(Request $r): Response
 {
  try{$d=$this->date($r);}catch(\InvalidArgumentException $e){return $this->json(['error'=>$e->getMessage()],422);}
  $response=$this->json(['data'=>$this->operations->extraire($d)]);$response->headers->set('Cache-Control','private, no-store');return $response;
 }
}
