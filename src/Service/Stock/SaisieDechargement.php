<?php
namespace App\Service\Stock;
use App\Entity\Stock\DechargementCacao;
use App\Repository\Stock\DechargementCacaoRepository;
use App\Repository\Stock\LotDechargementRepository;
use App\Repository\Stock\OrdreUsinageRepository;
/** Validation commune de la création et de la correction manuelles. Aucune écriture implicite. */
final class SaisieDechargement
{
    public const SITES = ['IPSC','CITRAC','UPACI'];
    public function __construct(private DechargementCacaoRepository $repo, private LotDechargementRepository $liens, private OrdreUsinageRepository $ordres, private \Doctrine\ORM\EntityManagerInterface $em) {}
    public function valider(array $s, DechargementCacao $d): array
    {
        $erreurs=[]; $valeurs=[];
        $longueurs=['code'=>60,'site'=>50,'site_dechargement'=>50,'produit'=>100,'cooperative'=>180,'immatriculation'=>40,'transporteur'=>180,'statut'=>120,'observation'=>255,'traitant'=>180,'categorie'=>120,'ticket_pesee'=>100];
        foreach ($longueurs as $f=>$max) {
            $brut=$s[$f]??''; if (!is_scalar($brut)) { $erreurs[]=$f.' : valeur invalide.'; $brut=''; }
            $v=trim((string)$brut);
            if ($f==='site_dechargement') {
                if ($v==='__autre__') $v=is_scalar($s['site_autre']??'') ? trim((string)$s['site_autre']) : '';
                $v=mb_strtoupper($v);
            }
            if (str_contains($v, chr(0))) $erreurs[]=$f.' : caractère invalide.';
            if (mb_strlen($v)>$max) $erreurs[]=$f.' : '.$max.' caractères maximum.';
            $valeurs[$f]=$v===''?null:$v;
        }
        $brutUe = $s['conformite_ue'] ?? $d->getConformiteUe();
        $ue = is_string($brutUe) ? mb_strtoupper(trim($brutUe)) : null;
        if ($brutUe !== null && !is_string($brutUe)) $erreurs[]='Conformité UE : valeur invalide.';
        if ($ue !== null && $ue !== '' && !isset(DechargementCacao::CONFORMITES_UE[$ue])) $erreurs[]='Conformité UE attendue : EURD ou NON EURD.';
        $valeurs['conformite_ue']=$ue ?: null;
        $code=$valeurs['code'];
        if (!$code) $erreurs[]='Le code du connaissement est obligatoire.';
        elseif (mb_strlen($code)<=60) {
            $autre=$this->repo->findOneByCode($code);
            if ($autre && (string)$autre->getId()!==(string)$d->getId()) $erreurs[]='Ce code de connaissement est déjà enregistré.';
        }
        if (!$valeurs['site_dechargement']) $erreurs[]='Le site de déchargement est obligatoire.';
        foreach (['date_bon','date_dechargement'] as $f) {
            $brut=$s[$f]??'';$v=is_scalar($brut)?trim((string)$brut):'';
            if (!is_scalar($brut)) $erreurs[]=$f.' : valeur invalide.';
            $date=$v!=='' && !str_contains($v,chr(0)) ? \DateTime::createFromFormat('!Y-m-d',$v) : null;
            if ($v!=='' && (!$date || $date->format('Y-m-d')!==$v)) { $erreurs[]=$f.' : date invalide.'; $date=null; }
            $valeurs[$f]=$date?:null;
        }
        if (!$valeurs['date_dechargement']) $erreurs[]='La date de déchargement est obligatoire.';
        if ($valeurs['date_bon'] && $valeurs['date_dechargement'] && $valeurs['date_dechargement']<$valeurs['date_bon']) $erreurs[]='La date de déchargement précède la date du connaissement.';
        foreach (['nbre_sacs','nb_sacs_acceptes','poids_net','pnp'] as $f) {
            $brut=$s[$f]??''; $v=is_scalar($brut)?str_replace([' ',"\u{00A0}",','],['','','.'],trim((string)$brut)):'';
            $nombre=null;
            if (!is_scalar($brut)) $erreurs[]=$f.' : valeur invalide.';
            if ($v!=='' && (!is_numeric($v) || !is_finite((float)$v) || (float)$v<0)) $erreurs[]=$f.' : nombre positif ou nul attendu.';
            elseif ($v!=='') $nombre=(float)$v;
            if (in_array($f,['nbre_sacs','nb_sacs_acceptes'],true) && $nombre!==null && (floor($nombre)!==$nombre || $nombre>2147483647)) $erreurs[]='Le nombre de sacs doit être un entier positif ou nul.';
            $valeurs[$f]=$nombre;
        }
        if ($valeurs['poids_net']===null || $valeurs['poids_net']<=0) $erreurs[]='Le poids net doit être supérieur à zéro.';
        $statut=DechargementCacao::normaliserStatut($valeurs['statut']);
        if (!$statut) $erreurs[]='Statut attendu : ACCEPTE, ANNULE ou REFOULE.';
        $valeurs['statut']=$statut; $valeurs['refoule']=$statut==='REFOULE';
        $codeNature=mb_strtoupper($valeurs['produit']??'');
        $nature=$this->em->getRepository(\App\Entity\Stock\NatureCacao::class)->findOneBy(['code'=>$codeNature,'actif'=>true]);
        if (!$nature) $erreurs[]='Nature produit inconnue ou inactive : '.$codeNature;
        $valeurs['nature']=$nature;$valeurs['produit']=$codeNature;
        if ($valeurs['nb_sacs_acceptes']!==null && $valeurs['nbre_sacs']!==null && $valeurs['nb_sacs_acceptes']>$valeurs['nbre_sacs']) $erreurs[]='Les sacs acceptés dépassent les sacs déclarés.';
        if ($statut!=='ACCEPTE' && $d->getId()!==null && ($this->liens->compterPourDechargement($d)>0 || $this->ordres->parDechargement($d)!==[])) $erreurs[]='Camion déjà lié à des lots/ordres : retirer les associations avant annulation/refoulement.';
        return ['erreurs'=>array_values(array_unique($erreurs)),'valeurs'=>$valeurs];
    }
    public function appliquer(DechargementCacao $d, array $v): void
    {
        $d->setConformiteUe($v['conformite_ue']);
        $d->setNature($v['nature'])->setNbSacsAcceptes($v['nb_sacs_acceptes']!==null?(int)$v['nb_sacs_acceptes']:null)->setTicketPesee($v['ticket_pesee']);
        $d->setCode($v['code'])->setDateBon($v['date_bon'])->setDateDechargement($v['date_dechargement'])
          ->setSiteDechargement($v['site_dechargement'])->setRefoule($v['refoule'])
          ->setProduit($v['produit'])->setCooperative($v['cooperative'])->setImmatriculation($v['immatriculation'])
          ->setTransporteur($v['transporteur'])->setStatut($v['statut'])
          ->setTraitant($v['traitant'])
          ->setNbreSacs($v['nbre_sacs']!==null ? (int)$v['nbre_sacs'] : null)->setPoidsNet($v['poids_net'])->setPnp($v['pnp']);
    }
}
