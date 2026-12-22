<?php
namespace App\Controller\Maintenance;

use App\Entity\Gmao\{Dossier,Ligne,Reservation,ProfilEquipement,AchatLie,PlanEquipement};
use App\Entity\{Equipement,User,DemandeAchat,AlerteAnomalie};
use App\Entity\Maintenance\{FicheIntervention,Organe,PlanMaintenance,PlanMaintenanceOccurrence};
use App\Service\Gmao\{AccesGmao,GestionDossiers,GestionPdr,NotificationsDemandesMaintenance,ReglesWorkflow};
use App\Services\PlanMaintenanceScheduler;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response,BinaryFileResponse,ResponseHeaderBag};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;
use Psr\Log\LoggerInterface;

#[Route('/maintenance', name: 'gmao_')]
final class GmaoController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private AccesGmao $acces, private GestionDossiers $gestion, private GestionPdr $pdr, private NotificationsDemandesMaintenance $notifications, private LoggerInterface $logger, #[Autowire('%kernel.project_dir%')] private string $projectDir, private \Symfony\Component\HttpFoundation\RequestStack $requests) {}
    private function login(): void {
        // Une session remember-me suffit pour consulter ; toute écriture exige une reconnexion complète.
        $request=$this->requests->getCurrentRequest();
        $this->denyAccessUnlessGranted($request && $request->isMethodSafe() ? 'IS_AUTHENTICATED_REMEMBERED' : 'IS_AUTHENTICATED_FULLY');
    }
    private function csrf(Request $r, string $id): void { if (!$this->isCsrfTokenValid($id,(string)$r->request->get('_token'))) throw $this->createAccessDeniedException('Session expirée ou formulaire invalide. Rechargez la page.'); }
    private function dossier(string $id): Dossier { if (!Uuid::isValid($id)) throw $this->createNotFoundException(); $d=$this->em->find(Dossier::class,Uuid::fromString($id)); if (!$d) throw $this->createNotFoundException(); $this->acces->lire($d); return $d; }
    private function texte(Request $r, string $champ, int $max=255, bool $requis=false): string { $s=trim((string)$r->request->get($champ,'')); if (mb_strlen($s)>$max || ($requis && $s==='')) throw new \DomainException('Champ « '.$champ.' » obligatoire ou trop long (maximum '.$max.').'); return $s; }
    private function erreur(\Throwable $e): void { if ($e instanceof \DomainException) $this->addFlash('danger',$e->getMessage()); else { $code=bin2hex(random_bytes(4)); $this->logger->error('GMAO '.$code.': '.$e->getMessage(),['exception'=>$e]); $this->addFlash('danger','Enregistrement impossible. Aucune opération partielle conservée. Référence technique : '.$code.' ; consultez les journaux du serveur.'); } }
    private function selection(string $class, string $id): mixed { if (!Uuid::isValid($id)) throw new \DomainException('Identifiant invalide.'); $e=$this->em->find($class,Uuid::fromString($id)); if (!$e) throw new \DomainException('Élément introuvable.'); return $e; }

    /** Machines du parc machines proposées comme cible d'intervention. */
    private function machinesParc(): array
    {
        return $this->em->getRepository(Equipement::class)->createQueryBuilder('e')
            ->leftJoin('e.site','s')->addSelect('s')->leftJoin('e.atelier','a')->addSelect('a')
            ->where('e.site IS NOT NULL OR e.atelier IS NOT NULL')
            ->orderBy('e.nom','ASC')->setMaxResults(500)->getQuery()->getResult();
    }

    /** Composants / organes du parc machines, rattachés à leur machine. */
    private function organesParc(): array
    {
        return $this->em->getRepository(Organe::class)->createQueryBuilder('o')
            ->leftJoin('o.machine','m')->addSelect('m')->leftJoin('o.article','p')->addSelect('p')
            ->where('o.actif = true')->orderBy('m.nom','ASC')->addOrderBy('o.code','ASC')
            ->setMaxResults(1000)->getQuery()->getResult();
    }

    /** Articles / pièces PDR proposés comme cible ou pour réservation. */
    private function articlesPdr(): array
    {
        return $this->em->getRepository(Equipement::class)->createQueryBuilder('e')
            ->where('e.site IS NULL AND e.atelier IS NULL')
            ->orderBy('e.code','ASC')->setMaxResults(500)->getQuery()->getResult();
    }

    /** @return array<string, mixed> */
    private function cibleDepuisRequete(Dossier $d, Request $r): array
    {
        $machine = null; $organe = null; $eq = null;
        $mid = trim((string)$r->request->get('machine',''));
        if ($mid !== '') $machine = $this->selection(Equipement::class,$mid);
        $oid = trim((string)$r->request->get('organe',''));
        if ($oid !== '') $organe = $this->selection(Organe::class,$oid);
        $eid = trim((string)$r->request->get('equipement',''));
        if ($eid !== '') $eq = $this->selection(Equipement::class,$eid);
        if ($eq && !$machine && ($eq->getSite() || $eq->getAtelier())) { $machine = $eq; $eq = null; }
        if ($organe) {
            if ($machine && (string)$organe->getMachine()?->getId() !== (string)$machine->getId()) {
                throw new \DomainException('Le composant sélectionné n’appartient pas à la machine choisie.');
            }
            $machine = $machine ?: $organe->getMachine();
        }
        if (!$machine && !$organe && !$eq) {
            throw new \DomainException('Sélectionnez une machine du parc, un composant ou une pièce PDR.');
        }
        $d->setMachine($machine)->setOrgane($organe)->setEquipement($eq);
        return ['machine'=>$machine,'organe'=>$organe,'equipement'=>$eq];
    }

    #[Route('', name: 'dashboard', methods: ['GET'])]
    public function dashboard(Request $r): Response
    {
        $this->login(); if (!$this->acces->equipe()) return $this->redirectToRoute('gmao_dossiers');
        $stats=$this->em->createQuery('SELECT d.statut AS statut, COUNT(d.id) AS nombre FROM App\\Entity\\Gmao\\Dossier d GROUP BY d.statut')->getArrayResult();
        $retards=$this->em->createQuery("SELECT COUNT(d.id) FROM App\\Entity\\Gmao\\Dossier d WHERE d.finPrevue < :now AND d.statut NOT IN ('CLOTUREE','REJETEE')")->setParameter('now',new \DateTimeImmutable())->getSingleScalarResult();
        $coutPdr=(int)$this->em->getConnection()->fetchOne('SELECT COALESCE(SUM((consommee::bigint-retournee)*prix_unitaire::bigint),0) FROM maintenance.gmao_reservation');
        $temps=$this->em->getRepository(Ligne::class)->createQueryBuilder('l')->select('l.donnees')->where("l.type IN ('TEMPS','COUT')")->getQuery()->toIterable();
        $minutes=0; $cout=0; foreach ($temps as $t) { $v=$t['donnees']; $minutes+=(int)($v['minutes']??0); $cout+=(int)($v['montant_fcfa']??0); }
        $aFaire=$this->em->createQuery("SELECT COUNT(o.id) FROM App\\Entity\\Maintenance\\PlanMaintenanceOccurrence o WHERE o.statut <> 'FAIT' AND o.statut <> 'IGNORE' AND o.date_prevue <= :date")->setParameter('date',new \DateTime('today'))->getSingleScalarResult();
        $urgents=$this->em->getRepository(Dossier::class)->createQueryBuilder('d')->where("d.statut NOT IN ('CLOTUREE','REJETEE')")->orderBy('d.finPrevue','ASC')->addOrderBy('d.createdAt','DESC')->setMaxResults(10)->getQuery()->getResult();
        $pannes=$this->em->createQuery("SELECT IDENTITY(d.equipement) AS equipement, COUNT(d.id) AS pannes, SUM(d.arretMinutes) AS arret FROM App\\Entity\\Gmao\\Dossier d WHERE d.type='CORRECTIF' AND d.statut='CLOTUREE' GROUP BY d.equipement ORDER BY pannes DESC")->setMaxResults(10)->getArrayResult();
        foreach ($pannes as &$v) $v['nom']=$v['equipement'] ? $this->em->find(Equipement::class,Uuid::fromString($v['equipement']))?->getNom() : 'Non renseigné'; unset($v);
        return $this->render('gmao/dashboard.html.twig',compact('stats','retards','coutPdr','minutes','cout','aFaire','urgents','pannes'));
    }

    #[Route('/dossiers', name: 'dossiers', methods: ['GET'])]
    public function dossiers(Request $r): Response
    {
        $this->login(); $page=max(1,(int)$r->query->get('page',1)); $q=trim((string)$r->query->get('q','')); $statut=(string)$r->query->get('statut','');
        $qb=$this->em->getRepository(Dossier::class)->createQueryBuilder('d')->leftJoin('d.equipement','e')->addSelect('e');
        if (!$this->acces->equipe()) $qb->andWhere('d.demandeur=:auteur')->setParameter('auteur',$this->acces->auteur());
        if ($q!=='') $qb->andWhere('LOWER(d.sujet) LIKE :q OR LOWER(d.reference) LIKE :q OR LOWER(e.nom) LIKE :q')->setParameter('q','%'.mb_strtolower(mb_substr($q,0,100)).'%');
        if (isset(Dossier::STATUTS[$statut])) $qb->andWhere('d.statut=:statut')->setParameter('statut',$statut);
        $total=(int)(clone $qb)->select('COUNT(d.id)')->getQuery()->getSingleScalarResult();
        $dossiers=$qb->orderBy('d.createdAt','DESC')->setFirstResult(($page-1)*25)->setMaxResults(25)->getQuery()->getResult();
        return $this->render('gmao/dossiers.html.twig',compact('page','q','statut','total','dossiers')+['statuts'=>Dossier::STATUTS,'equipe'=>$this->acces->equipe()]);
    }

    #[Route('/mes-demandes', name: 'mes_demandes', methods: ['GET'])]
    public function mesDemandes(Request $r): Response
    {
        $this->login();
        $auteur = $this->acces->auteur();
        $page = max(1, (int) $r->query->get('page', 1));
        $q = mb_substr(trim((string) $r->query->get('q', '')), 0, 100);
        $qb = $this->em->getRepository(Dossier::class)->createQueryBuilder('d')
            ->leftJoin('d.equipement', 'e')->addSelect('e')
            ->where('d.demandeur = :auteur')->setParameter('auteur', $auteur);
        if ($q !== '') {
            $qb->andWhere('LOWER(d.sujet) LIKE :q OR LOWER(d.reference) LIKE :q OR LOWER(d.service) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower($q).'%');
        }
        $total = (int) (clone $qb)->select('COUNT(d.id)')->getQuery()->getSingleScalarResult();
        $dossiers = $qb->orderBy('d.createdAt', 'DESC')->setFirstResult(($page - 1) * 20)->setMaxResults(20)->getQuery()->getResult();
        $histories = array_fill(0, count($dossiers), []);
        $index = [];
        foreach ($dossiers as $i => $d) { $index[(string) $d->getId()] = $i; }
        if ($dossiers) {
            foreach ($this->em->getRepository(Ligne::class)->findBy(['dossier' => $dossiers], ['createdAt' => 'DESC']) as $ligne) {
                if ($ligne->getType() !== 'HISTORIQUE') { continue; }
                $i = $index[(string) $ligne->getDossier()->getId()] ?? null;
                if ($i !== null && count($histories[$i]) < 5) { $histories[$i][] = $ligne; }
            }
        }
        $stats = [];
        foreach ($this->em->createQuery('SELECT d.statut AS statut, COUNT(d.id) AS nombre FROM App\Entity\Gmao\Dossier d WHERE d.demandeur=:auteur GROUP BY d.statut')->setParameter('auteur', $auteur)->getArrayResult() as $row) {
            $stats[$row['statut']] = (int) $row['nombre'];
        }
        return $this->render('gmao/mes_demandes.html.twig', compact('page', 'q', 'total', 'dossiers', 'histories', 'stats') + ['statuts' => Dossier::STATUTS]);
    }

    #[Route('/demande/nouvelle', name: 'nouvelle', methods: ['GET','POST'])]
    public function nouvelle(Request $r): Response
    {
        $this->login();
        $equipement=null; $machine=null; $organe=null;
        $eid=(string)$r->query->get('equipement',''); if ($eid!=='' && Uuid::isValid($eid)) $equipement=$this->em->find(Equipement::class,Uuid::fromString($eid));
        $mid=(string)$r->query->get('machine',''); if ($mid!=='' && Uuid::isValid($mid)) $machine=$this->em->find(Equipement::class,Uuid::fromString($mid));
        $oid=(string)$r->query->get('organe',''); if ($oid!=='' && Uuid::isValid($oid)) $organe=$this->em->find(Organe::class,Uuid::fromString($oid));
        if ($organe) $machine = $machine ?: $organe->getMachine();
        if ($machine && $equipement && (string)$machine->getId() === (string)$equipement->getId()) $equipement = null;
        if ($r->isMethod('POST')) {
            $this->csrf($r,'gmao_nouvelle');
            try {
                $priorite=(string)$r->request->get('priorite','NORMALE'); if (!in_array($priorite,['BASSE','NORMALE','HAUTE','CRITIQUE'],true)) throw new \DomainException('Priorité invalide.');
                $d=(new Dossier())->setReference('DI-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(6))))->setSujet($this->texte($r,'sujet',255,true))->setDescription($this->texte($r,'description',10000,true))->setService($this->texte($r,'service'))->setPriorite($priorite)->setDemandeur($this->acces->auteur());
                $this->cibleDepuisRequete($d, $r);
                $this->em->persist($d); $this->gestion->trace($d,'Demande créée',$this->acces->auteur(),['cible'=>$this->resumeCible($d)]); $this->em->flush(); $this->notifications->notifier($d,'creation','Nouvelle demande enregistrée','Votre demande a bien été enregistrée et sera suivie par l’équipe maintenance.'); return $this->redirectToRoute('gmao_detail',['id'=>$d->getId()]);
            } catch (\Throwable $e) { $this->erreur($e); }
        }
        return $this->render('gmao/nouvelle.html.twig',['equipement'=>$equipement,'machine'=>$machine,'organe'=>$organe,'machines'=>$this->machinesParc(),'organes'=>$this->organesParc(),'articles'=>$this->articlesPdr(),'equipements'=>$this->em->getRepository(Equipement::class)->findBy([],['nom'=>'ASC'],300)]);
    }

    /** @return array<string, string> */
    private function resumeCible(Dossier $d): array
    {
        return ['machine'=>$d->getMachine()?->getCode() ?? '', 'organe'=>$d->getOrgane()?->getCode() ?? '', 'piece'=>$d->getEquipement()?->getCode() ?? ''];
    }

    #[Route('/dossier/{id}', name: 'detail', methods: ['GET'])]
    public function detail(string $id): Response
    {
        $this->login(); $d=$this->dossier($id); $lignes=$this->em->getRepository(Ligne::class)->findBy(['dossier'=>$d],['createdAt'=>'ASC']);
        $groupes=[]; $cout=0; $minutes=0; foreach ($lignes as $l) { $groupes[$l->getType()][]=$l; if (in_array($l->getType(),['TEMPS','COUT'],true)) { $cout+=(int)($l->getDonnees()['montant_fcfa']??0); $minutes+=(int)($l->getDonnees()['minutes']??0); } }
        $reservations=$this->em->getRepository(Reservation::class)->findBy(['dossier'=>$d]); foreach ($reservations as $res) $cout+=$res->getCout();
        $achats=$this->em->getRepository(AchatLie::class)->findBy(['dossier'=>$d]);
        $tech=[]; if ($this->acces->responsable()) foreach ($this->em->getRepository(User::class)->findBy([],[],1000) as $u) if (in_array('ROLE_TECHNICIAN',$u->getRoles(),true) || in_array('ROLE_ADMIN',$u->getRoles(),true)) $tech[]=$u;
        return $this->render('gmao/detail.html.twig',['d'=>$d,'groupes'=>$groupes,'reservations'=>$reservations,'achats'=>$achats,'cout'=>$cout,'minutes'=>$minutes,'techniciens'=>$tech,'responsable'=>$this->acces->responsable(),'modifiable'=>$this->acces->peutModifier($d),'magasin'=>$this->acces->magasin(),'transitions'=>ReglesWorkflow::TRANSITIONS[$d->getStatut()]??[],'statuts'=>Dossier::STATUTS,'equipements'=>$this->em->getRepository(Equipement::class)->findBy([],['nom'=>'ASC'],300),'machines'=>$this->machinesParc(),'organes'=>$this->organesParc(),'articles'=>$this->articlesPdr()]);
    }

    #[Route('/dossier/{id}/action', name: 'action', methods: ['POST'])]
    public function action(string $id, Request $r): Response
    {
        $this->login(); $d=$this->dossier($id); $this->csrf($r,'gmao_'.$id); $action=(string)$r->request->get('action');
        $this->acces->exiger($action==='transition' ? ($this->acces->responsable() || $this->acces->peutModifier($d)) : (in_array($action,['planifier','parametres'],true) ? $this->acces->responsable() : $this->acces->peutModifier($d)));
        $cible=(string)$r->request->get('cible','');
        if ($action==='transition' && in_array($cible,['ACCEPTEE','REJETEE','CLOTUREE','PLANIFIEE'],true)) $this->acces->exiger($this->acces->responsable());
        try {
            $this->gestion->transaction($d,function() use($d,$r,$action,$cible) {
                if (!$d->getEditable()) throw new \DomainException('Dossier verrouillé après clôture ou rejet.');
                $auteur=$this->acces->auteur();
                // Revérification sous verrou : une affectation peut avoir changé entre deux requêtes.
                if (!in_array($action,['planifier','parametres'],true) && !($action==='transition' && $this->acces->responsable())) $this->acces->exiger($this->acces->peutModifier($d));
                if ($action==='transition') { $this->gestion->transition($d,$cible,$auteur,$this->texte($r,'motif',2000)); return; }
                if ($action==='parametres') {
                    $type=(string)$r->request->get('type'); $priorite=(string)$r->request->get('priorite');
                    if (!in_array($type,['CORRECTIF','PREVENTIF','AMELIORATIF'],true) || !in_array($priorite,['BASSE','NORMALE','HAUTE','CRITIQUE'],true)) throw new \DomainException('Type ou priorité invalide.');
                    $this->cibleDepuisRequete($d, $r);
                    $d->setType($type)->setPriorite($priorite); $this->gestion->synchroniser($d); $this->gestion->trace($d,'Cible, type et priorité affectés',$auteur,$this->resumeCible($d)+['type'=>$type,'priorite'=>$priorite]); return;
                }
                if ($action==='planifier') {
                    $debut=ReglesWorkflow::date((string)$r->request->get('debut')); $fin=ReglesWorkflow::date((string)$r->request->get('fin'));
                    if (!$debut || !$fin || $fin<=$debut) throw new \DomainException('La fin doit être postérieure au début.');
                    $ids=$r->request->all('techniciens'); if (!$ids || count($ids)>30) throw new \DomainException('Sélectionnez de 1 à 30 techniciens.');
                    $noms=[]; sort($ids); foreach ($ids as $uid) { $u=$this->selection(User::class,(string)$uid); $this->em->refresh($u,\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE); if (!array_intersect(['ROLE_TECHNICIAN','ROLE_ADMIN'],$u->getRoles())) throw new \DomainException('Utilisateur non technicien.'); $noms[]=$u->getUserIdentifier(); }
                    $autres=$this->em->getRepository(Dossier::class)->createQueryBuilder('x')->where("x.id <> :id AND x.statut IN ('PLANIFIEE','EN_COURS','SUSPENDUE','ACCEPTEE') AND x.debutPrevu < :fin AND x.finPrevue > :debut")->setParameter('id',$d->getId())->setParameter('fin',$fin)->setParameter('debut',$debut)->getQuery()->getResult();
                    foreach ($autres as $x) if (array_intersect($noms,$x->getTechniciens())) throw new \DomainException('Conflit de planning avec '.$x->getReference().'.');
                    $d->setDebutPrevu($debut)->setFinPrevue($fin)->setTechniciens(array_values(array_unique($noms))); $this->gestion->synchroniser($d); $this->gestion->trace($d,'Planning et affectations enregistrés',$auteur,['debut'=>$debut->format(DATE_ATOM),'fin'=>$fin->format(DATE_ATOM),'techniciens'=>$noms]); return;
                }
                if ($action==='rapport') {
                    $d->setCompteRendu($this->texte($r,'compte_rendu',20000,true))->setCause($this->texte($r,'cause',10000))->setArretMinutes(ReglesWorkflow::entier($r->request->get('arret_minutes','0'),0,1000000));
                    $this->gestion->synchroniser($d); $this->gestion->trace($d,'Compte rendu enregistré',$auteur,['compte_rendu'=>$d->getCompteRendu(),'cause'=>$d->getCause(),'arret_minutes'=>$d->getArretMinutes()]); return;
                }
                if ($action==='tache') {
                    $l=(new Ligne())->setDossier($d)->setType('TACHE')->setLibelle($this->texte($r,'libelle',255,true))->setAuteur($auteur)->setDonnees(['obligatoire'=>$r->request->get('obligatoire')==='1','faite'=>false]); $this->em->persist($l); $this->gestion->trace($d,'Tâche ajoutée',$auteur,['libelle'=>$l->getLibelle()]); return;
                }
                if ($action==='tache_faite') {
                    $l=$this->selection(Ligne::class,(string)$r->request->get('ligne')); if ($l->getDossier()->getId()->toRfc4122()!==$d->getId()->toRfc4122() || $l->getType()!=='TACHE') throw new \DomainException('Tâche étrangère au dossier.');
                    $v=$l->getDonnees(); $v['faite']=!($v['faite']??false); $v['faite_par']=$auteur; $v['faite_at']=(new \DateTimeImmutable())->format(DATE_ATOM); $l->setDonnees($v); $this->gestion->trace($d,'Tâche '.($v['faite']?'terminée':'réouverte'),$auteur,['tache'=>$l->getLibelle()]); return;
                }
                if (in_array($action,['temps','cout'],true)) {
                    $libelle=$this->texte($r,'libelle',255,true); $v=[];
                    if ($action==='temps') { $mins=ReglesWorkflow::entier($r->request->get('minutes'),1,1440); $taux=ReglesWorkflow::entier($r->request->get('taux','0'),0,1000000); $v=['minutes'=>$mins,'taux_horaire_fcfa'=>$taux,'montant_fcfa'=>(int)round($mins*$taux/60)]; }
                    else $v=['montant_fcfa'=>ReglesWorkflow::entier($r->request->get('montant'),1,1000000000),'categorie'=>$this->texte($r,'categorie',50)];
                    $l=(new Ligne())->setDossier($d)->setType(strtoupper($action))->setLibelle($libelle)->setAuteur($auteur)->setDonnees($v); $this->em->persist($l); $this->gestion->trace($d,'Saisie '.$action,$auteur,['libelle'=>$libelle]+$v); return;
                }
                throw new \DomainException('Action inconnue.');
            });
            $titre = match ($action) {
                'transition' => $d->getStatut() === 'ACCEPTEE' ? 'Demande ouverte : '.$d->getStatutLabel() : 'Statut : '.$d->getStatutLabel(),
                'parametres' => 'Qualification mise à jour',
                'planifier' => 'Intervention planifiée',
                'rapport' => 'Compte rendu enregistré',
                'tache' => 'Tâche ajoutée',
                'tache_faite' => 'Tâche mise à jour',
                'temps' => 'Temps enregistré',
                'cout' => 'Frais enregistré',
                default => 'Mise à jour de la demande',
            };
            $detail = $action === 'transition' ? 'Nouvelle étape : '.$d->getStatutLabel().(trim((string) $r->request->get('motif')) !== '' ? ' — '.trim((string) $r->request->get('motif')) : '') : '';
            $this->notifications->notifier($d, $action.($action === 'transition' ? '-'.strtolower($d->getStatut()) : '-maj'), $titre, $detail);
            $this->addFlash('success','Dossier mis à jour.');
        } catch (\Throwable $e) { $this->erreur($e); }
        return $this->redirectToRoute('gmao_detail',['id'=>$id]);
    }

    #[Route('/dossier/{id}/pdr', name: 'pdr', methods: ['POST'])]
    public function stock(string $id, Request $r): Response
    {
        $this->login(); $this->acces->exiger($this->acces->magasin()); $d=$this->dossier($id); $this->csrf($r,'gmao_'.$id);
        try { $this->gestion->transaction($d,function() use($d,$r) {
            $q=ReglesWorkflow::entier($r->request->get('quantite'),1,1000000); $action=(string)$r->request->get('action');
            if ($action==='reserver') $this->pdr->reserver($d,$this->selection(Equipement::class,(string)$r->request->get('article')),$q,ReglesWorkflow::entier($r->request->get('prix','0'),0,1000000000),$this->acces->auteur());
            else { $res=$this->selection(Reservation::class,(string)$r->request->get('reservation')); if ((string)$res->getDossier()->getId()!==(string)$d->getId()) throw new \DomainException('Réservation étrangère au dossier.'); $this->pdr->mouvement($res,$action,$q,$this->acces->auteur()); }
        }); $this->notifications->notifier($d,'pdr','Mouvement PDR enregistré','Une réservation ou un mouvement de pièce PDR a été enregistré sur votre demande.'); $this->addFlash('success','Opération PDR enregistrée.'); } catch (\Throwable $e) { $this->erreur($e); }
        return $this->redirectToRoute('gmao_detail',['id'=>$id]);
    }

    #[Route('/dossier/{id}/achat', name: 'achat', methods: ['POST'])]
    public function achat(string $id, Request $r): Response
    {
        $this->login(); $d=$this->dossier($id); $this->acces->exiger($this->acces->peutModifier($d)||$this->acces->magasin()); $this->csrf($r,'gmao_'.$id);
        try { $this->gestion->transaction($d,function() use($d,$r) {
            if (!$d->getEditable() || $d->getStatut()==='DEMANDE') throw new \DomainException('Dossier non accepté ou verrouillé.');
            $this->acces->exiger($this->acces->peutModifier($d)||$this->acces->magasin());
            $libelle=$this->texte($r,'designation',255,true); $q=ReglesWorkflow::entier($r->request->get('quantite'),1,1000000);
            $da=(new DemandeAchat())->setNumero('DA-MAINT-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(5))))->setToken(bin2hex(random_bytes(32)))->setCreatedBy($this->acces->auteur())->setDemandeur($this->acces->auteur())->setService($d->getService())->setMotif($d->getReference().' — '.$this->texte($r,'motif',2000,true))->setLignes([['code'=>'','designation'=>$libelle,'quantite'=>$q,'observation'=>'Dossier '.$d->getReference()]]);
            $this->em->persist($da); $this->em->persist((new AchatLie())->setDossier($d)->setAchat($da)); $this->gestion->trace($d,'Demande d’achat transmise au module existant',$this->acces->auteur(),['numero'=>$da->getNumero(),'designation'=>$libelle,'quantite'=>$q]);
        }); $this->notifications->notifier($d,'achat','Demande d’achat liée','Une demande d’achat a été créée pour cette intervention.'); $this->addFlash('success','Demande d’achat créée. Le magasinier et la direction utilisent leur circuit habituel.'); } catch (\Throwable $e) { $this->erreur($e); }
        return $this->redirectToRoute('gmao_detail',['id'=>$id]);
    }

    #[Route('/dossier/{id}/document', name: 'document_ajout', methods: ['POST'])]
    public function document(string $id, Request $r): Response
    {
        $this->login(); $d=$this->dossier($id); $this->acces->exiger($this->acces->peutModifier($d)); $this->csrf($r,'gmao_'.$id); $target=null;
        try {
            $file=$r->files->get('document'); if (!$file || !$file->isValid()) throw new \DomainException('Fichier absent ou envoi refusé par PHP. Vérifiez upload_max_filesize et post_max_size.');
            if ($file->getSize()>10*1024*1024) throw new \DomainException('Document limité à 10 Mo.');
            $ext=strtolower($file->getClientOriginalExtension()); $mime=$file->getMimeType();
            $ok=($ext==='pdf' && $mime==='application/pdf') || (in_array($ext,['png','jpg','jpeg'],true) && in_array($mime,['image/png','image/jpeg'],true));
            if ($ext==='docx' && class_exists(\ZipArchive::class)) { $zip=new \ZipArchive(); if ($zip->open($file->getPathname())===true) { $ok=$zip->locateName('[Content_Types].xml')!==false && $zip->locateName('word/document.xml')!==false && $zip->locateName('word/vbaProject.bin')===false; $zip->close(); } }
            if (!$ok) throw new \DomainException('Format refusé : PDF, PNG, JPEG ou DOCX sans macro uniquement.');
            $dir=$this->projectDir.'/var/gmao/documents'; if (!is_dir($dir) && !mkdir($dir,0770,true) && !is_dir($dir)) throw new \DomainException('Impossible de créer le dossier privé des documents.');
            if (!is_writable($dir)) throw new \DomainException('Dossier privé des documents non inscriptible.');
            $name=bin2hex(random_bytes(24)).'.'.$ext; $target=$dir.'/'.$name; $original=mb_substr(basename(str_replace('\\','/',$file->getClientOriginalName())),0,200);
            $this->gestion->transaction($d,function() use($d,$file,$dir,$name,$original,$mime) {
                if (!$d->getEditable()) throw new \DomainException('Dossier verrouillé.'); $this->acces->exiger($this->acces->peutModifier($d));
                $file->move($dir,$name); $l=(new Ligne())->setDossier($d)->setType('DOCUMENT')->setLibelle($original)->setAuteur($this->acces->auteur())->setDonnees(['fichier'=>$name,'mime'=>$mime]); $this->em->persist($l); $this->gestion->trace($d,'Document déposé',$this->acces->auteur(),['nom'=>$original]);
            }); $this->notifications->notifier($d,'document','Document ajouté','Un document a été déposé sur cette intervention.'); $this->addFlash('success','Document déposé dans le stockage privé.');
        } catch (\Throwable $e) { if ($target && is_file($target)) unlink($target); $this->erreur($e); }
        return $this->redirectToRoute('gmao_detail',['id'=>$id]);
    }
    #[Route('/document/{id}/telecharger', name: 'document_telecharger', methods: ['GET'])]
    public function telecharger(string $id): Response
    {
        $this->login(); $l=$this->selection(Ligne::class,$id); $this->acces->lire($l->getDossier()); $v=$l->getDonnees();
        if ($l->getType()!=='DOCUMENT' || !preg_match('/^[a-f0-9]{48}\.(pdf|png|jpg|jpeg|docx)$/',$v['fichier']??'')) throw $this->createNotFoundException();
        $file=$this->projectDir.'/var/gmao/documents/'.$v['fichier']; if (!is_file($file)) throw $this->createNotFoundException('Document manquant.');
        $response=new BinaryFileResponse($file); $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT,$l->getLibelle(),'document.'.pathinfo($file,PATHINFO_EXTENSION)); $response->headers->set('X-Content-Type-Options','nosniff'); $response->headers->set('Cache-Control','private, no-store'); return $response;
    }

    #[Route('/dossier/{id}/supprimer', name: 'supprimer', methods: ['POST'])]
    public function supprimer(string $id, Request $r): Response
    {
        $this->login();
        if (!$this->isGranted('ROLE_ADMIN')) { throw $this->createAccessDeniedException('Suppression réservée à l’administrateur.'); }
        $d = $this->dossier($id);
        $this->csrf($r, 'gmao_supprimer_'.$d->getId());
        $dossierId = $d->getId()->toRfc4122();
        $reference = $d->getReference();
        $conn = $this->em->getConnection();
        $conn->beginTransaction();
        try {
            // Même contexte transactionnel que toutes les écritures GMAO : les triggers
            // de synchronisation GMAO / fiche_intervention attendent ce marqueur.
            $conn->executeStatement("SELECT set_config('citrac.gmao_interne','1',true)");

            // Verrouiller le dossier pour éviter qu'une ligne ou réservation soit ajoutée pendant la purge.
            $verrou = $conn->fetchOne('SELECT id FROM maintenance.gmao_dossier WHERE id = ? FOR UPDATE', [$dossierId]);
            if (!$verrou) {
                $conn->rollBack();
                $this->em->clear();
                $this->addFlash('warning', 'Cette demande a déjà été supprimée.');
                return $this->redirectToRoute('gmao_dossiers');
            }

            // Supprimer les réservations et achats liés avant les lignes du dossier.
            foreach (['maintenance.gmao_reservation', 'maintenance.gmao_achat_lie', 'maintenance.gmao_ligne'] as $table) {
                if ($conn->fetchOne('SELECT to_regclass(?)', [$table])) {
                    $conn->executeStatement('DELETE FROM '.$table.' WHERE dossier_id = ?', [$dossierId]);
                }
            }

            // Les alertes internes sont optionnelles : ne pas faire échouer la suppression si la table n'existe pas.
            if ($conn->fetchOne("SELECT to_regclass('public.citrac_alerte_interne')")) {
                $conn->executeStatement("DELETE FROM public.citrac_alerte_interne WHERE reference_id = ? AND code LIKE 'GM_%'", [$dossierId]);
            }

            $conn->executeStatement('DELETE FROM maintenance.gmao_dossier WHERE id = ?', [$dossierId]);
            $conn->commit();
            $this->em->clear();
            $this->addFlash('success', 'Demande '.$reference.' supprimée définitivement.');
        } catch (\Throwable $e) {
            if ($conn->isTransactionActive()) { $conn->rollBack(); }
            $this->em->clear();
            $this->erreur($e);
        }
        return $this->redirectToRoute('gmao_dossiers');
    }

    #[Route('/equipements', name: 'equipements', methods: ['GET'])]
    public function equipements(Request $r): Response
    {
        $this->login(); $page=max(1,(int)$r->query->get('page',1)); $q=mb_substr(trim((string)$r->query->get('q','')),0,100);
        $qb=$this->em->getRepository(Equipement::class)->createQueryBuilder('e'); if ($q!=='') $qb->where('LOWER(e.nom) LIKE :q OR LOWER(e.code) LIKE :q')->setParameter('q','%'.mb_strtolower($q).'%');
        $total=(int)(clone $qb)->select('COUNT(e.id)')->getQuery()->getSingleScalarResult(); $equipements=$qb->orderBy('e.nom','ASC')->setMaxResults(25)->setFirstResult(($page-1)*25)->getQuery()->getResult();
        return $this->render('gmao/equipements.html.twig',compact('equipements','page','q','total'));
    }
    #[Route('/equipement/{id}', name: 'equipement', methods: ['GET','POST'])]
    public function equipement(string $id, Request $r): Response
    {
        $this->login(); $e=$this->selection(Equipement::class,$id); $profil=$this->em->getRepository(ProfilEquipement::class)->findOneBy(['equipement'=>$e]);
        if ($r->isMethod('POST')) {
            $this->acces->exiger($this->acces->responsable()); $this->csrf($r,'gmao_equipement_'.$id);
            $conn=$this->em->getConnection(); $conn->beginTransaction();
            try {
                $this->em->refresh($e,\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE); $profil=$this->em->getRepository(ProfilEquipement::class)->findOneBy(['equipement'=>$e]) ?? (new ProfilEquipement())->setEquipement($e);
                $criticite=(string)$r->request->get('criticite'); $etat=(string)$r->request->get('etat'); if (!in_array($criticite,['BASSE','NORMALE','HAUTE','CRITIQUE'],true) || !in_array($etat,['EN_SERVICE','ARRET','REFORME'],true)) throw new \DomainException('État ou criticité invalide.');
                $compteur=ReglesWorkflow::entier($r->request->get('compteur','0')); if ($compteur<$profil->getCompteur()) throw new \DomainException('Le compteur ne peut pas diminuer.');
                $profil->setLocalisation($this->texte($r,'localisation'))->setCriticite($criticite)->setEtat($etat)->setCompteur($compteur)->setUniteCompteur($this->texte($r,'unite',20,true)); $this->em->persist($profil); $this->em->flush(); $conn->commit(); $this->addFlash('success','Profil équipement enregistré.'); return $this->redirectToRoute('gmao_equipement',['id'=>$id]);
            } catch (\Throwable $err) { if ($conn->isTransactionActive()) $conn->rollBack(); $this->erreur($err); }
        }
        $qb=$this->em->getRepository(Dossier::class)->createQueryBuilder('d')->where('d.equipement=:e')->setParameter('e',$e); if (!$this->acces->equipe()) $qb->andWhere('d.demandeur=:u')->setParameter('u',$this->acces->auteur());
        $dossiers=$qb->orderBy('d.createdAt','DESC')->setMaxResults(50)->getQuery()->getResult();
        $url=$this->generateUrl('gmao_equipement',['id'=>$id],\Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL);
        return $this->render('gmao/equipement.html.twig',['e'=>$e,'profil'=>$profil,'dossiers'=>$dossiers,'url'=>$url,'responsable'=>$this->acces->responsable(),'disponible'=>$this->acces->magasin()?$this->pdr->disponible($e):null]);
    }
    #[Route('/equipement/{id}/qr.png', name: 'equipement_qr', methods: ['GET'])]
    public function qr(string $id): Response
    {
        $this->login(); $this->selection(Equipement::class,$id); $url=$this->generateUrl('gmao_equipement',['id'=>$id],\Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL);
        if (!class_exists('Endroid\\QrCode\\QrCode') || !class_exists('Endroid\\QrCode\\Writer\\PngWriter')) return new Response('Bibliothèque QR endroid/qr-code absente.',503,['Content-Type'=>'text/plain']);
        try {
            $cls='Endroid\\QrCode\\QrCode'; $qr=method_exists($cls,'create')?$cls::create($url)->setSize(320)->setMargin(16):new $cls(data:$url,size:320,margin:16); $writerClass='Endroid\\QrCode\\Writer\\PngWriter'; $writer=new $writerClass(); $png=$writer->write($qr)->getString();
            return new Response($png,200,['Content-Type'=>'image/png','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
        } catch (\Throwable $e) { $this->logger->error('QR équipement: '.$e->getMessage()); return new Response('Génération QR indisponible. Le lien de la fiche reste utilisable.',503,['Content-Type'=>'text/plain']); }
    }

    #[Route('/planning', name: 'planning', methods: ['GET'])]
    public function planning(Request $r): Response
    {
        $this->login(); $this->acces->exiger($this->acces->equipe()); $mois=(string)$r->query->get('mois',date('Y-m')); $debut=\DateTimeImmutable::createFromFormat('!Y-m-d',$mois.'-01'); if (!$debut || $debut->format('Y-m')!==$mois) $debut=new \DateTimeImmutable('first day of this month midnight'); $fin=$debut->modify('+1 month');
        $dossiers=$this->em->getRepository(Dossier::class)->createQueryBuilder('d')->where('d.debutPrevu < :fin AND d.finPrevue >= :debut')->setParameter('debut',$debut)->setParameter('fin',$fin)->orderBy('d.debutPrevu','ASC')->setMaxResults(500)->getQuery()->getResult();
        $occurrences=$this->em->getRepository(PlanMaintenanceOccurrence::class)->createQueryBuilder('o')->leftJoin('o.plan','p')->addSelect('p')->where('o.date_prevue >= :debut AND o.date_prevue < :fin')->setParameter('debut',$debut)->setParameter('fin',$fin)->orderBy('o.date_prevue','ASC')->setMaxResults(500)->getQuery()->getResult();
        return $this->render('gmao/planning.html.twig',['dossiers'=>$dossiers,'occurrences'=>$occurrences,'debut'=>$debut,'fin'=>$fin,'mois'=>$debut->format('Y-m')]);
    }

    #[Route('/preventif', name: 'preventif', methods: ['GET','POST'])]
    public function preventif(Request $r, PlanMaintenanceScheduler $scheduler): Response
    {
        $this->login(); $this->acces->exiger($this->acces->equipe());
        if ($r->isMethod('POST')) { $this->acces->exiger($this->acces->responsable()); $this->csrf($r,'gmao_preventif');
            try {
                $libelle=$this->texte($r,'libelle',255,true); $eq=$this->selection(Equipement::class,(string)$r->request->get('equipement')); if (!$eq->getCodeEquipementType()) throw new \DomainException('Renseignez la famille de cet équipement dans le référentiel existant.');
                $periodicite=(string)$r->request->get('periodicite'); if (!in_array($periodicite,['JOURNALIERE','HEBDOMADAIRE','MENSUELLE','TRIMESTRIELLE','SEMESTRIELLE','ANNUELLE'],true)) throw new \DomainException('Périodicité invalide.');
                $date=\DateTime::createFromFormat('!Y-m-d',(string)$r->request->get('date')); if (!$date || $date->format('Y-m-d')!==(string)$r->request->get('date')) throw new \DomainException('Date invalide.');
                $plan=(new PlanMaintenance())->setReference('PM-'.strtoupper(bin2hex(random_bytes(6))))->setLibelle($libelle)->setEquipementType($eq->getCodeEquipementType())->setPeriodicite($periodicite)->setIntervalle(ReglesWorkflow::entier($r->request->get('intervalle','1'),1,100))->setDateDebut($date)->setCreatedBy($this->acces->auteur());
                // Plans existants par famille : chaque fiche générée est affectée à l'occurrence choisie.
                $this->em->persist($plan); $this->em->persist((new PlanEquipement())->setPlan($plan)->setEquipement($eq)); $scheduler->genererOccurrences($plan,(clone $date)->modify('+1 year'),false); $this->em->flush(); $this->addFlash('success','Plan créé avec ses échéances sur un an.'); return $this->redirectToRoute('gmao_preventif');
            } catch (\Throwable $e) { $this->erreur($e); }
        }
        return $this->render('gmao/preventif.html.twig',['plans'=>$this->em->getRepository(PlanMaintenance::class)->findBy([],['created_at'=>'DESC'],100),'responsable'=>$this->acces->responsable(),'equipements'=>$this->em->getRepository(Equipement::class)->findBy([],['nom'=>'ASC'],300)]);
    }

    #[Route('/reprise', name: 'reprise', methods: ['GET','POST'])]
    public function reprise(Request $r): Response
    {
        $this->login(); $this->acces->exiger($this->acces->responsable());
        if ($r->isMethod('POST')) { $this->csrf($r,'gmao_reprise'); $conn=$this->em->getConnection(); $conn->beginTransaction();
            try {
                if ((string)$r->request->get('type')==='alerte') {
                    $a=$this->selection(AlerteAnomalie::class,(string)$r->request->get('source')); $this->em->refresh($a,\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE); $d=$this->em->getRepository(Dossier::class)->findOneBy(['alerte'=>$a]);
                    if (!$d) { $d=(new Dossier())->setAlerte($a)->setReference('DI-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(6))))->setSujet($a->getSujet()?:'Anomalie')->setDescription($a->getDescription()??'')->setDemandeur($a->getCreatedBy()?:$this->acces->auteur()); $this->em->persist($d); $this->gestion->trace($d,'Alerte existante rattachée',$this->acces->auteur()); }
                } else { $f=$this->selection(FicheIntervention::class,(string)$r->request->get('source')); $this->em->refresh($f,\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE); $d=$this->gestion->importer($f,$this->acces->auteur()); }
                $this->em->flush(); $conn->commit(); $this->notifications->notifier($d,'reprise','Demande enregistrée depuis une source','La demande a été créée ou rattachée depuis une alerte ou une fiche existante.'); return $this->redirectToRoute('gmao_detail',['id'=>$d->getId()]);
            } catch (\Throwable $e) { if ($conn->isTransactionActive()) $conn->rollBack(); $this->erreur($e); }
        }
        $fiches=$this->em->getRepository(FicheIntervention::class)->findBy([],['created_at'=>'DESC'],100); $alertes=$this->em->getRepository(AlerteAnomalie::class)->findBy([],['created_at'=>'DESC'],100);
        return $this->render('gmao/reprise.html.twig',compact('fiches','alertes'));
    }

    #[Route('/dossier/{id}/rapport', name: 'rapport', methods: ['GET'])]
    public function rapport(string $id): Response
    {
        $this->login(); $d=$this->dossier($id); $lignes=$this->em->getRepository(Ligne::class)->findBy(['dossier'=>$d],['createdAt'=>'ASC']); $reservations=$this->em->getRepository(Reservation::class)->findBy(['dossier'=>$d]);
        $cout=0; foreach ($reservations as $res) $cout+=$res->getCout(); foreach ($lignes as $l) if (in_array($l->getType(),['TEMPS','COUT'],true)) $cout+=(int)($l->getDonnees()['montant_fcfa']??0);
        return $this->render('gmao/rapport.html.twig',compact('d','lignes','reservations','cout'));
    }
}
