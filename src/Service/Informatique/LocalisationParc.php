<?php
namespace App\Service\Informatique;
use App\Entity\Informatique\{Materiel,ZonePlan,Journal};
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;
use Symfony\Component\Uid\Uuid;
final class LocalisationParc {
    public function __construct(private EntityManagerInterface $em,private AccesParc $acces) {}
    public function zones(): array { return $this->em->getRepository(ZonePlan::class)->createQueryBuilder('z')->join('z.plan','p')->addSelect('p')->where('p.archive=false')->orderBy('p.titre','ASC')->addOrderBy('z.libelle','ASC')->getQuery()->getResult(); }
    public function resoudre(array $v,bool $requis=false,?ZonePlan $existante=null): array {
        $id=GestionParc::texte($v,'zone_plan',36);$zone=null;
        if($id!==''){
            if(!Uuid::isValid($id))throw new \DomainException('Zone du plan invalide.');
            $zone=$this->em->find(ZonePlan::class,Uuid::fromString($id));if(!$zone)throw new \DomainException('Zone du plan inexistante.');
            if($this->em->getConnection()->isTransactionActive()){$this->em->refresh($zone->getPlan(),LockMode::PESSIMISTIC_READ);$this->em->refresh($zone,LockMode::PESSIMISTIC_READ);}
            if($zone->getPlan()->isArchive() && (!$existante||(string)$existante->getId()!==(string)$zone->getId()))throw new \DomainException('Plan archivé : choisissez un local d’un plan actif.');
            $local=$zone->getLocalisationComplete();if(mb_strlen($local)>255)throw new \DomainException('Libellé de localisation trop long.');
        }else $local=GestionParc::texte($v,'localisation',255,$requis);
        return [$zone,$local];
    }
    public function deplacer(Materiel $m,array $v): void {
        $this->acces->exiger($this->acces->gestion());$motif=GestionParc::texte($v,'motif',2000,true);
        $db=$this->em->getConnection();$db->beginTransaction();
        try {
            $this->em->refresh($m,LockMode::PESSIMISTIC_WRITE);
            if($m->getEtat()==='REFORME')throw new \DomainException('Matériel réformé : localisation verrouillée.');
            [$zone,$local]=$this->resoudre($v,true);
            $avant=['zone_id'=>(string)$m->getZonePlan()?->getId(),'localisation'=>$m->getLocalisation()];
            if($avant['zone_id']===(string)$zone?->getId() && $avant['localisation']===$local)throw new \DomainException('Ce matériel est déjà localisé à cet emplacement.');
            $m->setZonePlan($zone)->setLocalisation($local)->setUpdatedAt(new \DateTimeImmutable());
            $this->em->persist((new Journal())->setMateriel($m)->setAction('LOCALISATION')->setAuteur($this->acces->auteur())->setDonnees(['avant'=>$avant['localisation'],'avant_zone'=>$avant['zone_id'],'apres'=>$local,'apres_zone'=>(string)$zone?->getId(),'motif'=>$motif]));
            // La localisation physique n'est pas une nouvelle affectation : son bénéficiaire reste inchangé.
            $this->em->flush();$db->commit();
        }catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();if($this->em->isOpen())$this->em->clear();throw $e;}
    }
}
