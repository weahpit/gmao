<?php

namespace App\Controller\Reunion;

use App\Entity\Reunion\ParticipantReunion;
use App\Entity\Reunion\Reunion;
use App\Repository\Reunion\ParticipantReunionRepository;
use App\Repository\Reunion\ReunionRepository;
use App\Service\Reunion\EnvoiCompteRenduReunion;
use App\Service\Reunion\QrCodeReunion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Gestion des reunions par l'administrateur (session ouverte).
 *
 *  - /admin/reunions                      : liste + creation + lien public
 *  - /admin/reunions/{id}                 : detail, participants, compte rendu, cloture
 *  - /admin/reunions/{id}/compte-rendu    : chargement du PDF
 *  - /admin/reunions/{id}/cloturer        : cloture
 *  - /admin/reunions/{id}/liste-presence  : export CSV des presences
 *  - /admin/reunions/{id}/compte-rendu/envoyer : envoi du CR par email aux participants
 *  - /admin/reunions/{id}/supprimer       : suppression definitive (CR, signatures, presences)
 */
#[Route('/admin/reunions')]
#[IsGranted(new \Symfony\Component\ExpressionLanguage\Expression("is_granted('ROLE_ADMIN') or is_granted('ROLE_RESP_AQ')"))]
final class AdminReunionController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private \App\Service\Reunion\RubriquesReunionV101 $rubriques,
        private \App\Service\Documents\OptimiseurDocuments $optimiseurDocuments,
        #[Autowire('%reunion_comptes_rendus%')] private string $dossierComptesRendus,
        #[Autowire('%reunion_signatures%')] private string $dossierSignatures,
    ) {}

    private function qrDe(?Reunion $reunion, int $taille = 500): ?string
    {
        if (!$reunion) {
            return null;
        }

        return (new QrCodeReunion())->dataUri(
            $this->generateUrl('app_presence_reunion', ['jeton' => $reunion->getJeton()], UrlGeneratorInterface::ABSOLUTE_URL),
            $taille
        );
    }

    #[Route('', name: 'app_admin_reunions', methods: ['GET', 'POST'])]
    public function index(Request $request, ReunionRepository $repo, \Psr\Log\LoggerInterface $logger): Response
    {
        $this->rubriques->autoriser(null,false);
        $erreurs = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('reunion_creation', (string) $request->request->get('_token'))) {
                $this->addFlash('danger', 'Session expiree, merci de reessayer.');

                return $this->redirectToRoute('app_admin_reunions');
            }

            $titre     = trim((string) $request->request->get('titre', ''));
            $objet     = trim((string) $request->request->get('objet', ''));
            $lieu      = trim((string) $request->request->get('lieu', ''));
            $dateDebut = trim((string) $request->request->get('date_debut', ''));
            $dateFin   = trim((string) $request->request->get('date_fin', ''));

            if(mb_strlen($titre)>180||mb_strlen($lieu)>150||mb_strlen($objet)>10000)$erreurs[]='Titre : 180 caractères ; lieu : 150 caractères ; objet : 10 000 caractères maximum.';
            if ($titre === '') {
                $erreurs[] = 'Le titre de la reunion est obligatoire.';
            }
            if ($dateDebut === '') {
                $erreurs[] = 'La date et l\'heure de debut sont obligatoires.';
            }

            if ($erreurs === []) {
                try {
                    $reunion = (new Reunion())
                        ->setTitre($titre)
                        ->setObjet($objet !== '' ? $objet : null)
                        ->setLieu($lieu !== '' ? $lieu : null)
                        ->setDateDebut(\App\Service\Reunion\CreationReunionV106::date($dateDebut))
                        ->setStatut(Reunion::STATUT_EN_ATTENTE);

                    if ($dateFin !== '') {
                        $fin=\App\Service\Reunion\CreationReunionV106::date($dateFin);if($fin<$reunion->getDateDebut())throw new \DomainException('La date de fin doit suivre le début.');$reunion->setDateFin($fin);
                    }

                    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
                    $essais=0;
                    do {
                        if (++$essais>100) throw new \RuntimeException('Impossible de générer un code disponible.');
                        $code = ''; for ($i=0; $i<4; ++$i) $code .= $alphabet[random_int(0,35)];
                    } while ($repo->findOneBy(['codeAcces'=>$code]));
                    $reunion->setCodeAcces($code);
                    if(!$this->rubriques->installe())throw new \DomainException('Appliquez la migration V101 avant de créer une réunion.');
                    $conn=$this->em->getConnection();$conn->beginTransaction();
                    $this->em->persist($reunion);
                    $this->em->flush();
                    $nombre=$this->rubriques->inviter($reunion);

                    $this->em->flush();$conn->commit();

                    $this->addFlash('success', 'Réunion enregistrée : inscriptions fermées.');
                    $this->addFlash($nombre>0?'success':'warning',$nombre>0?$nombre.' invitation(s) personnelle(s) programmée(s).':'Aucun destinataire actif : réunion conservée. Configurez Envoi Invitation Réunion puis cliquez sur Programmer les invitations dans son détail.');

                    return $this->redirectToRoute('app_admin_reunions_detail', ['id' => $reunion->getId()]);
                } catch (\Throwable $e) {
                    $db=$this->em->getConnection();if($db->isTransactionActive())$db->rollBack();if($this->em->isOpen())$this->em->clear();
                    $logger->error('Création réunion refusée', ['exception'=>$e]);
                    if(!$this->em->isOpen()){$this->addFlash('danger','Création non validée : vérifiez les migrations et les dates.');return $this->redirectToRoute('app_admin_reunions');}
                    $erreurs[] = $e instanceof \DomainException ? $e->getMessage() : 'Création refusée : vérifiez les dates et les migrations. Consultez le journal serveur pour le détail.';
                }
            }
        }

        $active = $repo->findActive();

        return $this->render('reunion/admin_index.html.twig', [
            'reunions'      => $repo->findToutes(),
            'erreurs'       => $erreurs,
            'statuts'       => Reunion::STATUTS,
            'reunionActive' => $active,
            'qrImage'       => $this->qrDe($active, 500),
            'saisie'=>$request->isMethod('POST')?$request->request->all():[],
        ]);
    }

    #[Route('/{id}', name: 'app_admin_reunions_detail', methods: ['GET'])]
    public function detail(
        string $id,
        ReunionRepository $repo,
        ParticipantReunionRepository $participants,
        EnvoiCompteRenduReunion $envoiCompteRendu,
        \App\Service\Reunion\CompteRenduGenereV106 $crGenere,
    ): Response
    {
        $reunion = $repo->find($id);
        if (!$reunion) {
            throw $this->createNotFoundException('Reunion introuvable.');
        }
        $this->rubriques->autoriser($reunion,false);

        $lienRelatif = $this->generateUrl('app_presence_reunion', ['jeton' => $reunion->getJeton()]);

        return $this->render('reunion/admin_detail.html.twig', [
            'reunion'      => $reunion,
            'qrImage'      => $reunion->isOuverte() ? $this->qrDe($reunion, 400) : null,
            'participants' => $participants->findParReunion($reunion),
            'destinatairesCompteRendu' => $envoiCompteRendu->destinataires($reunion),
            'dossierComptesRendus' => $this->dossierComptesRendus,
            'statuts'      => Reunion::STATUTS,
            'lienPublic'   => $lienRelatif,
            'invitationsRubriques'=>$this->rubriques->invitations($reunion),
            'crGenere'=>$crGenere->informations($reunion),'crGenereInstalle'=>$crGenere->installe(),
        ]);
    }

    /** Ouverture / suspension des inscriptions. */
    #[Route('/{id}/statut/{statut}', name: 'app_admin_reunions_statut', methods: ['POST'])]
    public function changerStatut(string $id, string $statut, Request $request, ReunionRepository $repo,\Psr\Log\LoggerInterface $logger): Response
    {
        $reunion = $repo->find($id);
        if (!$reunion) {
            throw $this->createNotFoundException('Reunion introuvable.');
        }
        $this->rubriques->autoriser($reunion,true,true);

        if (!$this->isCsrfTokenValid('reunion_statut_' . $reunion->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Session expiree, merci de reessayer.');

            return $this->redirectToRoute('app_admin_reunions_detail', ['id' => $reunion->getId()]);
        }

        if (!array_key_exists($statut, Reunion::STATUTS)) {
            $this->addFlash('danger', 'Statut inconnu.');

            return $this->redirectToRoute('app_admin_reunions_detail', ['id' => $reunion->getId()]);
        }

        try{$this->rubriques->transition($reunion,$statut);}
        catch(\DomainException $e){$this->addFlash('danger',$e->getMessage());return $this->redirectToRoute('app_admin_reunions_detail',['id'=>$id],303);}
        catch(\Symfony\Component\Security\Core\Exception\AccessDeniedException $e){throw $e;}
        catch(\Throwable $e){$logger->error('Changement de statut réunion refusé',['reunion'=>$id,'statut'=>$statut,'exception'=>$e]);$this->addFlash('danger','Les inscriptions n’ont pas été modifiées. Vérifiez les migrations Réunions et le journal serveur. Rechargez le détail puis réessayez.');return $this->redirectToRoute('app_admin_reunions_detail',['id'=>$id],303);}

        $this->addFlash('success', $statut==='ouverte'?'Inscriptions ouvertes. Le lien et le QR code sont disponibles ; les rubriques des participants sont désormais verrouillées.':'Statut mis à jour : '.Reunion::STATUTS[$statut].'.');

        return $this->redirectToRoute('app_admin_reunions_detail', ['id' => $reunion->getId()]);
    }

    /** Cloture definitive de la reunion. */
    #[Route('/{id}/cloturer', name: 'app_admin_reunions_cloturer', methods: ['POST'])]
    public function cloturer(string $id, Request $request, ReunionRepository $repo): Response
    {
        $reunion = $repo->find($id);
        if (!$reunion) {
            throw $this->createNotFoundException('Reunion introuvable.');
        }
        $this->rubriques->autoriser($reunion,true,true);

        if (!$this->isCsrfTokenValid('reunion_cloture_' . $reunion->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Session expiree, merci de reessayer.');

            return $this->redirectToRoute('app_admin_reunions_detail', ['id' => $reunion->getId()]);
        }

        try{$this->rubriques->transition($reunion,Reunion::STATUT_CLOTUREE);}catch(\DomainException $e){$this->addFlash('danger',$e->getMessage());return $this->redirectToRoute('app_admin_reunions_detail',['id'=>$id]);}

        $this->addFlash('success', 'Reunion cloturee. Les participants peuvent consulter le compte rendu publie.');

        return $this->redirectToRoute('app_admin_reunions_detail', ['id' => $reunion->getId()]);
    }

    /** Chargement du compte rendu PDF + choix de publication aux participants. */
    #[Route('/{id}/compte-rendu', name: 'app_admin_reunions_cr', methods: ['POST'])]
    public function uploadCompteRendu(string $id, Request $request, ReunionRepository $repo): Response
    {
        $reunion = $repo->find($id);
        if (!$reunion) {
            throw $this->createNotFoundException('Reunion introuvable.');
        }
        $this->rubriques->autoriser($reunion,true);
        $mutationDb=$this->em->getConnection();$mutationDb->beginTransaction();
        try {
        $this->em->refresh($reunion,\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);$this->rubriques->autoriser($reunion,true);

        $retour = $this->redirectToRoute('app_admin_reunions_detail', ['id' => $reunion->getId()]);

        if (!$this->isCsrfTokenValid('reunion_cr_' . $reunion->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Session expiree, merci de reessayer.');

            return $retour;
        }

        /** @var UploadedFile|null $fichier */
        $fichier = $request->files->get('compte_rendu');
        if (!$fichier) {
            $this->addFlash('danger', 'Aucun fichier recu.');

            return $retour;
        }

        if (strtolower((string) pathinfo($fichier->getClientOriginalName(), PATHINFO_EXTENSION)) !== 'pdf') {
            $this->addFlash('danger', 'Le compte rendu doit etre un fichier PDF.');

            return $retour;
        }

        if ((int) $fichier->getSize() > 15 * 1024 * 1024) {
            $this->addFlash('danger', 'Le fichier depasse 15 Mo.');

            return $retour;
        }

        $dossier = $this->getParameter('kernel.project_dir') . '/public/' . $this->dossierComptesRendus;
        if (!is_dir($dossier)) {
            @mkdir($dossier, 0775, true);
        }

        // Remplace l'ancien fichier le cas echeant.
        if ($reunion->getCompteRendu()) {
            $ancien = $dossier . $reunion->getCompteRendu();
            if (is_file($ancien)) {
                @unlink($ancien);
            }
        }

        $nom = 'cr_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $fichier->move($dossier, $nom);
        $this->optimiseurDocuments->optimiser($dossier . $nom);

        $reunion->setCompteRendu($nom)
            ->setCompteRenduNomOriginal($fichier->getClientOriginalName())
            ->setCompteRenduAjouteLe(new \DateTimeImmutable())
            ->setCompteRenduPublie((bool) $request->request->get('publier'));

        $this->em->flush();

        $this->addFlash('success', 'Compte rendu enregistre' . ($reunion->isCompteRenduPublie() ? ' et publie aux participants.' : ' (non publie).'));

        return $retour;
    
        }catch(\Throwable $e){if($mutationDb->isTransactionActive())$mutationDb->rollBack();throw $e;}finally{if($mutationDb->isTransactionActive())$mutationDb->commit();}
    }

    /** Le compte rendu est-il visible par les participants ? */
    #[Route('/{id}/compte-rendu/publier', name: 'app_admin_reunions_cr_publier', methods: ['POST'])]
    public function publierCompteRendu(string $id, Request $request, ReunionRepository $repo): Response
    {
        $reunion = $repo->find($id);
        if (!$reunion) {
            throw $this->createNotFoundException('Reunion introuvable.');
        }
        $this->rubriques->autoriser($reunion,true);
        $mutationDb=$this->em->getConnection();$mutationDb->beginTransaction();
        try {
        $this->em->refresh($reunion,\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);$this->rubriques->autoriser($reunion,true);

        if (!$this->isCsrfTokenValid('reunion_cr_pub_' . $reunion->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Session expiree, merci de reessayer.');

            return $this->redirectToRoute('app_admin_reunions_detail', ['id' => $reunion->getId()]);
        }

        $reunion->setCompteRenduPublie(!$reunion->isCompteRenduPublie());
        $this->em->flush();

        $this->addFlash('success', $reunion->isCompteRenduPublie()
            ? 'Compte rendu visible par les participants.'
            : 'Compte rendu retire de la consultation par les participants.');

        return $this->redirectToRoute('app_admin_reunions_detail', ['id' => $reunion->getId()]);
    
        }catch(\Throwable $e){if($mutationDb->isTransactionActive())$mutationDb->rollBack();throw $e;}finally{if($mutationDb->isTransactionActive())$mutationDb->commit();}
    }

    /** Telechargement du compte rendu par l'admin (meme s'il n'est pas publie). */
    #[Route('/{id}/compte-rendu/voir', name: 'app_admin_reunions_cr_voir', methods: ['GET'])]
    public function voirCompteRendu(string $id, ReunionRepository $repo): Response
    {
        $reunion = $repo->find($id);
        if (!$reunion || !$reunion->getCompteRendu()) {
            throw $this->createNotFoundException('Aucun compte rendu.');
        }
        $this->rubriques->autoriser($reunion,false);

        $chemin = $this->getParameter('kernel.project_dir') . '/public/' . $this->dossierComptesRendus . $reunion->getCompteRendu();
        if (!is_file($chemin)) {
            throw $this->createNotFoundException('Fichier introuvable.');
        }

        return new BinaryFileResponse($chemin, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="compte-rendu.pdf"',
        ]);
    }


    /** Envoi du compte rendu par email aux participants. */
    #[Route('/{id}/compte-rendu/envoyer', name: 'app_admin_reunions_cr_envoyer', methods: ['POST'])]
    public function envoyerCompteRendu(
        string $id,
        Request $request,
        ReunionRepository $repo,
        EnvoiCompteRenduReunion $envoiCompteRendu,
    ): Response {
        $reunion = $repo->find($id);
        if (!$reunion) {
            throw $this->createNotFoundException('Reunion introuvable.');
        }
        $this->rubriques->autoriser($reunion,true);
        $mutationDb=$this->em->getConnection();$mutationDb->beginTransaction();
        try {
        $this->em->refresh($reunion,\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);$this->rubriques->autoriser($reunion,true);

        $retour = $this->redirectToRoute('app_admin_reunions_detail', ['id' => $reunion->getId()]);

        if (!$this->isCsrfTokenValid('reunion_cr_envoi_' . $reunion->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Session expiree, merci de reessayer.');

            return $retour;
        }

        if ($reunion->isOuverte()) {
            $this->addFlash('danger', 'La reunion n\'est pas terminee : cloturez-la avant d\'envoyer le compte rendu.');

            return $retour;
        }

        if (!$reunion->getCompteRendu()) {
            $this->addFlash('danger', 'Chargez d\'abord le compte rendu au format PDF.');

            return $retour;
        }

        $destinataires = $envoiCompteRendu->destinataires($reunion);
        if ($destinataires === []) {
            $this->addFlash('danger', 'Aucun participant n\'a renseigne d\'adresse email : l\'envoi est impossible.');

            return $retour;
        }

        $messageLibre = trim((string) $request->request->get('message', ''));
        $resultat = $envoiCompteRendu->envoyer($reunion, $destinataires, $messageLibre);

        $this->addFlash($resultat['echecs'] > 0 ? 'danger' : 'success', $resultat['message']);

        return $retour;
    
        }catch(\Throwable $e){if($mutationDb->isTransactionActive())$mutationDb->rollBack();throw $e;}finally{if($mutationDb->isTransactionActive())$mutationDb->commit();}
    }

    /** Suppression réservée à l’administrateur ; CSRF avant toute transaction. */
    #[Route('/{id}/supprimer', name: 'app_admin_reunions_supprimer', methods: ['POST'], priority: 20)]
    public function supprimer(string $id, Request $request, ReunionRepository $repo, \Psr\Log\LoggerInterface $logger): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_REMEMBERED');
        $reunion=$repo->find($id);if(!$reunion)throw $this->createNotFoundException('Réunion introuvable.');
        if(!$this->isCsrfTokenValid('reunion_suppr_'.$reunion->getId(),(string)$request->request->get('_token'))){
            $this->addFlash('danger','Session expirée : rechargez le détail de la réunion puis réessayez.');
            return $this->redirectToRoute('app_admin_reunions_detail',['id'=>$id],303);
        }
        $db=$this->em->getConnection();$fichiers=[];$titre=(string)$reunion->getTitre();
        try {
            $db->beginTransaction();$this->em->refresh($reunion,\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);
            $public=$this->getParameter('kernel.project_dir').'/public/';
            if($reunion->getCompteRendu()&&basename($reunion->getCompteRendu())===$reunion->getCompteRendu())$fichiers[]=$public.$this->dossierComptesRendus.$reunion->getCompteRendu();
            foreach($reunion->getParticipants() as $p)if($p->getSignature()&&basename($p->getSignature())===$p->getSignature())$fichiers[]=$public.$this->dossierSignatures.$p->getSignature();
            if($db->fetchOne("SELECT to_regclass('public.reunion_document_v101')"))foreach($db->fetchAllAssociative('SELECT fichier FROM public.reunion_document_v101 WHERE reunion_id=?',[$id]) as $doc)if(preg_match('/^[a-f0-9]{40}\.(pdf|png|jpe?g)$/D',$doc['fichier']))$fichiers[]=$this->getParameter('kernel.project_dir').'/data/reunions/v101/'.$doc['fichier'];
            // Cascade Doctrine et FK historiques : présences, invitations et documents.
            $this->em->remove($reunion);$this->em->flush();$db->commit();
        }catch(\Throwable $e){
            if($db->isTransactionActive())$db->rollBack();
            $logger->error('Suppression réunion V104 refusée',['reunion_id'=>$id,'exception'=>$e]);
            $this->addFlash('danger','Suppression non effectuée. La réunion et ses fichiers sont conservés. Consultez le journal serveur pour vérifier les contraintes de base de données.');
            return $this->redirectToRoute('app_admin_reunions_detail',['id'=>$id],303);
        }
        $echecs=0;foreach(array_unique($fichiers) as $fichier)if(is_file($fichier)&&!@unlink($fichier)){$echecs++;$logger->warning('Fichier de réunion non supprimé après validation',['reunion_id'=>$id]);}
        $this->addFlash('success','Réunion « '.$titre.' » supprimée définitivement avec ses participants.');
        if($echecs)$this->addFlash('warning','Réunion supprimée ; certains fichiers doivent être nettoyés par l’administrateur système.');
        return $this->redirectToRoute('app_admin_reunions',[],303);
    }

    /** Export CSV de la liste de presence. */
    #[Route('/{id}/liste-presence.csv', name: 'app_admin_reunions_csv', methods: ['GET'])]
    public function exportCsv(string $id, ReunionRepository $repo, ParticipantReunionRepository $participants): Response
    {
        $reunion = $repo->find($id);
        if (!$reunion) {
            throw $this->createNotFoundException('Reunion introuvable.');
        }
        $this->rubriques->autoriser($reunion,false);

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['N°', 'Nom', 'Prenoms', 'Service', 'Qualite', 'Telephone', 'Email', 'Signature', 'Enregistre le'], ';');

        $i = 0;
        foreach ($participants->findParReunion($reunion) as $p) {
            /** @var ParticipantReunion $p */
            $i++;
            fputcsv($fh, [
                $i,
                $p->getNom(),
                $p->getPrenoms(),
                $p->getService() ?? '',
                $p->getQualite() ?? '',
                $p->getTelephone() ?? '',
                $p->getEmail() ?? '',
                $p->getSignature() ? 'oui' : 'non',
                $p->getCreatedAt()?->format('d/m/Y H:i'),
            ], ';');
        }

        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return new Response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="presences-' . date('Ymd-His') . '.csv"',
        ]);
    }
    #[Route('/{id}/whatsapp', name: 'app_admin_reunions_whatsapp', methods: ['POST'])]
    public function whatsapp(string $id, Request $request, ReunionRepository $repo): Response
    {
        if (!$this->isCsrfTokenValid('reunion_whatsapp_'.$id, (string)$request->request->get('_token'))) throw $this->createAccessDeniedException();
        $reunion=$repo->find($id); if (!$reunion) throw $this->createNotFoundException();
        $this->rubriques->autoriser($reunion,true);
        $mutationDb=$this->em->getConnection();$mutationDb->beginTransaction();
        try {
        $this->em->refresh($reunion,\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);$this->rubriques->autoriser($reunion,true);
        $telephone=preg_replace('/[\s().-]/u','',trim((string)$request->request->get('telephone')));
        $telephone=preg_replace('/^\+|^00/','',$telephone);
        if (!preg_match('/^[1-9][0-9]{7,14}$/D',$telephone)) {
            $this->addFlash('danger','Indiquez le numéro WhatsApp international avec indicatif pays.');
            return $this->redirectToRoute('app_admin_reunions_detail',['id'=>$id]);
        }
        $lien=$this->generateUrl('app_presence_reunion',['jeton'=>$reunion->getJeton()], UrlGeneratorInterface::ABSOLUTE_URL);
        $texte='Invitation : '.$reunion->getTitre().' — Code d’accès : '.$reunion->getCodeAcces().' — '.$lien;
        return new \Symfony\Component\HttpFoundation\RedirectResponse('https://wa.me/'.$telephone.'?text='.rawurlencode($texte));
    
        }catch(\Throwable $e){if($mutationDb->isTransactionActive())$mutationDb->rollBack();throw $e;}finally{if($mutationDb->isTransactionActive())$mutationDb->commit();}
    }
}
