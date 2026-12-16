<?php

declare(strict_types=1);
namespace App\Service\Logistique;
use App\Entity\Logistique\{CvDeblocage,CvExecution,FormuleExport,Dossier};
use Doctrine\ORM\EntityManagerInterface;

/** Lecture seule, calculs en grammes, sans double comptage des OT. */
final class ApurementCvs
{
    public const NOTE = 'Solde CV EXECUTION : solde restant après la ligne, conformément au modèle. Solde CV DEBLOCAGE : volume accordé moins les consommations cumulées, distinct du solde à octroyer. Pour les produits finis (masse, tourteaux, beurre), la consommation est convertie en poids fève : poids fève = 1,25 × poids formule ; les fèves restent à l’équivalent 1 pour 1. Ordre : numéro d’exécution puis numéro de formule (pas un historique daté). Les OT anciens sans formule sont imputés une seule fois.';

    public function __construct(private EntityManagerInterface $em) {}

    public function donnees(string $filtre = ''): array
    {
        $debs=$this->em->getRepository(CvDeblocage::class)->findBy([],['numero_cv'=>'ASC']);
        $execs=$this->em->createQueryBuilder()->select('e','b')->from(CvExecution::class,'e')->leftJoin('e.code_cv_deblocage','b')->orderBy('e.numero_cv_execution','ASC')->addOrderBy('e.id','ASC')->getQuery()->getResult();
        $formules=$this->em->createQueryBuilder()->select('f','e','d','p')->from(FormuleExport::class,'f')->leftJoin('f.execution','e')->leftJoin('f.dossier','d')->leftJoin('d.produit','p')->orderBy('f.numero','ASC')->getQuery()->getResult();
        $groupes=[];$index=[];$alertes=[];$lies=[];
        foreach($debs as $b) $groupes[(string)$b->getId()]=['id'=>(string)$b->getId(),'numero'=>$b->getNumeroCv(),'volume'=>ReglesCvs::grammes($b->getPoids()??0),'executions'=>[]];
        foreach($execs as $e) {
            $id=(string)$e->getId();$bid=(string)$e->getCodeCvDeblocage()?->getId();
            if(!isset($groupes[$bid])) { $alertes[]='CV d’exécution '.$e->getNumeroCvExecution().' : déblocage manquant, exclu du rapport.';continue; }
            if($e->getPoids()===null)$alertes[]='Exécution '.$e->getNumeroCvExecution().' : volume octroyé non renseigné, traité comme zéro.';
            $groupes[$bid]['executions'][$id]=['id'=>$id,'numero'=>$e->getNumeroCvExecution(),'volume'=>ReglesCvs::grammes($e->getPoids()??0),'lignes'=>[]];
            foreach(array_unique([self::cle($id),self::cle($e->getNumeroCvExecution())]) as $k) if($k!=='') $index[$k][]=[$bid,$id];
        }
        foreach($formules as $f) {
            if($f->getDossier())$lies[(string)$f->getDossier()->getId()]=true;
            $e=$f->getExecution();$bid=(string)$e?->getCodeCvDeblocage()?->getId();$id=(string)$e?->getId();
            if(!isset($groupes[$bid]['executions'][$id]))continue;
            $g=ReglesCvs::grammes($f->getUtilise());
            $produit=$f->getDossier()?->getProduit();$fini=PoidsFeve::estFini($produit);$kgFeve=PoidsFeve::grammes($g,$produit);
            $groupes[$bid]['executions'][$id]['lignes'][]=['formule'=>$f->getNumero(),'kg'=>$g,'kgFeve'=>$kgFeve,'fini'=>$fini,'produit'=>$produit?->getLibelle() ?? '','ot'=>$f->getDossier()?->getNumeroOt()??'Non affectée','nature'=>'Formule'];
            if($g!==ReglesCvs::grammes($f->getVolume()))$alertes[]='Formule '.$f->getNumero().' : volume et consommation divergent ; consommation réelle utilisée.';
        }
        $anciens=$this->em->createQueryBuilder()->select('d','p')->from(Dossier::class,'d')->leftJoin('d.produit','p')->where('d.cv_execution IS NOT NULL')->orderBy('d.numero_ot','ASC')->getQuery()->getResult();
        foreach($anciens as $d) {
            if(isset($lies[(string)$d->getId()]))continue;
            $k=self::cle($d->getCvExecution());if($k==='')continue;
            $candidats=$index[$k]??[];
            if(count($candidats)!==1) { $alertes[]='OT '.$d->getNumeroOt().' : référence CV ancienne inconnue ou ambiguë, exclue ; rattachement à corriger.';continue; }
            [$bid,$id]=$candidats[0];
            $g=ReglesCvs::grammes($d->getTonnage()??0);
            $produit=$d->getProduit();$fini=PoidsFeve::estFini($produit);$kgFeve=PoidsFeve::grammes($g,$produit);
            $groupes[$bid]['executions'][$id]['lignes'][]=['formule'=>'OT historique sans formule','kg'=>$g,'kgFeve'=>$kgFeve,'fini'=>$fini,'produit'=>$produit?->getLibelle() ?? '','ot'=>$d->getNumeroOt(),'nature'=>'Historique'];
        }
        $options=array_map(static fn($g)=>['id'=>$g['id'],'numero'=>$g['numero']],array_values($groupes));
        if($filtre!==''&&!isset($groupes[$filtre]))throw new \InvalidArgumentException('CV de déblocage inconnu.');
        if($filtre!=='')$groupes=[$filtre=>$groupes[$filtre]];
        $groupes=self::calculer(array_values($groupes));
        foreach($groupes as $g) {
            if($g['restant']<0)$alertes[]='CV '.$g['numero'].' : solde d’apurement négatif.';
            foreach($g['executions'] as $e)if($e['restant']<0)$alertes[]='Exécution '.$e['numero'].' : solde négatif.';
        }
        return ['groupes'=>$groupes,'options'=>$options,'filtre'=>$filtre,'alertes'=>array_values(array_unique($alertes)),'note'=>self::NOTE,'editeLe'=>new \DateTimeImmutable()];
    }
    /** Clé de rapprochement : insensible à la casse et aux espaces (comme les requêtes de ReglesCvs). */
    private static function cle(mixed $valeur): string
    {
        return mb_strtolower(trim((string) ($valeur ?? '')));
    }
    public static function calculer(array $groupes): array
    {
        foreach($groupes as &$g) {
            $resteDeb=$g['volume'];$g['consomme']=0;$g['octroye']=0;$g['consommeFormule']=0;$g['consommeFeve']=0;
            foreach($g['executions'] as &$e) {
                $resteExe=$e['volume'];$e['consomme']=0;$e['consommeFormule']=0;$g['octroye']+=$e['volume'];
                if(!$e['lignes'])$e['lignes'][]=['formule'=>'Aucune formule','kg'=>0,'kgFeve'=>0,'fini'=>false,'produit'=>'','ot'=>'—','nature'=>'Sans mouvement'];
                foreach($e['lignes'] as &$l) {
                    $poids=$l['kgFeve']??$l['kg'];
                    $resteExe-=$poids;$resteDeb-=$poids;
                    $e['consomme']+=$poids;$e['consommeFormule']+=$l['kg'];
                    $g['consomme']+=$poids;$g['consommeFormule']+=$l['kg'];
                    if(!empty($l['fini']))$g['consommeFeve']+=$poids;
                    $l['resteExe']=$resteExe;$l['resteDeb']=$resteDeb;
                }unset($l);
                $e['restant']=$resteExe;
            }unset($e);
            $g['restant']=$resteDeb;$g['aOctroyer']=$g['volume']-$g['octroye'];
        }unset($g);
        return $groupes;
    }
}
