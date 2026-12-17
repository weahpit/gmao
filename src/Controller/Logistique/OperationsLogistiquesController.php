<?php

declare(strict_types=1);

namespace App\Controller\Logistique;

use App\Service\Logistique\CalculEmballages;

use App\Entity\Logistique\{Dossier, CvDeblocage, CvExecution, FormuleExport, SuiviEmbarquement, Proprietaire, Client, Navire, Destination, ModeleDoc, DetailsModeleDoc, DocType, DocsDossier, Banque, Transitaire, CompagnieNavigation};
use App\Entity\Production\{Produit, Lot};
use App\Service\Logistique\{ReglesCvs, DocumentsExport, StockageDocumentsExport, EnregistrerEmbarquement};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response, JsonResponse, BinaryFileResponse};
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[IsGranted('ROLE_USER')]
final class OperationsLogistiquesController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private ReglesCvs $cvs, private DocumentsExport $documents, private StockageDocumentsExport $stockage, private EnregistrerEmbarquement $enregistrement, private \App\Service\Logistique\PhotosEmpotage $photos, private \Psr\Log\LoggerInterface $logger, private \App\Service\Organisation\ChoixCampagne $campagnes, private \App\Service\Logistique\SuiviDocumentaireGroupe $suiviGroupe, private \App\Service\Logistique\IndicateursDossier $indicateurs, private \App\Service\Logistique\ClotureCvsV120 $clotures, private \App\Service\Production\TransfertLotOption $transfertsOption) {}

    private function autoriser(): void
    {
        foreach (['ROLE_ADMIN','ROLE_DG','AGENT_SHIPPING','ROLE_AGENT_SHIPPING','ROLE_LOGISTIQUE','ROLE_LOGISTIQU','ROLE_SHIPPING','ROLE_DL'] as $role) if ($this->isGranted($role)) return;
        throw $this->createAccessDeniedException('Acces reserve aux operations logistiques.');
    }

    private function jeton(Request $r): void
    {
        if (!$this->isCsrfTokenValid('operations_logistiques', (string) $r->request->get('_token'))) throw $this->createAccessDeniedException('Formulaire expire : rechargez la page.');
    }

    private function trouver(string $classe, mixed $id): object
    {
        if (!is_string($id) || !Uuid::isValid($id)) throw new \InvalidArgumentException('Selection obligatoire ou invalide.');
        $entite = $this->em->find($classe, Uuid::fromString($id));
        if (!$entite) throw $this->createNotFoundException('Element introuvable.');
        return $entite;
    }

    #[Route('/logistique/cv-deblocage', name: 'logistique_cv_deblocage', methods: ['GET','POST'])]
    public function cvDeblocage(Request $request): Response
    {
        return $this->cvsPage($request, 'deblocage');
    }

    #[Route('/logistique/cv-execution', name: 'logistique_cv_execution', methods: ['GET','POST'])]
    public function cvExecution(Request $request): Response
    {
        return $this->cvsPage($request, 'execution');
    }

    #[Route('/logistique/formules', name: 'logistique_formules', methods: ['GET','POST'])]
    public function formules(Request $request): Response
    {
        return $this->cvsPage($request, 'formules');
    }

    /** Ancienne adresse conservée pour les liens et favoris existants. */
    #[Route('/logistique/cvs-formules', name: 'logistique_cvs_formules', methods: ['GET'])]
    public function cvsFormules(): Response
    {
        return $this->redirectToRoute('logistique_cv_deblocage', [], 303);
    }

    private function cvsPage(Request $request, string $page): Response
    {
        $this->autoriser();
        $routes = ['deblocage' => 'logistique_cv_deblocage', 'execution' => 'logistique_cv_execution', 'formules' => 'logistique_formules'];
        if (!isset($routes[$page])) throw $this->createNotFoundException('Page CV introuvable.');
        $retour = $routes[$page];

        if ($request->isMethod('POST')) {
            $this->jeton($request);
            $action = (string) $request->request->get('action');
            if (in_array($action, ['supprimer_deblocage', 'supprimer_execution', 'supprimer_formule'], true) && !$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_DG')) {
                throw $this->createAccessDeniedException('Suppression réservée aux profils administrateur et DG.');
            }
            $nouveauFichier = null;
            try {
                if (in_array($action, ['supprimer_deblocage', 'supprimer_execution', 'supprimer_formule'], true)) {
                    if ($request->request->get('confirmer') !== 'oui') throw new \InvalidArgumentException('Confirmez explicitement la suppression avant de continuer.');
                    $identifiant = (string) $request->request->get('id');
                    $this->logger->warning('Suppression CV ou formule demandée', ['action' => $action, 'id' => $identifiant, 'utilisateur' => $this->getUser()?->getUserIdentifier()]);
                    if ($action === 'supprimer_deblocage') {
                        $this->cvs->supprimerDeblocage($this->trouver(CvDeblocage::class, $request->request->get('id')));
                        $retour = 'logistique_cv_deblocage';
                    } elseif ($action === 'supprimer_execution') {
                        $this->cvs->supprimerExecution($this->trouver(CvExecution::class, $request->request->get('id')));
                        $retour = 'logistique_cv_execution';
                    } else {
                        $ancien = $this->cvs->supprimerFormule($this->trouver(FormuleExport::class, $request->request->get('id')));
                        if ($ancien) {
                            try {
                                $this->stockage->supprimer($ancien);
                                if ($this->stockage->chemin($ancien) !== null) throw new \RuntimeException('Fichier encore présent après nettoyage.');
                            } catch (\Throwable $nettoyage) {
                                $this->logger->warning('Formule supprimée, nettoyage de fichier à effectuer', ['fichier' => $ancien, 'exception' => $nettoyage]);
                                $this->addFlash('warning', 'Formule supprimée. Son ancien fichier n’a pas pu être nettoyé ; vérifiez le journal serveur.');
                            }
                        }
                        $retour = 'logistique_formules';
                    }
                    if ($request->isXmlHttpRequest()) return $this->json(['message' => 'Suppression effectuée. Les soldes des CV sont recalculés.']);
                    $this->addFlash('success', 'Suppression effectuée. Les soldes des CV sont recalculés.');
                    return $this->redirectToRoute($retour, [], 303);
                }

                if (in_array($action, ['cloturer_deblocage', 'cloturer_execution', 'rouvrir_deblocage', 'rouvrir_execution'], true)) {
                    if ($request->request->get('confirmer') !== 'oui') throw new \InvalidArgumentException('Confirmez explicitement l’opération avant de continuer.');
                    $motif = ClotureCvsV120::motif($request->request->get('motif'));
                    $admin = $this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_DG');
                    if (str_starts_with($action, 'rouvrir_') && !$admin) throw $this->createAccessDeniedException('Réouverture réservée aux profils administrateur et DG.');
                    $utilisateur = (string) ($this->getUser()?->getUserIdentifier() ?? 'Utilisateur');
                    if ($action === 'cloturer_deblocage') {
                        $this->clotures->cloturerDeblocage($this->trouver(CvDeblocage::class, $request->request->get('id')), $utilisateur, $motif);
                        $this->logger->notice('CV de déblocage clôturé', ['id' => $request->request->get('id'), 'utilisateur' => $utilisateur]);
                        $retour = 'logistique_cv_deblocage';
                    } elseif ($action === 'cloturer_execution') {
                        $this->clotures->cloturerExecution($this->trouver(CvExecution::class, $request->request->get('id')), $utilisateur, $motif);
                        $this->logger->notice('CV d’exécution clôturé', ['id' => $request->request->get('id'), 'utilisateur' => $utilisateur]);
                        $retour = 'logistique_cv_execution';
                    } elseif ($action === 'rouvrir_deblocage') {
                        $this->clotures->rouvrirDeblocage($this->trouver(CvDeblocage::class, $request->request->get('id')));
                        $this->logger->warning('CV de déblocage réouvert', ['id' => $request->request->get('id'), 'utilisateur' => $utilisateur]);
                        $retour = 'logistique_cv_deblocage';
                    } else {
                        $this->clotures->rouvrirExecution($this->trouver(CvExecution::class, $request->request->get('id')));
                        $this->logger->warning('CV d’exécution réouvert', ['id' => $request->request->get('id'), 'utilisateur' => $utilisateur]);
                        $retour = 'logistique_cv_execution';
                    }
                    if ($request->isXmlHttpRequest()) return $this->json(['message' => 'Opération effectuée. Les listes de travail sont actualisées.']);
                    $this->addFlash('success', 'Opération effectuée : le CV quitte les listes de travail et reste dans l’historique.');
                    return $this->redirectToRoute($retour, [], 303);
                }

                if ($action === 'deblocage') {
                    $this->cvs->creerDeblocage((string) $request->request->get('numero'), $request->request->get('volume'), $this->trouver(Proprietaire::class, $request->request->get('proprietaire')), (string) $request->request->get('periode'));
                    $retour = 'logistique_cv_deblocage';
                } elseif ($action === 'execution') {
                    $this->cvs->creerExecution($this->trouver(CvDeblocage::class, $request->request->get('deblocage')), (string) $request->request->get('numero'), $request->request->get('volume'), (string) $request->request->get('periode'));
                    $retour = 'logistique_cv_execution';
                } elseif ($action === 'corriger_deblocage') {
                    $this->cvs->modifierDeblocage($this->trouver(CvDeblocage::class, $request->request->get('id')), $request->request->get('volume'), (string) $request->request->get('periode'), (string) $request->request->get('numero'));
                    $retour = 'logistique_cv_deblocage';
                } elseif ($action === 'corriger_execution') {
                    $this->cvs->modifierVolumeExecution($this->trouver(CvExecution::class, $request->request->get('id')), $request->request->get('volume'), (string) $request->request->get('periode'), (string) $request->request->get('numero'));
                    $retour = 'logistique_cv_execution';
                } elseif ($action === 'corriger_formule') {
                    $this->cvs->modifierFormule($this->trouver(FormuleExport::class, $request->request->get('id')), $request->request->get('volume'), (string) $request->request->get('numero'));
                    $retour = 'logistique_formules';
                } elseif ($action === 'formule') {
                    $fichier = $request->files->get('fichier');
                    if ($fichier instanceof UploadedFile && $fichier->getError() !== UPLOAD_ERR_NO_FILE) $nouveauFichier = $this->stockage->enregistrer($fichier);
                    $this->cvs->creerFormule($this->trouver(CvExecution::class, $request->request->get('execution')), (string) $request->request->get('numero'), $nouveauFichier);
                    $nouveauFichier = null;
                    $retour = 'logistique_formules';
                } elseif ($action === 'fichier_formule') {
                    $fichier = $request->files->get('fichier');
                    if (!$fichier instanceof UploadedFile || $fichier->getError() === UPLOAD_ERR_NO_FILE) throw new \InvalidArgumentException('Selectionnez le fichier de la formule.');
                    $formule = $this->trouver(FormuleExport::class, $request->request->get('formule'));
                    if ($formule->getDossier()?->isCloture()) throw new \InvalidArgumentException('Rouvrez le dossier avant de remplacer sa formule.');
                    $nouveauFichier = $this->stockage->enregistrer($fichier);
                    $ancien = $formule->getFichier();
                    $formule->setFichier($nouveauFichier['fichier'])->setNomOriginal($nouveauFichier['nom']);
                    $this->em->flush();
                    $nouveauFichier = null;
                    if ($ancien) $this->stockage->supprimer($ancien);
                    $retour = 'logistique_formules';
                } else {
                    throw new \InvalidArgumentException('Action inconnue.');
                }

                if ($request->isXmlHttpRequest()) return $this->json(['message' => 'Enregistrement effectué. Les soldes sont recalculés.']);
                $this->addFlash('success', 'Enregistrement effectué. Les soldes et consommations sont recalculés.');
            } catch (\Throwable $e) {
                if ($nouveauFichier) $this->stockage->supprimer($nouveauFichier['fichier']);
                $reference = bin2hex(random_bytes(6));
                $validation = $e instanceof \InvalidArgumentException;
                $message = $validation && trim($e->getMessage()) !== ''
                    ? $e->getMessage()
                    : 'Erreur technique pendant l’enregistrement. Reference : ' . $reference . '. Consultez le journal serveur pour cette reference ; votre saisie est conservee.';
                $this->logger->error('Echec enregistrement CV ou formule {reference}', ['reference' => $reference, 'exception' => $e]);
                if ($request->isXmlHttpRequest()) return $this->json(['message' => $message, 'code' => $validation ? 'VALIDATION_CV' : 'ERREUR_TECHNIQUE', 'reference' => $reference], $validation ? 422 : 500);
                $this->addFlash('danger', $message);
            }
            return $this->redirectToRoute($retour, [], 303);
        }

        $cvsFermes = $this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_DG');
        $montrerFermes = $cvsFermes && $request->query->getBoolean('fermes');
        $deblocages = $this->clotures->deblocagesVisibles($montrerFermes);
        $executions = $this->clotures->executionsVisibles($montrerFermes);
        $bilansDeb = [];
        $bilansExe = [];
        foreach ($deblocages as $d) $bilansDeb[(string) $d->getId()] = $this->cvs->bilanDeblocage($d);
        foreach ($executions as $e) $bilansExe[(string) $e->getId()] = $this->cvs->bilanExecution($e);
        $masquesDeb = count($this->em->getRepository(CvDeblocage::class)->findAll()) - count($deblocages);
        $masquesExe = count($this->em->getRepository(CvExecution::class)->findAll()) - count($executions);

        return $this->render('logistique/gestion/' . $page . '.html.twig', [
            'page' => $page,
            'deblocages' => $deblocages,
            'executions' => $executions,
            'bilansDeb' => $bilansDeb,
            'bilansExe' => $bilansExe,
            'cvsFermes' => $cvsFermes,
            'montrerFermes' => $montrerFermes,
            'masquesDeb' => $masquesDeb,
            'masquesExe' => $masquesExe,
            'deblocagesTous' => $this->clotures->deblocagesVisibles(true),
            'formules' => $this->em->getRepository(FormuleExport::class)->findBy([], ['numero' => 'ASC']),
            'proprietaires' => $this->em->getRepository(Proprietaire::class)->findBy([], ['denomination' => 'ASC']),
            'peut_supprimer' => $this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_DG'),
        ]);
    }

    #[Route('/logistique/enregistrement-dossier', name: 'enregistrement_embarquement', methods: ['GET','POST'])]
    public function nouveau(Request $request): Response { return $this->formulaire($request, null); }

    #[Route('/logistique/embarquements/{id}/gestion', name: 'logistique_dossier_gestion', methods: ['GET','POST'])]
    public function modifier(Request $request, string $id): Response { return $this->formulaire($request, $this->trouver(Dossier::class, $id)); }

    private function formulaire(Request $request, ?Dossier $dossier): Response
    {
        $this->autoriser(); $donnees=['campagne_id'=>(string)($this->campagnes->selection($request->getSession(),$this->getUser()?->getUserIdentifier())),'sous_campagne'=>''];
        if(!$dossier && $request->query->has('campagne')) { $choix=$this->campagnes->filtre($request->query->get('campagne'));if(\Symfony\Component\Uid\Uuid::isValid($choix)) $donnees['campagne_id']=$choix; }
        $tc=[]; $affectations=[];
        $suivi = $dossier ? $this->em->getRepository(SuiviEmbarquement::class)->findOneBy(['dossier'=>$dossier]) : null;
        if ($dossier) {
            $donnees = ['campagne_id'=>(string)($dossier->getCampagne()?->getId()??''),'sous_campagne'=>$dossier->getSousCampagne()??'','numero_ot'=>$dossier->getNumeroOt(), 'client'=>(string) $dossier->getClient()?->getId(), 'proprietaire'=>(string) $dossier->getProprietaire()?->getId(), 'produit'=>(string) $dossier->getProduit()?->getId(), 'navire'=>(string) $dossier->getCodeNavire()?->getId(), 'destination'=>(string) $dossier->getDestination()?->getId(), 'rapport_empotage'=>$suivi?->getRapportEmpotage(), 'contrat_africao'=>$suivi?->getContratAfricao(), 'port_destination'=>$suivi?->getPortDestination(), 'type_montant'=>$suivi?->getTypeMontant(), 'montant'=>$suivi?->getMontant(),'dus'=>$suivi?->getDus(),'autres_taxes'=>$suivi?->getAutresTaxes(),'date_obtention_bv'=>$suivi?->getDateObtentionBv()?->format('Y-m-d'),'date_peremption_bv'=>$suivi?->getDatePeremptionBv()?->format('Y-m-d')];
            foreach (['booking'=>'getBooking','port_embarquement'=>'getPortEmbarquement','numero_bl'=>'getNumeroBl'] as $cle=>$methode) $donnees[$cle]=$dossier->$methode();
            foreach (['banque_nantissement'=>'getBanqueNantissement','transitaire'=>'getTransitaire','compagnie_navigation'=>'getCompagnieNavigation'] as $cle=>$methode) $donnees[$cle]=(string) $dossier->$methode()?->getId();
            foreach (['date_ot'=>'getDateOt','date_bl'=>'getDateBl','date_empotage'=>'getDateEmpotage','date_relevage'=>'getDateRelevage','date_embarquement'=>'getDateEmbarquement','eta'=>'getEta','date_remise'=>'getRemiseDoc'] as $cle=>$methode) $donnees[$cle]=$dossier->$methode()?->format('Y-m-d');
            foreach ($suivi?->getCertificats() ?? [] as $cle=>$valeur) $donnees['cert_'.$cle]=$valeur;
            foreach ($suivi?->getTraitements() ?? [] as $cle=>$valeur) $donnees['options-'.$cle]=$valeur;
            $tc=$suivi?->getConteneurs() ?? [];
            $affectations = $suivi?->getFormulesPreparees() ?? [];
            if (!$affectations) foreach ($this->em->getRepository(FormuleExport::class)->findBy(['dossier'=>$dossier]) as $f) $affectations[]=['id'=>(string) $f->getId(), 'volume'=>$f->getUtilise()];
        }
        if ($request->isMethod('POST')) {
            // PHP vide POST et FILES si post_max_size est depasse : ce n'est pas un CSRF expire.
            $taille = (int) $request->server->get('CONTENT_LENGTH', 0);
            $limiteTexte = trim((string) ini_get('post_max_size'));
            $limite = (float) $limiteTexte;
            $unite = strtolower(substr($limiteTexte, -1));
            $limite *= match ($unite) { 'g' => 1073741824, 'm' => 1048576, 'k' => 1024, default => 1 };
            if ($limite > 0 && $taille > $limite) {
                $message = sprintf('Envoi trop volumineux : %.2f Mo envoyes ; limite totale PHP post_max_size = %s. Reduisez les fichiers ou faites augmenter cette limite sur le serveur.', $taille / 1048576, $limiteTexte);
                if ($request->isXmlHttpRequest()) return $this->json(['message'=>$message,'code'=>'ENVOI_TROP_VOLUMINEUX'], 413);
                throw new \Symfony\Component\HttpKernel\Exception\HttpException(413, $message);
            }
            if (!$this->isCsrfTokenValid('operations_logistiques', (string) $request->request->get('_token'))) {
                if ($request->isXmlHttpRequest()) return $this->json(['message'=>'Formulaire expire. Votre saisie est conservee ; le jeton doit etre renouvele.','code'=>'FORMULAIRE_EXPIRE'], 403);
                $this->jeton($request); // maintien de la protection pour un POST classique
            }
            $donnees=$request->request->all();
            unset($donnees['_instructions_fichier'],$donnees['_instructions_nom'],$donnees['_rapports_fichiers'],$donnees['_rapports_avant'],$donnees['_photos_avant'],$donnees['_rapport_fichier'],$donnees['_rapport_nom']);
            if(!$dossier && empty($donnees['campagne_id'])) $donnees['campagne_id']=$this->campagnes->selection($request->getSession(),$this->getUser()?->getUserIdentifier());
            $nouveauFichier=null; $nouvellesInstructions=null; $enregistrementValide=false; $photosAjoutees=[]; $photosRetirees=[]; $rapportsAjoutes=[]; $rapportsRetires=[];
            try {
                $nombreFichiers=0;$compter=function($v)use(&$compter,&$nombreFichiers){if(is_array($v))foreach($v as $f)$compter($f);elseif($v instanceof UploadedFile && $v->getError()!==UPLOAD_ERR_NO_FILE)++$nombreFichiers;};$compter($request->files->all());if($nombreFichiers>20)throw new \InvalidArgumentException('20 fichiers maximum par envoi, photos, rapports et instructions réunis.');
                $tc=json_decode((string) $request->request->get('conteneurs_json','[]'), true, 32, JSON_THROW_ON_ERROR);
                $affectations=$request->request->all('formules');
                if (!is_array($tc)) throw new \InvalidArgumentException('Conteneurs invalides.');
                $rapportsAvant=$suivi?->getRapportsFichiers() ?? [];$rapportsConserves=[];
                $retraits=$request->request->all('retirer_rapports');
                foreach($rapportsAvant as $rapport){if(in_array($rapport['fichier'],$retraits,true))$rapportsRetires[]=$rapport;else $rapportsConserves[]=$rapport;}
                $uploads=$request->files->get('rapport_fichier',[]);$uploads=is_array($uploads)?$uploads:[$uploads];
                foreach($uploads as $f)if(!$f instanceof UploadedFile)throw new \InvalidArgumentException('Rapport invalide.');
                $uploads=array_values(array_filter($uploads,static fn($f)=>$f->getError()!==UPLOAD_ERR_NO_FILE));
                if(count($uploads)>20)throw new \InvalidArgumentException('20 rapports maximum par envoi.');
                if(count($uploads)+count($rapportsConserves)>50)throw new \InvalidArgumentException('50 rapports maximum par dossier.');
                foreach($uploads as $f)$rapportsAjoutes[]=$this->stockage->enregistrer($f);
                $donnees['_rapports_avant']=$rapportsAvant;
                $donnees['_rapports_fichiers']=array_merge($rapportsConserves,$rapportsAjoutes);
                $instructions=$request->files->get('instructions');
                if ($request->request->getString('instructions_attendu','0') === '1' && (!$instructions instanceof UploadedFile || $instructions->getError() === UPLOAD_ERR_NO_FILE)) throw new \InvalidArgumentException('Instructions sélectionnées mais absentes de l’envoi : vérifier les limites PHP/LWS puis sélectionner de nouveau le fichier.');
                if ($instructions !== null && !$instructions instanceof UploadedFile) throw new \InvalidArgumentException('Instructions : un seul fichier est autorisé.');
                if ($instructions instanceof UploadedFile && $instructions->getError() !== UPLOAD_ERR_NO_FILE) {
                    $nouvellesInstructions=$this->stockage->enregistrer($instructions);
                    $donnees['_instructions_fichier']=$nouvellesInstructions['fichier'];$donnees['_instructions_nom']=$nouvellesInstructions['nom'];
                }
                $anciennesInstructions=$dossier?->getInstructionsFichier();
                $existantes=$suivi?->getPhotosEmpotage() ?? []; $donnees['_photos_avant']=$existantes;
                $retirer=$request->request->all('retirer_photos');
                $conservees=[];
                foreach ($existantes as $photo) { if (in_array($photo['fichier'],$retirer,true)) $photosRetirees[]=$photo; else $conservees[]=$photo; }
                $photosHistoriques=$dossier?$this->em->getRepository(\App\Entity\Logistique\PhotosDocs::class)->count(['code_dossier'=>$dossier]):0;
                \App\Service\Logistique\PhotosEmpotage::verifierLimites(count($request->files->all('photos_empotage')),count($conservees)+$photosHistoriques);
                $photosAjoutees=$this->photos->ajouter($request->files->all('photos_empotage'),$conservees);
                $donnees['_photos_empotage']=array_merge($conservees,$photosAjoutees);
                $ancien=$suivi?->getFichierRapport();
                $enregistre=$this->enregistrement->enregistrer($donnees, $tc, $affectations, (string) $this->getUser()->getUserIdentifier(), $dossier);
                $enregistrementValide=true;
                if ($nouvellesInstructions && $anciennesInstructions) $this->stockage->supprimer($anciennesInstructions);
                foreach($rapportsRetires as $rapport)$this->stockage->supprimer($rapport['fichier']);
                foreach ($photosRetirees as $photo) $this->photos->supprimer($photo['fichier']);
                if ($request->isXmlHttpRequest()) return $this->json(['message'=>'Dossier enregistré.','redirection'=>$this->generateUrl('logistique_suivi_documents',['id'=>$enregistre->getId()])]);
                $this->addFlash('success', 'Dossier enregistre : conteneurs, consommation des CV/formules et suivi documentaire.');
                return $this->redirectToRoute('logistique_suivi_documents', ['id'=>$enregistre->getId()]);
            } catch (\Throwable $e) {
                // Ne jamais effacer les fichiers validés si une erreur survient après commit.
                if ($enregistrementValide) { $this->logger->error('Dossier validé, erreur après enregistrement',['exception'=>$e]);throw $e; }
                if ($nouvellesInstructions) $this->stockage->supprimer($nouvellesInstructions['fichier']);
                unset($donnees['_instructions_fichier'],$donnees['_instructions_nom'],$donnees['_rapports_fichiers'],$donnees['_rapports_avant'],$donnees['_photos_avant'],$donnees['_rapport_fichier'],$donnees['_rapport_nom']);
                if ($nouveauFichier) $this->stockage->supprimer($nouveauFichier['fichier']);
                foreach($rapportsAjoutes as $rapport)$this->stockage->supprimer($rapport['fichier']);
                unset($donnees['_rapports_fichiers'],$donnees['_rapports_avant'],$donnees['_photos_avant']);
                foreach ($photosAjoutees as $photo) $this->photos->supprimer($photo['fichier']);
                unset($donnees['_photos_empotage']);
                // La transaction a deja ete annulee : on redirige pour repartir d'un EM propre.
                $request->getSession()->set('logistique_saisie', ['donnees'=>$donnees, 'tc'=>$tc, 'affectations'=>$affectations]);
                if ($request->isXmlHttpRequest()) return $this->json(['message'=>$e->getMessage()],422);
                $this->addFlash('danger', $e->getMessage());
                return $dossier ? $this->redirectToRoute('logistique_dossier_gestion',['id'=>$dossier->getId()]) : $this->redirectToRoute('enregistrement_embarquement');
            }
        }
        if ($request->getSession()->has('logistique_saisie')) {
            $s=$request->getSession()->remove('logistique_saisie');
            $donnees=$s['donnees']; $tc=$s['tc']; $affectations=$s['affectations'];
            unset($donnees['_rapport_fichier'],$donnees['_rapport_nom'],$donnees['_instructions_fichier'],$donnees['_instructions_nom']);
        }
        $formules=$this->clotures->formulesDisponibles(); $disponibles=[];
        foreach ($formules as $f) {
            if ($f->getDossier()) { if ($dossier && (string) $f->getDossier()->getId()===(string) $dossier->getId()) $disponibles[]=$f; continue; }
            if ($f->getExecution() && $this->cvs->bilanExecution($f->getExecution())['restant']>0) $disponibles[]=$f;
        }
        $idsReserves=[]; foreach ($suivi?->getConteneurs() ?? [] as $ct) foreach ($ct['lots'] ?? [] as $l) $idsReserves[]=$l['id'];
        $qbLots=$this->em->getRepository(Lot::class)->createQueryBuilder('l')->leftJoin('l.code_produit','p')->addSelect('p');
        $restrictionOt = $dossier !== null && $this->transfertsOption->restrictionOtActive();
        if ($restrictionOt) {
            $idsVisibles = array_values(array_unique(array_merge($idsReserves, $this->transfertsOption->idsLotsFichesValidees($dossier))));
            if ($idsVisibles) $qbLots->where('l.id IN (:idsVisibles)')->setParameter('idsVisibles',array_map(static fn($id)=>Uuid::fromString($id),$idsVisibles));
            else $qbLots->where('1 = 0');
        } else {
            $qbLots->where('COALESCE(l.poids_net_dispo,l.pn_th,0) > 0');
            if ($idsReserves) $qbLots->orWhere('l.id IN (:ids)')->setParameter('ids',array_map(static fn($id)=>Uuid::fromString($id),array_unique($idsReserves)));
        }
        $lots=$qbLots->orderBy('l.numero_lot','ASC')->getQuery()->getResult(); $lotsDonnees=[];
        foreach ($lots as $lot) {
            $unitaire = CalculEmballages::poidsUnitaire($lot);
            $initial = $lot->getNbSacs() > 0 ? (int) round($lot->getNbSacs()) : ($unitaire > 0 ? (int) round(($lot->getPnTh() ?? 0) / $unitaire) : 0);
            $dispo = $lot->getPoidsNetDispo() ?? $lot->getPnTh() ?? 0;
            $lotsDonnees[] = ['id'=>(string) $lot->getId(), 'numero'=>$lot->getNumeroLot(), 'produit'=>(string) $lot->getCodeProduit()?->getId(), 'proprietaire'=>(string)$lot->getCodeProprio()?->getId(), 'pn'=>$dispo, 'pnReference'=>$lot->getPnTh() ?? 0, 'colisReference'=>$initial, 'poidsNetEmballage'=>$unitaire, 'pb'=>$lot->getPbTht() ?? 0, 'colis'=>$lot->getSacsRestants() ?? ($unitaire > 0 ? (int) round($dispo / $unitaire) : 0)];
        }
        $produits=$this->em->getRepository(Produit::class)->findBy([],['libelle'=>'ASC']);$produitsBv=[];
        foreach($produits as $p)if(\App\Service\Logistique\ValeursTaxesV115::bvApplicable($p->getCodeProprio(),$p))$produitsBv[]=(string)$p->getId();
        return $this->render('logistique/embarquement/index.html.twig', [
            'campagnes'=>$this->campagnes->catalogue(), 'campagneCourante'=>$this->campagnes->enCours(),
            'dossier'=>$dossier,'suivi'=>$suivi,'donnees'=>$donnees,'conteneurs'=>$tc,'affectations'=>$affectations,'lotsDonnees'=>$lotsDonnees,
            'reservationsOriginales'=>$suivi?->getConteneurs() ?? [],
            'destinations'=>$this->em->getRepository(Destination::class)->findBy([],['denomination'=>'ASC']),
            'proprietaires'=>$this->em->getRepository(Proprietaire::class)->findBy([],['denomination'=>'ASC']),
            'produits'=>$produits,'produitsBv'=>$produitsBv,
            'clients'=>$this->em->getRepository(Client::class)->findBy([],['nom_client'=>'ASC']),
            'navires'=>$this->em->getRepository(Navire::class)->findBy([],['nom'=>'ASC']),
            'banques'=>$this->em->getRepository(Banque::class)->findBy([],['libelle'=>'ASC']),
            'transitaires'=>$this->em->getRepository(Transitaire::class)->findBy([],['libelle'=>'ASC']),
            'compagnies'=>$this->em->getRepository(CompagnieNavigation::class)->findBy([],['libelle'=>'ASC']),
            'formules'=>$disponibles,'statuts'=>DocumentsExport::STATUTS,
            'restrictionOtActif'=>$restrictionOt,
        ]);
    }

    #[Route('/logistique/documents/attendus', name: 'logistique_documents_attendus', methods: ['GET'])]
    public function attendus(Request $request): JsonResponse
    {
        $this->autoriser();
        $produit=$this->trouver(Produit::class,$request->query->get('produit'));
        $client=$this->trouver(Client::class,$request->query->get('client'));
        $liste=$this->documents->liste($produit,$client);
        $dossierId=(string) $request->query->get('dossier','');
        if ($dossierId !== '') {
            $dossier=$this->trouver(Dossier::class,$dossierId);
            if ((string) $dossier->getProduit()?->getId() !== (string) $produit->getId() || (string) $dossier->getClient()?->getId() !== (string) $client->getId()) throw $this->createAccessDeniedException('Produit/client differents de ceux du dossier.');
            $pieces=$this->em->getRepository(DocsDossier::class)->findBy(['code_dossier'=>$dossier],['libelle'=>'ASC']);
            if ($pieces) {
                $documents=[];
                foreach ($pieces as $doc) {
                    $fichier=$doc->getFilename();
                    $documents[]=['id'=>(string) $doc->getId(),'libelle'=>$doc->getLibelle(),
                        'statut'=>DocumentsExport::STATUTS[$doc->getStatut()] ?? $doc->getStatut(),
                        'fichier'=>$fichier ? ($doc->getNomOriginal() ?: basename($fichier)) : null,
                        'visualiser'=>$fichier ? $this->generateUrl('logistique_fichier_document',['id'=>$doc->getId(),'visualiser'=>1]) : null,
                        'telecharger'=>$fichier ? $this->generateUrl('logistique_fichier_document',['id'=>$doc->getId()]) : null];
                }
                return $this->json(['documents'=>$documents,'personnalise'=>$liste['personnalise'],'dossier'=>true,'suivi'=>$this->generateUrl('logistique_suivi_documents',['id'=>$dossier->getId()])]);
            }
        }
        return $this->json(['documents'=>$liste['documents'],'personnalise'=>$liste['personnalise'],'dossier'=>false]);
    }

    #[Route('/logistique/modeles-documentaires', name: 'logistique_modeles_documents', methods: ['GET','POST'])]
    public function modeles(Request $request): Response
    {
        $this->autoriser();
        if ($request->isMethod('POST')) {
            $this->jeton($request);
            try {
                $produit=$this->trouver(Produit::class,$request->request->get('produit'));
                $client=$request->request->get('client') ? $this->trouver(Client::class,$request->request->get('client')) : null;
                $ids=array_unique($request->request->all('documents'));
                if ($ids===[]) throw new \InvalidArgumentException('Selectionnez au moins un document.');
                $types=[]; foreach ($ids as $id) $types[]=$this->trouver(DocType::class,$id);
                $this->em->wrapInTransaction(function () use ($produit,$client,$types): void {
                    $modele=$this->em->getRepository(ModeleDoc::class)->findOneBy(['code_produit'=>$produit,'code_client'=>$client]);
                    $modele ??= new ModeleDoc();
                    foreach ($modele->getDetailsModeleDocs()->toArray() as $detail) { $modele->removeDetailsModeleDoc($detail); $this->em->remove($detail); }
                    $modele->setCodeProduit($produit)->setCodeClient($client)->setStandard($client===null)->setNomModele(mb_substr($produit->getLibelle().' / '.($client?->getNomClient() ?? 'Standard'),0,100));
                    $this->em->persist($modele);
                    foreach ($types as $type) { $detail=(new DetailsModeleDoc())->setCodeDoc($type); $modele->addDetailsModeleDoc($detail); $this->em->persist($detail); }
                    $this->em->flush();
                });
                if ($request->isXmlHttpRequest()) return $this->json(['message'=>'Modèle enregistré.']);
                $this->addFlash('success','Modele enregistre. Les dossiers existants conservent leur liste et leurs fichiers.');
            } catch (\Throwable $e) { if ($request->isXmlHttpRequest()) return $this->json(['message'=>$e->getMessage()],422); $this->addFlash('danger',$e->getMessage()); }
            return $this->redirectToRoute('logistique_modeles_documents');
        }
        return $this->render('logistique/gestion/modeles.html.twig',[
            'produits'=>$this->em->getRepository(Produit::class)->findBy([],['libelle'=>'ASC']),
            'clients'=>$this->em->getRepository(Client::class)->findBy([],['nom_client'=>'ASC']),
            'types'=>$this->em->getRepository(DocType::class)->findBy([],['libelle'=>'ASC']),
            'modeles'=>$this->em->getRepository(ModeleDoc::class)->findBy([],['nom_modele'=>'ASC']),
        ]);
    }

    #[Route('/logistique/embarquements/{id}/suivi-documentaire', name: 'logistique_suivi_documents', methods: ['GET','POST'])]
    public function suivi(Request $request, string $id): Response
    {
        $this->autoriser(); $dossier=$this->trouver(Dossier::class,$id);
        if ($request->isMethod('POST')) {
            $this->jeton($request);
            if (in_array($request->request->getString('action'), ['masse', 'retirer'], true)) {
                try {
                    if ($request->request->getString('action') === 'retirer') {
                        if ($request->request->getString('confirmer') !== 'oui') throw new \InvalidArgumentException('Confirmer le retrait de cette ligne documentaire.');
                        $this->suiviGroupe->retirer($dossier, $request->request->getString('document'), (string)$this->getUser()->getUserIdentifier());
                        $message = 'Ligne documentaire retirée du dossier. L’avancement a été recalculé.';
                    } else {
                        $nombre = $this->suiviGroupe->enregistrer($dossier, $request->request->all('selection'), $request->request->all('lignes'), $request->files->all('fichiers'), (string)$this->getUser()->getUserIdentifier());
                        $message = $nombre.' ligne(s) documentaire(s) enregistrée(s) en masse. L’avancement a été recalculé.';
                    }
                    $avancement = $this->indicateurs->pourDossiers([$dossier])[(string)$dossier->getId()];
                    if ($request->isXmlHttpRequest()) return $this->json(['message'=>$message,'avancement'=>$avancement]);
                    $this->addFlash('success',$message);
                } catch (\Throwable $e) {
                    $this->logger->error('Suivi documentaire V77 refusé',['dossier'=>$id,'exception'=>$e]);
                    $message = $e instanceof \InvalidArgumentException ? $e->getMessage() : 'Le traitement documentaire n’a pas pu être confirmé. Actualiser le dossier et consulter le journal de production avant de relancer.';
                    if ($request->isXmlHttpRequest()) return $this->json(['message'=>$message],422);
                    $this->addFlash('danger',$message);
                }
                return $this->redirectToRoute('logistique_suivi_documents',['id'=>$id]);
            }
            $nouveau=null; $ancien=null;
            try {
                $this->em->wrapInTransaction(function () use ($request,$id,$dossier,&$nouveau,&$ancien): void {
                    $this->em->refresh($dossier, LockMode::PESSIMISTIC_WRITE);
                    if ($dossier->isCloture()) throw new \InvalidArgumentException('Dossier clôturé : seul l’administrateur peut le réouvrir avant toute modification du suivi.');
                    $action=(string) $request->request->get('action');
                    if ($action==='initialiser') { $this->documents->initialiser($dossier); return; }
                    if ($action==='ajouter') { $this->documents->ajouter($dossier,(string) $request->request->get('libelle')); return; }
                    $doc=$this->trouver(DocsDossier::class,$request->request->get('document'));
                    $this->em->refresh($doc, LockMode::PESSIMISTIC_WRITE);
                    if ((string) $doc->getCodeDossier()?->getId()!==$id) throw $this->createAccessDeniedException('Document et dossier differents.');
                    if ($action==='upload') {
                        $f=$request->files->get('fichier');
                        if (!$f instanceof UploadedFile || $f->getError()===UPLOAD_ERR_NO_FILE) throw new \InvalidArgumentException('Selectionnez un fichier pour ce document.');
                        $nouveau=$this->stockage->enregistrer($f); $ancien=$doc->getFilename();
                        $doc->setFilename($nouveau['fichier'])->setNomOriginal($nouveau['nom'])->setStatut('POUR_APPROBATION')->setTransmisLe(null)->setTransmisPar(null);
                    } elseif ($action==='statut') {
                        $s=(string) $request->request->get('statut');
                        if (!isset(DocumentsExport::STATUTS[$s])) throw new \InvalidArgumentException('Statut invalide.');
                        if ($s==='APPROUVE' && !$doc->getFilename()) throw new \InvalidArgumentException('Chargez le document avant de l’approuver.');
                        if ($doc->getTransmisLe()) throw new \InvalidArgumentException('Un document deja transmis ne peut pas etre requalifie sans charger une nouvelle version.');
                        $doc->setStatut($s);
                    } elseif ($action==='transmettre') {
                        if (!$doc->getFilename() || $doc->getStatut()!=='APPROUVE') throw new \InvalidArgumentException('Le document doit etre charge et approuve avant la transmission.');
                        $doc->setTransmisLe(new \DateTimeImmutable())->setTransmisPar(mb_substr((string) $this->getUser()->getUserIdentifier(),0,180));
                    } else throw new \InvalidArgumentException('Action inconnue.');
                });
                if ($nouveau && $ancien && $this->stockage->chemin($ancien)) $this->stockage->supprimer($ancien);
                if ($request->isXmlHttpRequest()) return $this->json(['message'=>'Suivi documentaire mis à jour.']);
                $this->addFlash('success','Suivi documentaire mis a jour.');
            } catch (\Throwable $e) { if ($nouveau) $this->stockage->supprimer($nouveau['fichier']); if ($request->isXmlHttpRequest()) return $this->json(['message'=>$e->getMessage()],422); $this->addFlash('danger',$e->getMessage()); }
            return $this->redirectToRoute('logistique_suivi_documents',['id'=>$id]);
        }
        return $this->render('logistique/gestion/suivi.html.twig',[
            'dossier'=>$dossier, 'documents'=>$this->em->getRepository(DocsDossier::class)->findBy(['code_dossier'=>$dossier],['libelle'=>'ASC']),
            'suivi'=>$this->em->getRepository(SuiviEmbarquement::class)->findOneBy(['dossier'=>$dossier]), 'statuts'=>DocumentsExport::STATUTS,
            'avancement'=>$this->indicateurs->pourDossiers([$dossier])[(string)$dossier->getId()],
        ]);
    }

    #[Route('/logistique/fichier/document/{id}', name: 'logistique_fichier_document', methods: ['GET'])]
    public function document(string $id, Request $request): BinaryFileResponse
    {
        $this->autoriser(); $doc=$this->trouver(DocsDossier::class,$id);
        if (!$doc->getCodeDossier()) throw $this->createNotFoundException('Document retiré du dossier.');
        $p=$this->stockage->chemin($doc->getFilename());
        if (!$p && $doc->getFilename() && basename($doc->getFilename())===$doc->getFilename()) {
            $racine=realpath((string) $this->getParameter('dossier_docs_directory'));
            $candidat=$racine ? realpath($racine.'/'.$doc->getFilename()) : false;
            if ($candidat && str_starts_with($candidat,$racine.DIRECTORY_SEPARATOR) && is_file($candidat)) $p=$candidat;
        }
        if (!$p) throw $this->createNotFoundException('Fichier indisponible.');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($p) ?: 'application/octet-stream';
        $inline=$request->query->getBoolean('visualiser') && in_array($mime,['application/pdf','image/jpeg','image/png','image/webp'],true);
        $reponse=$this->file($p,$doc->getNomOriginal() ?? basename($p),$inline ? 'inline' : 'attachment');
        $reponse->headers->set('Content-Type',$mime);
        $reponse->headers->set('X-Content-Type-Options','nosniff');
        $reponse->headers->set('Cache-Control','private, no-store');
        if ($inline) $reponse->headers->set('Content-Security-Policy',"default-src 'none'; frame-ancestors 'self'");
        return $reponse;
    }

    #[Route('/logistique/fichier/formule/{id}', name: 'logistique_fichier_formule', methods: ['GET'])]
    public function fichierFormule(string $id): BinaryFileResponse
    {
        $this->autoriser(); $f=$this->trouver(FormuleExport::class,$id); $p=$this->stockage->chemin($f->getFichier());
        if (!$p) throw $this->createNotFoundException('Fichier indisponible.');
        return $this->file($p,$f->getNomOriginal() ?? basename($p));
    }

    #[Route('/logistique/fichier/instructions/{id}', name: 'logistique_fichier_instructions', methods: ['GET'])]
    public function instructions(string $id): BinaryFileResponse
    {
        $this->autoriser();$dossier=$this->trouver(Dossier::class,$id);
        $chemin=$this->stockage->chemin($dossier->getInstructionsFichier());
        if (!$chemin) throw $this->createNotFoundException('Instructions indisponibles.');
        $response=$this->file($chemin,$dossier->getInstructionsNom() ?? basename($chemin),'attachment');
        $response->headers->set('X-Content-Type-Options','nosniff');
        $response->headers->set('Cache-Control','private, no-store');
        return $response;
    }

    #[Route('/logistique/fichier/rapport/{id}', name: 'logistique_fichier_rapport', methods: ['GET'])]
    public function rapport(string $id,Request $request): BinaryFileResponse
    {
        $this->autoriser(); $d=$this->trouver(Dossier::class,$id); $s=$this->em->getRepository(SuiviEmbarquement::class)->findOneBy(['dossier'=>$d]); $rapport=($s?->getRapportsFichiers() ?? [])[$request->query->getInt('index',0)] ?? null; $p=$this->stockage->chemin($rapport['fichier']??null);
        if (!$p) throw $this->createNotFoundException('Rapport indisponible.');
        $response=$this->file($p,$rapport['nom'] ?? basename($p),'attachment');$response->headers->set('Cache-Control','private, no-store');$response->headers->set('X-Content-Type-Options','nosniff');return $response;
    }
}
