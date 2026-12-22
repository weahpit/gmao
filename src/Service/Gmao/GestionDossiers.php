<?php
namespace App\Service\Gmao;
use App\Entity\Gmao\{Dossier,Ligne,Reservation};
use App\Entity\Maintenance\{FicheIntervention,PlanMaintenanceOccurrence,StatutIntervention};
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;
final class GestionDossiers
{
    public function __construct(private EntityManagerInterface $em) {}
    public function transaction(Dossier $d, callable $operation): mixed
    {
        $conn=$this->em->getConnection(); $conn->beginTransaction();
        $conn->executeStatement("SELECT set_config('citrac.gmao_interne','1',true)");
        try { $this->em->refresh($d,LockMode::PESSIMISTIC_WRITE); $v=$operation(); $this->em->flush(); $conn->commit(); return $v; }
        catch (\Throwable $e) { if ($conn->isTransactionActive()) $conn->rollBack(); $this->em->clear(); throw $e; }
    }
    public function trace(Dossier $d, string $action, string $auteur, array $donnees=[]): Ligne
    {
        $l=(new Ligne())->setDossier($d)->setType('HISTORIQUE')->setLibelle($action)->setAuteur($auteur)->setDonnees($donnees);
        $this->em->persist($l); return $l;
    }
    public function assurerFiche(Dossier $d): void
    {
        if ($d->getFiche()) return;
        $f=(new FicheIntervention())->setReference($d->getReference())->setSujet($d->getSujet())->setDescription($d->getDescription())->setDemandeur($d->getDemandeur())->setEquipement($d->getEquipement())->setMachine($d->getMachine())->setOrgane($d->getOrgane())->setCreatedAt(new \DateTimeImmutable())->setCreatedBy($d->getDemandeur());
        if ($d->getEquipement()) $f->setEquipementType($d->getEquipement()->getCodeEquipementType());
        $this->em->persist($f); $d->setFiche($f);
    }
    public function synchroniser(Dossier $d): void
    {
        $f=$d->getFiche(); if (!$f) return;
        $f->setSujet($d->getSujet())->setDescription($d->getDescription())->setEquipement($d->getEquipement())->setMachine($d->getMachine())->setOrgane($d->getOrgane())->setCause($d->getCause())->setDateDebutPlanifie($d->getDebutPrevu()?\DateTime::createFromImmutable($d->getDebutPrevu()):null)->setDateFinPlanifie($d->getFinPrevue()?\DateTime::createFromImmutable($d->getFinPrevue()):null)->setDateDebutReel($d->getDebutReel()?\DateTime::createFromImmutable($d->getDebutReel()):null)->setDateFinReel($d->getFinReelle()?\DateTime::createFromImmutable($d->getFinReelle()):null);
        if ($d->getEquipement()) $f->setEquipementType($d->getEquipement()->getCodeEquipementType());
        foreach ($f->getCodeTechnicien()->toArray() as $u) $f->removeCodeTechnicien($u);
        foreach ($d->getTechniciens() as $identifier) { $u=$this->em->getRepository(\App\Entity\User::class)->findOneBy(['email'=>$identifier]); if ($u) $f->addCodeTechnicien($u); }
        $labels=['ACCEPTEE'=>['ouvert','ouverte','acceptée'],'PLANIFIEE'=>['planifiée','planifie'],'EN_COURS'=>['en cours'],'SUSPENDUE'=>['suspendue'],'A_VALIDER'=>['à valider'],'CLOTUREE'=>['clôturée','cloturee','terminée']];
        foreach ($this->em->getRepository(StatutIntervention::class)->findAll() as $s) if (in_array(mb_strtolower((string)$s->getLibelle()),$labels[$d->getStatut()]??[],true)) { $f->setStatut($s); break; }
    }
    public function transition(Dossier $d, string $cible, string $auteur, string $motif): void
    {
        ReglesWorkflow::verifierTransition($d,$cible,$motif);
        if (in_array($cible,['A_VALIDER','CLOTUREE'],true)) {
            foreach ($this->em->getRepository(Ligne::class)->findBy(['dossier'=>$d,'type'=>'TACHE']) as $t) if (($t->getDonnees()['obligatoire']??true) && !($t->getDonnees()['faite']??false)) throw new \DomainException('Toutes les tâches obligatoires doivent être terminées.');
        }
        if ($cible==='CLOTUREE') foreach ($this->em->getRepository(Reservation::class)->findBy(['dossier'=>$d]) as $r) if ($r->getRestante()>0) throw new \DomainException('Libérez ou consommez les réservations restantes avant clôture.');
        $avant=$d->getStatut(); $d->setStatut($cible);
        if ($cible==='ACCEPTEE') $this->assurerFiche($d);
        if ($cible==='EN_COURS') { if (!$d->getDebutReel()) $d->setDebutReel(new \DateTimeImmutable()); $d->setFinReelle(null); }
        if ($cible==='A_VALIDER') $d->setFinReelle(new \DateTimeImmutable());
        if ($cible==='CLOTUREE') {
            $d->setValidationPar($auteur)->setValidationAt(new \DateTimeImmutable());
            foreach ($this->em->getRepository(PlanMaintenanceOccurrence::class)->findBy(['fiche'=>$d->getFiche()]) as $occ) $occ->setStatut(PlanMaintenanceOccurrence::FAIT)->setDateRealisation(new \DateTime());
        }
        $this->synchroniser($d); $this->trace($d,$avant.' → '.$cible,$auteur,['motif'=>$motif]);
    }
    public function importer(FicheIntervention $f, string $auteur): Dossier
    {
        $d=$f->getId() ? $this->em->getRepository(Dossier::class)->findOneBy(['fiche'=>$f]) : null; if ($d) return $d;
        $reference=mb_substr($f->getReference()??'',0,50)?:'OT-'.strtoupper(substr(bin2hex(random_bytes(8)),0,12));
        if ($this->em->getRepository(Dossier::class)->findOneBy(['reference'=>$reference])) $reference=mb_substr($reference,0,35).'-'.strtoupper(bin2hex(random_bytes(6)));
        $d=(new Dossier())->setFiche($f)->setReference($reference)->setSujet($f->getSujet()?:'Intervention')->setDescription($f->getDescription()??'')->setEquipement($f->getEquipement())->setMachine($f->getMachine())->setOrgane($f->getOrgane())->setDemandeur($f->getDemandeur()?:$auteur)->setStatut('ACCEPTEE');
        if ($f->getDateDebutPlanifie()) $d->setDebutPrevu(\DateTimeImmutable::createFromMutable($f->getDateDebutPlanifie()));
        if ($f->getDateFinPlanifie()) $d->setFinPrevue(\DateTimeImmutable::createFromMutable($f->getDateFinPlanifie()));
        if ($f->getDateDebutReel()) $d->setDebutReel(\DateTimeImmutable::createFromMutable($f->getDateDebutReel()));
        if ($f->getDateFinReel()) $d->setFinReelle(\DateTimeImmutable::createFromMutable($f->getDateFinReel()));
        $tech=[]; foreach ($f->getCodeTechnicien() as $u) $tech[]=$u->getUserIdentifier(); $d->setTechniciens($tech)->setCause($f->getCause()??'');
        if ($f->getServiceDemandeur()) $d->setService($f->getServiceDemandeur()->getLibelle());
        // Import volontairement non clôturant : validation et compte rendu V6 requis.
        $this->em->persist($d); $this->trace($d,'Fiche existante rattachée (original conservé)',$auteur,['reference_originale'=>$f->getReference()]); return $d;
    }
}
