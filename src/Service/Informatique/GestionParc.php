<?php
namespace App\Service\Informatique;
use App\Entity\Informatique\{Materiel,Affectation,Licence,Installation,Journal};
use App\Entity\{Equipement,Services};
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;
use Symfony\Component\Uid\Uuid;

final class GestionParc
{
    public function __construct(private EntityManagerInterface $em, private AccesParc $acces,private LocalisationParc $localisations,private PhotosMateriel $photos,private NumerotationInventaireV99 $numerotation,private EtatsParcV113 $etatsParc) {}
    public static function texte(array $v,string $f,int $max,bool $requis=false): string {
        if(isset($v[$f])&&!is_scalar($v[$f]))throw new \DomainException('Champ invalide : '.$f.'.');
        $s=trim((string)($v[$f]??''));if(mb_strlen($s)>$max||($requis&&$s===''))throw new \DomainException($f.' : obligatoire ou trop long ('.$max.' caractères maximum).');return $s;
    }
    public static function date(string $v): ?\DateTimeImmutable {
        if($v==='')return null;$d=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$d||$d->format('Y-m-d')!==$v)throw new \DomainException('Date invalide : format AAAA-MM-JJ attendu.');return $d;
    }
    public static function entier(string $v,int $min,int $max): int { if(!preg_match('/^\d{1,10}$/D',$v)||(int)$v<$min||(int)$v>$max)throw new \DomainException('Nombre entier attendu entre '.$min.' et '.$max.'.');return (int)$v; }
    private function reference(string $classe,string $id,bool $nullable=false): mixed {
        if($nullable&&$id==='')return null;if(!Uuid::isValid($id))throw new \DomainException('Identifiant de référence invalide.');$o=$this->em->find($classe,Uuid::fromString($id));if(!$o)throw new \DomainException('Référence inexistante.');return $o;
    }
    private function transaction(callable $operation): mixed {
        $db=$this->em->getConnection();$db->beginTransaction();try{$v=$operation();$this->em->flush();$db->commit();return $v;}catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();if($this->em->isOpen())$this->em->clear();throw $e;}
    }
    private function trace(Materiel $m,string $action,array $donnees=[]): void {
        $m->setUpdatedAt(new \DateTimeImmutable());$this->em->persist((new Journal())->setMateriel($m)->setAction($action)->setDonnees($donnees)->setAuteur($this->acces->auteur()));
    }
    public function sauvegarder(?Materiel $m,array $v,mixed $photo=null): Materiel {
        $this->acces->exiger($this->acces->gestion());
        if($photo!==null && self::texte($v,'retirer_photo',1)==='1')throw new \DomainException('Choisissez entre remplacer et retirer la photo.');
        $nouvelle=$this->photos->enregistrer($photo);$ancienne=null;
        try{$result=$this->transaction(function()use($m,$v,$nouvelle,&$ancienne){
            $nouveau=$m===null;
            if($m)$this->em->refresh($m,LockMode::PESSIMISTIC_WRITE);
            $categorie=self::texte($v,'categorie',30,true);
            $auto=$nouveau && (($v['inventaire_auto']??'')==='1' || trim((string)($v['numero_inventaire']??''))==='');
            $numero=$auto?$this->numerotation->proposer(NumerotationInventaireV99::prefixe($categorie),true):mb_strtoupper(self::texte($v,'numero_inventaire',20,true));
            $nom=self::texte($v,'nom',255,true);$categorie=self::texte($v,'categorie',30,true);
            if(!isset(Materiel::CATEGORIES[$categorie]))throw new \DomainException('Catégorie inconnue.');
            $serie=self::texte($v,'numero_serie',100);$serie=$serie!==''?mb_strtoupper($serie):null;
            if($serie!==null){$autreSerie=$this->em->getRepository(Materiel::class)->createQueryBuilder('m')->where('UPPER(TRIM(m.numeroSerie))=:serie')->setParameter('serie',$serie)->getQuery()->getResult();foreach($autreSerie as $autre)if(!$m||(string)$autre->getId()!==(string)$m->getId())throw new \DomainException('Doublon : le numéro de série '.$serie.' est déjà utilisé par le matériel '.$autre->getNumeroInventaire().'.');}
            $achat=self::date(self::texte($v,'date_achat',10));$garantie=self::date(self::texte($v,'fin_garantie',10));
            if($achat&&$garantie&&$garantie<$achat)throw new \DomainException('La garantie ne peut pas finir avant l’achat.');
            $service=$this->reference(Services::class,self::texte($v,'service',36),true);
            if($m&&$m->getEtat()==='REFORME')throw new \DomainException('Matériel réformé : fiche verrouillée, historique conservé.');
            if($m&&$this->active($m))throw new \DomainException('Restituez le matériel avant de modifier son identité ou son emplacement.');
            $autre=$this->em->getRepository(Materiel::class)->findOneBy(['numeroInventaire'=>$numero]);if($autre&&(!$m||(string)$autre->getId()!==(string)$m->getId()))throw new \DomainException('Numéro d’inventaire déjà utilisé.');
            if($nouveau){
                $eid=self::texte($v,'equipement_existant',36);
                if($eid!==''){
                    $eq=$this->reference(Equipement::class,$eid);$this->em->refresh($eq,LockMode::PESSIMISTIC_WRITE);
                    if($this->em->getRepository(Materiel::class)->findOneBy(['equipement'=>$eq]))throw new \DomainException('Cet équipement possède déjà une fiche informatique.');
                }else{
                    if($this->em->getRepository(Equipement::class)->findOneBy(['code'=>$numero]))throw new \DomainException('Ce code existe dans le GMAO : sélectionnez l’équipement existant.');
                    $eq=(new Equipement())->setCode($numero)->setNom($nom);$this->em->persist($eq);
                }
                $m=(new Materiel())->setEquipement($eq);$this->em->persist($m);
            }
            $ancienne=$m->getPhotoFichier();if($nouvelle)$m->setPhotoFichier($nouvelle);elseif(self::texte($v,'retirer_photo',1)==='1')$m->setPhotoFichier(null);
            // Pas de modification des stocks industriels ni des attributs d’un équipement lié préexistant.
            [$zone,$local]=$this->localisations->resoudre($v,false,$m->getZonePlan());
            $m->setZonePlan($zone);
            $m->setDesignation($nom)->setModele(self::texte($v,'modele',100))->setNumeroInventaire($numero)->setCategorie($categorie)->setNumeroSerie($serie)->setLocalisation($local)->setSpecifications(self::texte($v,'specifications',10000))->setService($service)->setDateAchat($achat)->setFinGarantie($garantie)->setCoutAchat(self::entier(self::texte($v,'cout_achat',10,true),0,1000000000));
            foreach(['cpu'=>'setCpu','ram'=>'setRam','os'=>'setOs','domaine'=>'setDomaine','disque_dur'=>'setDisqueDur'] as $champ=>$setter){ if(array_key_exists($champ,$v))$m->$setter(self::texte($v,$champ,255)); }
            if($nouveau&&self::texte($v,'equipement_existant',36)==='')$m->getEquipement()->setModele(self::texte($v,'modele',100))->setNumeroSerie($serie);
            $this->trace($m,$nouveau?'CREATION':'MODIFICATION',['photo_avant'=>$ancienne??'','photo_apres'=>$m->getPhotoFichier()??'','numero'=>$numero,'designation'=>$m->getDesignation(),'modele'=>$m->getModele(),'cout_achat_fcfa'=>$m->getCoutAchat(),'date_achat'=>$achat?->format('Y-m-d'),'cpu'=>$m->getCpu(),'ram'=>$m->getRam(),'os'=>$m->getOs(),'domaine'=>$m->getDomaine(),'disque_dur'=>$m->getDisqueDur(),'specifications'=>$m->getSpecifications(),'categorie'=>$categorie,'localisation'=>$m->getLocalisation(),'zone_plan'=>(string)$m->getZonePlan()?->getId(),'service'=>$service?->getLibelle(),'serie'=>$serie,'fin_garantie'=>$garantie?->format('Y-m-d')]);return $m;
        });}catch(\Throwable $e){if($nouvelle)$this->photos->supprimer($nouvelle);throw $e;}
        if($ancienne && $ancienne!==$result->getPhotoFichier())$this->photos->supprimer($ancienne);return $result;
    }
    public function mettreAJourPhoto(Materiel $m,array $v,mixed $photo=null): void {
        $this->acces->exiger($this->acces->gestion());$retirer=self::texte($v,'retirer_photo',1)==='1';
        if($photo===null && !$retirer)throw new \DomainException('Sélectionnez une photo ou demandez son retrait.');
        if($photo!==null && $retirer)throw new \DomainException('Choisissez entre remplacer et retirer la photo.');
        $nouvelle=$this->photos->enregistrer($photo);$ancienne=null;
        try{$this->transaction(function()use($m,$nouvelle,$retirer,&$ancienne){
            $this->em->refresh($m,LockMode::PESSIMISTIC_WRITE);if($m->getEtat()==='REFORME')throw new \DomainException('Matériel réformé : photo et fiche verrouillées.');
            $ancienne=$m->getPhotoFichier();if($retirer && !$ancienne)throw new \DomainException('Ce matériel ne possède pas de photo à retirer.');
            $m->setPhotoFichier($retirer?null:$nouvelle);$this->trace($m,'PHOTO',['avant'=>$ancienne??'','apres'=>$m->getPhotoFichier()??'','operation'=>$retirer?'retrait':'ajout ou remplacement']);
        });}catch(\Throwable $e){if($nouvelle)$this->photos->supprimer($nouvelle);throw $e;}
        if($ancienne && $ancienne!==$m->getPhotoFichier())$this->photos->supprimer($ancienne);
    }
    public function active(Materiel $m): ?Affectation { return $this->em->getRepository(Affectation::class)->findOneBy(['materiel'=>$m,'fin'=>null]); }
    public function action(Materiel $m,string $action,array $v): void {
        $this->acces->exiger($this->acces->gestion());$this->transaction(function()use($m,$action,$v){
            $this->em->refresh($m,LockMode::PESSIMISTIC_WRITE);if($m->getEtat()==='REFORME')throw new \DomainException('Matériel réformé : aucune nouvelle opération autorisée.');
            $active=$this->active($m);
            if($action==='affecter'){
                if($active||!in_array($m->getEtat(),['DISPONIBLE','FONCTIONNEL'],true))throw new \DomainException('Affectation impossible : matériel indisponible ou déjà affecté.');
                 $u=$this->reference(\App\Entity\Rh\Employe::class,self::texte($v,'employe',36,true));$this->em->refresh($u,LockMode::PESSIMISTIC_READ);
                if($u->getStatut()!==\App\Entity\Rh\Employe::STATUT_ACTIF || ($u->getDateSortie() && $u->getDateSortie()<=new \DateTimeImmutable('today')))throw new \DomainException('Choisir un employé RH actif, non sorti.');$service=$this->reference(Services::class,self::texte($v,'service',36),true);
                [$zone,$local]=$this->localisations->resoudre($v,true);$motif=self::texte($v,'motif',2000,true);
                $a=(new Affectation())->setMateriel($m)->setEmploye($u)->setBeneficiaire(mb_substr($u->getNomComplet().($u->getMatricule()?' — '.$u->getMatricule():''),0,255))->setService($service)->setServiceLibelle($service?->getLibelle()??'')->setLocalisation($local)->setMotif($motif)->setAuteur($this->acces->auteur());
                $this->em->persist($a);$m->setEtat('AFFECTE')->setService($service)->setZonePlan($zone)->setLocalisation($local);$this->trace($m,'AFFECTATION',['beneficiaire'=>$a->getBeneficiaire(),'employe_id'=>(string)$u->getId(),'motif'=>$motif,'localisation'=>$local,'zone_plan'=>(string)$zone?->getId(),'service'=>$a->getServiceLibelle()]);return;
            }
            if($action==='restituer'){
                if(!$active)throw new \DomainException('Aucune affectation active à restituer.');
                [$zone,$local]=$this->localisations->resoudre($v,true);$motif=self::texte($v,'motif',2000,true);$active->setFin(new \DateTimeImmutable())->setRetour($motif);$m->setEtat('DISPONIBLE')->setZonePlan($zone)->setLocalisation($local);$this->trace($m,'RESTITUTION',['beneficiaire'=>$active->getBeneficiaire(),'motif'=>$motif,'localisation'=>$m->getLocalisation(),'zone_plan'=>(string)$zone?->getId()]);return;
            }
            if($action==='etat'){
                $etat=self::texte($v,'etat',20,true);if($etat==='AFFECTE'||!array_key_exists($etat,$this->etatsParc->liste()))throw new \DomainException('État invalide.');
                if($active)throw new \DomainException('Restituez d’abord le matériel affecté.');
                if($etat===$m->getEtat())throw new \DomainException('Le matériel est déjà dans cet état.');
                if($etat==='REFORME'){
                    if(($v['confirmer']??'')!=='oui')throw new \DomainException('Confirmez la réforme définitive.');
                    if($this->em->getRepository(Installation::class)->count(['materiel'=>$m,'active'=>true]))throw new \DomainException('Retirez les installations de licences avant la réforme.');
                    $ouverts=$this->em->getRepository(\App\Entity\Gmao\Dossier::class)->createQueryBuilder('d')->select('COUNT(d.id)')->where('d.equipement=:eq')->andWhere("d.statut NOT IN ('CLOTUREE','REJETEE')")->setParameter('eq',$m->getEquipement())->getQuery()->getSingleScalarResult();if($ouverts)throw new \DomainException('Clôturez les interventions ouvertes avant la réforme.');
                }
                $avant=$m->getEtat();$m->setEtat($etat);$this->trace($m,'ETAT',['avant'=>$avant,'apres'=>$etat,'motif'=>self::texte($v,'motif',2000,true)]);return;
            }
            if($action==='installer'){
                $l=$this->reference(Licence::class,self::texte($v,'licence',36,true));$this->em->refresh($l,LockMode::PESSIMISTIC_WRITE);
                if($l->getExpiration()&&$l->getExpiration()<new \DateTimeImmutable('today'))throw new \DomainException('Licence expirée.');
                if($this->em->getRepository(Installation::class)->findOneBy(['materiel'=>$m,'licence'=>$l,'active'=>true]))throw new \DomainException('Licence déjà installée.');
                if($this->em->getRepository(Installation::class)->count(['licence'=>$l,'active'=>true])>=$l->getPlaces())throw new \DomainException('Aucune place disponible pour cette licence.');
                $this->em->persist((new Installation())->setMateriel($m)->setLicence($l)->setAuteur($this->acces->auteur()));$this->trace($m,'INSTALLATION',['licence'=>$l->getReference(),'logiciel'=>$l->getLogiciel()]);return;
            }
            if($action==='desinstaller'){
                $i=$this->reference(Installation::class,self::texte($v,'installation',36,true));if((string)$i->getMateriel()->getId()!==(string)$m->getId()||!$i->getActive())throw new \DomainException('Installation étrangère ou déjà retirée.');
                $i->setActive(false)->setRemovedAt(new \DateTimeImmutable());$this->trace($m,'DESINSTALLATION',['licence'=>$i->getLicence()->getReference()]);return;
            }
            throw new \DomainException('Action inconnue.');
        });
    }
    public function licence(?Licence $l,array $v): Licence {
        $this->acces->exiger($this->acces->gestion());return $this->transaction(function()use($l,$v){
            $nouveau=$l===null;if($l)$this->em->refresh($l,LockMode::PESSIMISTIC_WRITE);else{$l=new Licence();$this->em->persist($l);}
            $places=self::entier(self::texte($v,'places',10,true),1,1000000);if(!$nouveau&&$places<$this->em->getRepository(Installation::class)->count(['licence'=>$l,'active'=>true]))throw new \DomainException('Le nombre de places est inférieur aux installations actives.');
            $l->setReference(self::texte($v,'reference',100,true))->setLogiciel(self::texte($v,'logiciel',150,true))->setEditeur(self::texte($v,'editeur',150))->setPlaces($places)->setExpiration(self::date(self::texte($v,'expiration',10)))->setNotes(self::texte($v,'notes',5000));return $l;
        });
    }
}
