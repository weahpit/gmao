<?php
namespace App\Service\Dashboard;

use App\Entity\Logistique\{CvDeblocage, CvExecution, Dossier, FormuleExport};
use App\Entity\Production\Lot;
use App\Entity\Rh\{Employe, Contrat, Absence, Pointage};
use App\Service\Logistique\PoidsFeve;
use Doctrine\ORM\EntityManagerInterface;

/** Agrégats uniquement : aucune identité, salaire ou donnée médicale dans la page PIN. */
final class SupervisionV59
{
    public function __construct(private EntityManagerInterface $em, private DonneesTableauDeBord $dashboard) {}

    private function lire(callable $calcul): array
    {
        try { return $calcul(); }
        catch (\Throwable $e) { return ['erreur'=>$e->getMessage() ?: get_class($e)]; }
    }

    public function collecter(): array
    {
        return [
            'cvApuration'=>$this->lire(fn()=> $this->cvApuration()),
            'cvEvolution'=>$this->lire(fn()=> $this->cvEvolution()),
            'dossiers'=>$this->lire(fn()=> $this->dossiers()),
            'production'=>$this->lire(fn()=> $this->production()),
            'rh'=>$this->lire(fn()=> $this->rh()),
            'rhServices'=>$this->lire(fn()=> $this->dashboard->effectifParService()),
            'rhContrats'=>$this->lire(fn()=> $this->dashboard->contratsParType()),
            'rhMouvements'=>$this->lire(fn()=> $this->dashboard->embauchesDeparts()),
        ];
    }

    private function cvApuration(): array
    {
        $rows=$this->em->createQuery('SELECT c.numero_cv AS numero, c.poids AS accorde FROM '.CvDeblocage::class.' c ORDER BY c.numero_cv')->getArrayResult();
        $alloc=[]; $used=[];
        foreach ($this->em->createQuery('SELECT c.numero_cv AS numero, SUM(e.poids) AS total FROM '.CvExecution::class.' e JOIN e.code_cv_deblocage c GROUP BY c.numero_cv')->getArrayResult() as $r) $alloc[$r['numero']]=(float)$r['total'];
        foreach ($this->em->createQuery('SELECT c.numero_cv AS numero, f.utilise AS utilise, p.libelle AS libelle FROM '.FormuleExport::class.' f JOIN f.execution e JOIN e.code_cv_deblocage c LEFT JOIN f.dossier d LEFT JOIN d.produit p')->getArrayResult() as $r) {
            $grammes=(int) round(((float)($r['utilise'] ?? 0)) * 1000);
            $used[$r['numero']]=($used[$r['numero']] ?? 0) + PoidsFeve::grammesLibelle($grammes, $r['libelle'] ?? null) / 1000;
        }
        $lignes=[]; $apures=0;
        foreach ($rows as $r) {
            $accorde=(float)($r['accorde']??0); $u=$used[$r['numero']]??0; $solde=$accorde-$u;
            if ($accorde>0 && $solde<=0.001) $apures++;
            $lignes[]=['numero'=>$r['numero'],'accorde'=>round($accorde,3),'octroye'=>round($alloc[$r['numero']]??0,3),'utilise'=>round($u,3),'restant'=>round(max(0,$solde),3),'depasse'=>round(max(0,-$solde),3),'taux'=>$accorde>0?round($u*100/$accorde,1):null];
        }
        usort($lignes,static fn($a,$b)=>($b['restant']<=>$a['restant']) ?: strcmp($a['numero'],$b['numero']));
        $visible=array_slice($lignes,0,12);
        return ['categories'=>array_column($visible,'numero'),'series'=>[
            ['nom'=>'Consommé (kg fève)','donnees'=>array_column($visible,'utilise')],
            ['nom'=>'Reste à apurer (kg fève)','donnees'=>array_column($visible,'restant')],
        ],'lignes'=>$lignes,'nombre'=>count($lignes),'apures'=>$apures,'limite'=>12];
    }

    /** La date d'embarquement rattache les consommations actuelles aux mois.
     * Ce n'est pas un journal de modifications historiques des volumes. */
    private function cvEvolution(): array
    {
        $du=new \DateTimeImmutable('first day of -5 months 00:00:00'); $au=new \DateTimeImmutable('tomorrow');
        $base=' FROM '.FormuleExport::class.' f JOIN f.dossier d LEFT JOIN d.produit p';
        $rows=$this->em->createQuery('SELECT d.date_embarquement AS jour, f.utilise AS utilise, p.libelle AS libelle'.$base.' WHERE d.date_embarquement < :au')->setParameter('au',$au)->getArrayResult();
        $avant=0.0; $nonDates=0.0;
        $mensuel=[]; $labels=[];
        for($m=$du;$m<$au;$m=$m->modify('+1 month')) { $mensuel[$m->format('Y-m')]=0.0; $labels[]=$m->format('m/Y'); }
        foreach($rows as $r) {
            $grammes=(int) round(((float)($r['utilise'] ?? 0)) * 1000);
            $kg=PoidsFeve::grammesLibelle($grammes, $r['libelle'] ?? null) / 1000;
            if($r['jour']===null) { $nonDates+=$kg; continue; }
            $d=$r['jour'] instanceof \DateTimeInterface ? $r['jour'] : new \DateTimeImmutable((string)$r['jour']);
            if($d < $du) { $avant+=$kg; continue; }
            $cle=$d->format('Y-m'); if(isset($mensuel[$cle]))$mensuel[$cle]+=$kg;
        }
        $cumul=[]; foreach($mensuel as $v){$avant+=$v;$cumul[]=round($avant,3);}
        return ['categories'=>$labels,'series'=>[
            ['nom'=>'Consommation du mois embarqué (kg fève)','donnees'=>array_map(static fn($v)=>round($v,3),array_values($mensuel))],
            ['nom'=>'Consommation cumulée datée (kg fève)','donnees'=>$cumul],
        ],'nonDates'=>round($nonDates,3)];
    }

