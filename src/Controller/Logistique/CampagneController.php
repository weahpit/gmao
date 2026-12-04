<?php
namespace App\Controller\Logistique;
use App\Entity\Organisation\Campagne;
use App\Entity\Logistique\Dossier;
use App\Entity\Production\Lot;
use App\Repository\Organisation\CampagneRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[IsGranted('ROLE_ADMIN')]
#[Route('/administration/campagnes')]
final class CampagneController extends AbstractController {
    public function __construct(private CampagneRepository $repo, private EntityManagerInterface $em, private LoggerInterface $logger) {}
    #[Route('', name:'campagnes_index', methods:['GET'])]
    public function index(): Response { return $this->render('campagnes/index.html.twig',['campagnes'=>$this->repo->catalogue()]); }
    #[Route('/nouvelle', name:'campagnes_nouvelle', methods:['GET','POST'])]
    public function nouvelle(Request $r): Response { return $this->formulaire($r,new Campagne()); }
    #[Route('/{id}/modifier', name:'campagnes_modifier', methods:['GET','POST'], requirements:['id'=>'[0-9a-fA-F-]{36}'])]
    public function modifier(Request $r, string $id): Response { return $this->formulaire($r,$this->trouver($id)); }
    private function trouver(string $id): Campagne {
        if (!Uuid::isValid($id) || !($c=$this->repo->find(Uuid::fromString($id)))) throw $this->createNotFoundException('Campagne introuvable.');
        return $c;
    }
    private function formulaire(Request $r, Campagne $c): Response {
        $nouvelle=$c->getId()===null;$erreurs=[];$v=['nom'=>$c->getNom()];
        $dates=['debut'=>'Debut','fin'=>'Fin','principale_debut'=>'PrincipaleDebut','principale_fin'=>'PrincipaleFin','intermediaire_debut'=>'IntermediaireDebut','intermediaire_fin'=>'IntermediaireFin'];
        foreach($dates as $f=>$suffixe) $v[$f]=$c->{'get'.$suffixe}()?->format('Y-m-d')??'';
        if ($r->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('campagne_enregistrer',(string)$r->request->get('_token'))) throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
            foreach(array_keys($v) as $f) { $b=$r->request->all()[$f]??'';$v[$f]=is_string($b)?trim($b):'';if(!is_string($b)) $erreurs[]=$f.' : valeur invalide.'; }
            if($v['nom']==='' || mb_strlen($v['nom'])>120 || str_contains($v['nom'],chr(0))) $erreurs[]='Nom obligatoire (120 caractères maximum).';
            $autre=$this->repo->findOneBy(['nom'=>$v['nom']]);
            if($autre && $autre!==$c) $erreurs[]='Ce nom de campagne existe déjà.';
            $parsed=[];
            foreach($dates as $f=>$suffixe) {
                $d=!str_contains($v[$f],chr(0)) ? \DateTimeImmutable::createFromFormat('!Y-m-d',$v[$f]) : false;
                if(!$d || $d->format('Y-m-d')!==$v[$f]) $erreurs[]=$f.' : date obligatoire et valide.';else $parsed[$f]=$d;
            }
            if(count($parsed)===6) {
                if($parsed['debut']>$parsed['fin']) $erreurs[]='La fin de campagne doit suivre son début.';
                foreach(['principale','intermediaire'] as $s) if($parsed[$s.'_debut']>$parsed[$s.'_fin'] || $parsed[$s.'_debut']<$parsed['debut'] || $parsed[$s.'_fin']>$parsed['fin']) $erreurs[]='La période '.$s.' doit être incluse dans la campagne mère.';
                if($parsed['principale_fin'] >= $parsed['intermediaire_debut']) $erreurs[]='La principale doit précéder l’intermédiaire, sans chevauchement (bornes incluses).';
                if(!$nouvelle) {
                    $utilisee=$this->em->getRepository(Dossier::class)->count(['campagne'=>$c])+$this->em->getRepository(Lot::class)->count(['campagne'=>$c])>0;
                    foreach($dates as $f=>$suffixe) if($utilisee && $c->{'get'.$suffixe}()?->format('Y-m-d')!==$v[$f]) { $erreurs[]='Les périodes d’une campagne utilisée ne peuvent pas être modifiées ; conserver la traçabilité.';break; }
                }
            }
            if(!$erreurs) {
                $c->setNom($v['nom']);foreach($dates as $f=>$suffixe) $c->{'set'.$suffixe}($parsed[$f]);
                try { $this->em->persist($c);$this->em->flush();$this->logger->notice('Campagne enregistrée',['nom'=>$c->getNom(),'auteur'=>$this->getUser()?->getUserIdentifier()]);$this->addFlash('success','Campagne enregistrée. Définissez-la en cours si nécessaire.');return $this->redirectToRoute('campagnes_index'); }
                catch(\Throwable $e) { $this->logger->error('Campagne : enregistrement impossible',['erreur'=>$e->getMessage()]);$erreurs[]='Enregistrement impossible : consulter le journal serveur.'; }
            }
        }
        return $this->render('campagnes/form.html.twig',['campagne'=>$c,'nouvelle'=>$nouvelle,'v'=>$v,'erreurs'=>$erreurs]);
    }
    #[Route('/{id}/activer', name:'campagnes_activer', methods:['POST'], requirements:['id'=>'[0-9a-fA-F-]{36}'])]
    public function activer(Request $r, string $id): Response {
        if(!$this->isCsrfTokenValid('campagne_activer_'.$id,(string)$r->request->get('_token'))) throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        $c=$this->trouver($id);
        try {
            $this->em->wrapInTransaction(function() use($c): void {
                $this->em->getConnection()->executeQuery('SELECT pg_advisory_xact_lock(741204)');
                $this->em->getConnection()->executeStatement('UPDATE organisation_campagne SET en_cours = FALSE WHERE en_cours = TRUE');
                $this->em->refresh($c);$c->setEnCours(true);$this->em->flush();
            });
            $this->logger->notice('Campagne courante définie',['nom'=>$c->getNom(),'auteur'=>$this->getUser()?->getUserIdentifier()]);$this->addFlash('success',$c->getNom().' est la campagne en cours.');
        } catch(\Throwable $e) { $this->logger->error('Campagne : activation impossible',['erreur'=>$e->getMessage()]);$this->addFlash('danger','Activation impossible : consulter le journal serveur.'); }
        return $this->redirectToRoute('campagnes_index');
    }
}
