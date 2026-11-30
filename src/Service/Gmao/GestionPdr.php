<?php
namespace App\Service\Gmao;
use App\Entity\Gmao\{Dossier,Reservation};
use App\Entity\{Equipement,MouvementEquipement};
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;
final class GestionPdr
{
    public function __construct(private EntityManagerInterface $em, private GestionDossiers $gestion) {}
    public function disponible(Equipement $a): int
    {
        $reserve=(int)$this->em->getConnection()->fetchOne('SELECT COALESCE(SUM(quantite-consommee-liberee),0) FROM maintenance.gmao_reservation WHERE article_id = :id',['id'=>(string)$a->getId()]);
        return max(0,(int)$a->getQte()-$reserve);
    }
    public function reserver(Dossier $d, Equipement $a, int $q, int $prix, string $auteur): void
    {
        $this->verifier($d); $this->em->refresh($a,LockMode::PESSIMISTIC_WRITE);
        if ($q>$this->disponible($a)) throw new \DomainException('Stock disponible après réservations : '.$this->disponible($a).'.');
        $r=(new Reservation())->setDossier($d)->setArticle($a)->setQuantite($q)->setPrixUnitaire($prix)->setAuteur($auteur);
        $this->em->persist($r); $this->gestion->trace($d,'Réservation PDR',$auteur,['article'=>$a->getCode(),'quantite'=>$q,'prix_fcfa'=>$prix]);
    }
    private function verifier(Dossier $d): void
    { if (!$d->getEditable() || $d->getStatut()==='DEMANDE') throw new \DomainException('Le dossier doit être accepté et non clôturé.'); }
    public function mouvement(Reservation $r, string $action, int $q, string $auteur): void
    {
        $this->verifier($r->getDossier()); $this->em->refresh($r,LockMode::PESSIMISTIC_WRITE);
        $a=$r->getArticle(); $this->em->refresh($a,LockMode::PESSIMISTIC_WRITE);
        if ($action==='liberer') {
            if ($q>$r->getRestante()) throw new \DomainException('Quantité supérieure à la réservation restante.');
            $r->setLiberee($r->getLiberee()+$q);
        } elseif (in_array($action,['consommer','retourner'],true)) {
            $avant=(int)$a->getQte();
            if ($action==='consommer' && ($q>$r->getRestante() || $q>$avant)) throw new \DomainException('Quantité non réservée ou stock physique insuffisant.');
            if ($action==='retourner' && $q>$r->getConsommee()-$r->getRetournee()) throw new \DomainException('Retour supérieur à la consommation nette.');
            $delta=$action==='consommer' ? -$q : $q;
            if ($action==='consommer') $r->setConsommee($r->getConsommee()+$q); else $r->setRetournee($r->getRetournee()+$q);
            $this->em->flush(); // reservation update before physical stock update, still atomic
            $a->setQte($avant+$delta);
            $type=$a->getCodeEquipementType();
            if ($type) { $this->em->refresh($type,LockMode::PESSIMISTIC_WRITE); $type->setQte((float)$type->getQte()+$delta); }
            $m=(new MouvementEquipement())->setCodeEquipement($a)->setCodeEquipementType($type)->setTypeMvt($action==='consommer'?'2':'1')->setQte($q)->setValue($q)->setStockAvant($avant)->setStockApres($avant+$delta)->setDateOperation(new \DateTime())->setCreatedAt(new \DateTimeImmutable())->setCreatedBy($auteur)->setDemandeur($auteur)->setObservation('GMAO '.$r->getDossier()->getReference().' / '.$action);
            $this->em->persist($m);
        } else throw new \DomainException('Opération PDR inconnue.');
        $this->gestion->trace($r->getDossier(),'PDR : '.$action,$auteur,['article'=>$a->getCode(),'quantite'=>$q,'reservation'=>(string)$r->getId()]);
    }
}
