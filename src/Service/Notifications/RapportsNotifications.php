<?php
declare(strict_types=1);
namespace App\Service\Notifications;
use App\Service\Stock\StockInitialService;
use App\Service\Logistique\{ApurementCvs,ApurementCvsExport,IndicateursDossier};
use App\Entity\Logistique\Dossier;
use App\Services\pdfService;
use Doctrine\ORM\EntityManagerInterface;

/** Photographies de la base au moment de l'édition. Aucune conversion kg/litres. */
final class RapportsNotifications
{
    public function __construct(private StockInitialService $stocks,private ApurementCvs $cvs,private ApurementCvsExport $exportCv,private IndicateursDossier $indicateurs,private pdfService $pdf,private EntityManagerInterface $em) {}
    private function table(string $titre,array $headers,array $rows): array
    {
        return ['titre'=>$titre,'entetes'=>$headers,'poids'=>array_fill(0,count($headers),1),'lignes'=>$rows?:[array_pad(['Aucune donnée'],count($headers),'')],'align'=>array_fill(0,count($headers),'L')];
    }
    private function piece(string $nom,string $bytes): array
    {
        if(!str_starts_with($bytes,'%PDF-'))throw new \RuntimeException('Rapport PDF invalide.');
        return ['type'=>'pdf','nom'=>$nom,'base64'=>base64_encode($bytes)];
    }
    public function stock(bool $detail,\DateTimeImmutable $date): array
    {
        $data=$this->stocks->apercu();$rows=[];
        foreach($data['parRubrique'] as $rubrique=>$ligne) {
            if(!CatalogueNotifications::dechets($rubrique))continue;
            $lignes=$detail?$ligne['parNature']:['Toutes natures'=>$ligne];
            foreach($lignes as $nature=>$l)foreach(['Kg','Litres'] as $u) {
                $rows[]=[$rubrique,$nature,$u,number_format($l['stockInitial'.$u],3,',',' '),number_format($l['entree'.$u],3,',',' '),number_format($l['sortie'.$u],3,',',' '),number_format($l['stockFinal'.$u],3,',',' ')];
            }
        }
        $bytes=$this->pdf->genererRapport('Point des stocks déchets et refonte — '.($detail?'détaillé':'consolidé'),'Édité le '.$date->format('d/m/Y H:i'),[['Source','État courant du stock ; inventaire actif et mouvements postérieurs'],['Lecture','Unités séparées, même calcul que la consultation des stocks']],[$this->table($detail?'Détail par rubrique et nature':'Consolidation par rubrique',['Rubrique','Nature','Unité','Initial','Entrées','Sorties','Stock final'],$rows)],'L');
        return [$this->piece('Stocks-'.($detail?'detail':'consolide').'-'.$date->format('Ymd').'.pdf',$bytes)];
    }
    public function embarquements(\DateTimeImmutable $date): array
    {
        $dossiers=$this->em->getRepository(Dossier::class)->findBy([],['numero_ot'=>'ASC']);$ind=$this->indicateurs->pourDossiers($dossiers);
        $rows=[];$groupes=['Non embarqués'=>['nb'=>0,'kg'=>0.0],'Embarqués, documents en cours'=>['nb'=>0,'kg'=>0.0],'Terminés à 100 %'=>['nb'=>0,'kg'=>0.0]];
        foreach($dossiers as $d) {
            $i=$ind[(string)$d->getId()];$group=$i['pourcentage']===100?'Terminés à 100 %':($d->getDateEmbarquement()?'Embarqués, documents en cours':'Non embarqués');
            ++$groupes[$group]['nb'];$groupes[$group]['kg']+=(float)($d->getTonnage()??0);
            $rows[]=[$d->getNumeroOt()??'Non renseigné',number_format((float)$d->getTonnage(),3,',',' '),$i['pourcentage'].' %',$d->getBooking()??'—',$d->getDateEmbarquement()?->format('d/m/Y')??'—',$d->getRemiseDoc()?->format('d/m/Y')??'—',$d->getCvExecution()??'—'];
        }
        $subtitle='État courant édité le '.$date->format('d/m/Y H:i');$criteria=[['Périmètre','Tous les dossiers de la base, y compris ceux des semaines précédentes']];
        $detail=$this->pdf->genererRapport('OT — état hebdomadaire détaillé',$subtitle,$criteria,[$this->table('Dossiers',['OT','Tonnage kg','Avancement','Booking','Embarquement','Remise docs','CV exécution'],$rows)],'L');
        $summary=[];foreach($groupes as $g=>$v)$summary[]=[$g,(string)$v['nb'],number_format($v['kg'],3,',',' ')];
        $consolide=$this->pdf->genererRapport('OT — état hebdomadaire consolidé',$subtitle,$criteria,[$this->table('Synthèse par état',['État','Nombre d’OT','Tonnage kg'],$summary)],'L');
        $cv=$this->cvs->donnees();$cvRows=[];
        foreach($cv['groupes'] as $g)$cvRows[]=[$g['numero'],number_format($g['volume']/1000,3,',',' '),number_format($g['octroye']/1000,3,',',' '),number_format($g['consomme']/1000,3,',',' '),number_format($g['restant']/1000,3,',',' '),number_format($g['aOctroyer']/1000,3,',',' ')];
        $tables=[$this->table('CV de déblocage',['CV','Accordé kg','Octroyé kg','Consommé kg','Solde apurement kg','À octroyer kg'],$cvRows)];
        if($cv['alertes'])$tables[]=$this->table('Anomalies à vérifier',['Avertissement'],array_map(static fn($a)=>[$a],$cv['alertes']));
        $cvSummary=$this->pdf->genererRapport('CV — état hebdomadaire consolidé',$subtitle,[['Lecture',$cv['note']]],$tables,'L');
        return [$this->piece('OT-detail.pdf',$detail),$this->piece('OT-consolide.pdf',$consolide),$this->piece('CV-detail.pdf',$this->exportCv->pdf($cv)),$this->piece('CV-consolide.pdf',$cvSummary)];
    }
}