    private function dossiers(): array
    {
        $bins=[0,0,0,0];$page=0;$total=0;$retards=0;
        $service=new \App\Service\Logistique\IndicateursDossier($this->em);
        do {
            $batch=$this->em->getRepository(Dossier::class)->createQueryBuilder('d')->where('d.cloture = :non OR d.cloture IS NULL')->setParameter('non',false)->orderBy('d.id','ASC')->setFirstResult($page*200)->setMaxResults(200)->getQuery()->getResult();
            foreach($service->pourDossiers($batch) as $i){$p=$i['pourcentage'];$bins[$p<25?0:($p<50?1:($p<100?2:3))]++;$total++;if($i['depasse'])$retards++;}
            foreach($batch as $d)$this->em->detach($d);$page++;
        }while(count($batch)===200);
        return ['categories'=>['0–24 %','25–49 %','50–99 %','100 %'],'series'=>[['nom'=>'Dossiers non clôturés','donnees'=>$bins]],'nombre'=>$total,'retards'=>$retards];
    }

    private function production(): array
    {
        $du=new \DateTimeImmutable('first day of -11 months 00:00:00');$au=new \DateTimeImmutable('tomorrow');
        $m=$this->em->getClassMetadata(Lot::class);$platform=$this->em->getConnection()->getDatabasePlatform();$q=static fn(string $s):string=>$platform->quoteIdentifier($s);
        $table=$m->getTableName();if($m->getSchemaName()&&!str_contains($table,'.'))$table=$m->getSchemaName().'.'.$table;
        $table=implode('.',array_map($q,explode('.',$table)));$date=$q($m->getColumnName('date_prod'));$poids=$q($m->getColumnName('pn_th'));
        $rows=$this->em->getConnection()->fetchAllAssociative('SELECT CAST('.$date.' AS DATE) AS jour, COUNT(*) AS n, SUM(COALESCE('.$poids.',0)) AS kg FROM '.$table.' WHERE '.$date.' >= :du AND '.$date.' < :au GROUP BY CAST('.$date.' AS DATE) ORDER BY jour',['du'=>$du->format('Y-m-d'),'au'=>$au->format('Y-m-d')]);
        $sansDate=(int)$this->em->getRepository(Lot::class)->count(['date_prod'=>null]);$result=[];
        foreach(['jour','semaine','mois'] as $periode){
            $debut=match($periode){'jour'=>new \DateTimeImmutable('today -29 days'),'semaine'=>new \DateTimeImmutable('monday this week -11 weeks'),default=>$du};
            $pas=match($periode){'jour'=>'+1 day','semaine'=>'+1 week',default=>'+1 month'};$bins=[];$labels=[];
            for($d=$debut;$d<$au;$d=$d->modify($pas)){$cle=$d->format('Y-m-d');$bins[$cle]=['n'=>0,'kg'=>0.0];$labels[]=match($periode){'jour'=>$d->format('d/m'),'semaine'=>'Sem. '.$d->format('d/m'),default=>$d->format('m/Y')};}
            foreach($rows as $r){$d=new \DateTimeImmutable((string)$r['jour']);$cle=match($periode){'jour'=>$d->format('Y-m-d'),'semaine'=>$d->modify('monday this week')->format('Y-m-d'),default=>$d->format('Y-m-01')};if(isset($bins[$cle])){$bins[$cle]['n']+=(int)$r['n'];$bins[$cle]['kg']+=(float)$r['kg'];}}
            $result[$periode]=['categories'=>$labels,'series'=>[['nom'=>'Lots produits','donnees'=>array_column($bins,'n')]],'poids'=>array_map(static fn($v)=>round($v,3),array_column($bins,'kg')),'total'=>array_sum(array_column($bins,'n')),'poidsTotal'=>round(array_sum(array_column($bins,'kg')),3)];
        }
        $result['sansDate']=$sansDate;return $result;
    }

    private function rh(): array
    {
        $today=new \DateTimeImmutable('today');$du=new \DateTimeImmutable('first day of this month');$au=new \DateTimeImmutable('first day of next month');
        $count=fn(string $dql,array $p=[]):int=>(int)$this->em->createQuery($dql)->setParameters($p)->getSingleScalarResult();
        return [
            'effectif'=>(int)$this->em->getRepository(Employe::class)->count(['statut'=>Employe::STATUT_ACTIF]),
            'contrats'=>(int)$this->em->getRepository(Contrat::class)->count(['statut'=>Contrat::EN_COURS]),
            'absents'=>$count('SELECT COUNT(DISTINCT IDENTITY(a.employe)) FROM '.Absence::class.' a WHERE a.statut = :statut AND a.dateDebut <= :jour AND a.dateFin >= :jour',['statut'=>Absence::VALIDE_RH,'jour'=>$today]),
            'aValider'=>$count('SELECT COUNT(a.id) FROM '.Absence::class.' a WHERE a.statut IN (:statuts)',['statuts'=>[Absence::SOUMIS,Absence::VALIDE_CHEF]]),
            'retards'=>$count('SELECT COUNT(p.id) FROM '.Pointage::class.' p WHERE p.jour >= :du AND p.jour < :au AND p.retardMinutes > 0',['du'=>$du,'au'=>$au]),
            'echeances'=>$count('SELECT COUNT(c.id) FROM '.Contrat::class.' c WHERE c.statut = :statut AND c.dateFin >= :jour AND c.dateFin < :fin',['statut'=>Contrat::EN_COURS,'jour'=>$today,'fin'=>$today->modify('+31 days')]),
        ];
    }
}
