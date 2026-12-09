<?php
namespace App\Service\Stock;
use App\Entity\MouvementEquipement;
use Doctrine\ORM\EntityManagerInterface;
final class OperationsPdrV95
{
 public function __construct(private EntityManagerInterface $em,private CalculInventairePdr $calcul,private AccesStockPdr $acces) {}
 public function extraire(\DateTimeImmutable $date): array
 {
  $from=$date->setTime(0,0);$to=$from->modify('+1 day');
  $mvts=$this->em->createQueryBuilder()->select('m','e','t','c','f','s','p')
   ->from(MouvementEquipement::class,'m')->leftJoin('m.code_equipement','e')->leftJoin('m.code_equipement_type','t')
   ->leftJoin('t.categorie','c')->leftJoin('c.code_famille','f')->leftJoin('m.code_service','s')->leftJoin('m.emplacement','p')
   ->where('COALESCE(m.date_operation,m.created_at) >= :from AND COALESCE(m.date_operation,m.created_at) < :to')
   ->setParameter('from',$from)->setParameter('to',$to)->orderBy('m.created_at','DESC')->getQuery()->getResult();
  $rows=[];
  foreach($mvts as $m) {
   $type=$m->getCodeEquipement()?->getCodeEquipementType() ?? $m->getCodeEquipementType();
   if (!$this->acces->familleAutorisee($type?->getCategorie()?->getCodeFamille()?->getLibelle())) continue;
   $nature=match($m->getTypeMvt()){'1'=>'ENTREE','2'=>'SORTIE',default=>'ANOMALIE'};
   try{$q=$this->calcul->quantite($m);$warning='';}catch(\DomainException){$q=null;$warning='Quantité invalide';}
   $rows[]=['article'=>$m->getCodeEquipement()?->getNom() ?? $type?->getNomEquipement() ?? 'Sans article',
    'reference'=>$m->getCodeEquipement()?->getModele() ?? '', 'nature'=>$nature,'qte'=>$q,
    'service'=>$m->getCodeService()?->getLibelle()??'', 'bon'=>$m->getNumeroBon()??$m->getBonLivraison()??'',
    'avant'=>$m->getStockAvant(),'apres'=>$m->getStockApres(),
    'heure'=>$m->getCreatedAt()?->setTimezone(new \DateTimeZone('Africa/Abidjan'))->format('H:i')??'',
    'observation'=>trim(($m->getObservation()??'').' '.$warning)];
  }
  return $rows;
 }
}
