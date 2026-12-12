<?php

namespace App\Controller\Reunion;

use App\Entity\Reunion\ParticipantReunion;
use App\Entity\Reunion\Reunion;
use App\Entity\Services;
use App\Repository\Reunion\ParticipantReunionRepository;
use App\Repository\Reunion\ReunionRepository;
use App\Service\Reunion\QrCodeReunion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Page PUBLIQUE (hors session / sans connexion) d'enregistrement de presence
 * a une reunion ouverte.
 *
 * Acces par lien direct contenant un jeton : /presence/reunion/{jeton}
 * Aucune sidebar : la page utilise le gabarit autonome presence_base.html.twig.
 *
 *  - GET  /presence/reunion/{jeton}          -> formulaire d'inscription (ou compte rendu si cloturee)
 *  - POST /presence/reunion/{jeton}/signer   -> enregistrement de la presence
 *  - GET  /presence/reunion/{jeton}/recu/{id}-> recu individuel de presence
 *  - GET  /presence/reunion                  -> accueil public : QR code de la reunion active
 *  - GET  /presence/reunion/qr/{jeton}       -> affiche plein ecran du QR code
 */
final class PresenceReunionController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private \App\Service\Reunion\ConsultationParticipantsV104 $consultation,
        #[Autowire('%reunion_signatures%')] private string $dossierSignatures,
        #[Autowire('%reunion_comptes_rendus%')] private string $dossierComptesRendus,
    ) {}

    private function prive(Response $r): Response {$r->headers->set('Cache-Control','private, no-store');$r->headers->set('X-Content-Type-Options','nosniff');return $r;}

    private function genererQr(?Reunion $reunion): ?string
    {
        if (!$reunion) {
            return null;
        }

        return (new QrCodeReunion())->dataUri(
            $this->generateUrl('app_presence_reunion', ['jeton' => $reunion->getJeton()], UrlGeneratorInterface::ABSOLUTE_URL),
            620
        );
    }

    private function trouver(string $jeton): ?Reunion
    {
        return $this->em->getRepository(Reunion::class)->findParJeton($jeton);
    }

    /** Contexte commun envoye a la vue. */
    private function contexte(Reunion $reunion): array
    {
        $services = $this->em->getRepository(Services::class)->findBy([], ['libelle' => 'ASC']);

        return [
            'reunion'          => $reunion,
            'services'         => $services,
            'dossierSignatures' => $this->dossierSignatures,
            'inscritV104'=>$this->consultation->inscrit($reunion),
            'participantsV104'=>$this->consultation->inscrit($reunion)?$this->consultation->liste($reunion):[],
        ];
    }

    /**
     * Accueil public : affiche le QR code du lien d'enregistrement de la
     * reunion ACTIVE (la plus recente ouverte aux inscriptions).
     * Le participant scanne le QR code avec son telephone pour s'enregistrer.
     */
    #[Route('/presence/reunion', name: 'app_presence_reunion_accueil', methods: ['GET'])]
    public function accueil(ReunionRepository $reunions): Response
    {
        $active = $reunions->findActive();

        $lien = $active
            ? $this->generateUrl('app_presence_reunion', ['jeton' => $active->getJeton()], UrlGeneratorInterface::ABSOLUTE_URL)
            : null;

        return $this->render('reunion/presence_accueil.html.twig', [
            'reunion' => $active,
            'lien'    => $lien,
            'qrImage' => $this->genererQr($active),
        ]);
    }

    /** Affichage plein ecran du QR code d'une reunion (a projeter ou imprimer). */
    #[Route('/presence/reunion/qr/{jeton}', name: 'app_presence_reunion_qr', methods: ['GET'])]
    public function qr(string $jeton): Response
    {
        $reunion = $this->trouver($jeton);
        if (!$reunion) {
            return new Response('Reunion introuvable', 404);
        }

        return $this->render('reunion/presence_qr.html.twig', [
            'reunion' => $reunion,
            'lien'    => $this->generateUrl('app_presence_reunion', ['jeton' => $reunion->getJeton()], UrlGeneratorInterface::ABSOLUTE_URL),
            'qrImage' => $this->genererQr($reunion),
        ]);
    }

    #[Route('/presence/reunion/{jeton}', name: 'app_presence_reunion', methods: ['GET'], priority: -10)]
    public function formulaire(string $jeton, ParticipantReunionRepository $participants): Response
    {
        $reunion = $this->trouver($jeton);
        if (!$reunion) {
            return $this->render('reunion/presence.html.twig', [
                'reunion' => null,
                'introuvable' => true,
            ], new Response('', 404));
        }

        return $this->prive($this->render('reunion/presence.html.twig', array_merge($this->contexte($reunion), [
            'participants' => [],
            'envoye'       => false,
            'erreurs'      => [],
            'ancien'       => [],
        ])));
    }

    #[Route('/presence/reunion/{jeton}/signer', name: 'app_presence_reunion_signer', methods: ['POST'])]
    public function signer(
        string $jeton,
        Request $request,
        ParticipantReunionRepository $participants
    ): Response {
        $reunion = $this->trouver($jeton);
        if (!$reunion) {
            return $this->render('reunion/presence.html.twig', [
                'reunion' => null,
                'introuvable' => true,
            ], new Response('', 404));
        }

        // Formulaire simplifie : un seul champ « Nom & Prenoms », le contact,
        // le service, l'email et la signature. L'heure d'arrivee n'est plus
        // saisie : elle est horodatee par le systeme a la validation.
        $nomComplet = trim((string) $request->request->get('nom_complet', ''));

        // Retro-compatibilite : ancien formulaire en deux champs.
        if ($nomComplet === '') {
            $nomComplet = trim(
                trim((string) $request->request->get('nom', '')) . ' ' . trim((string) $request->request->get('prenoms', ''))
            );
        }

        $ancien = [
            'nomComplet'  => $nomComplet,
            'externe' => $request->request->getString('externe')==='1',
            'structure' => trim($request->request->getString('structure')),
            'qualite' => trim($request->request->getString('qualite')),
            'serviceId'   => trim((string) $request->request->get('service', '')),
            'telephone'   => trim((string) $request->request->get('telephone', '')),
            'email'       => trim((string) $request->request->get('email', '')),
        ];

        // Seule une reunion ouverte accepte de nouvelles presences.
        if (!$reunion->isOuverte()) {
            return $this->prive($this->render('reunion/presence.html.twig', array_merge($this->contexte($reunion), [
                'participants' => [],
                'envoye'       => false,
                'erreurs'      => ['La reunion n\'est plus ouverte aux inscriptions.'],
                'ancien'       => $ancien,
            ]), new Response('', 403)));
        }

        $erreurs = [];

        if (!$this->isCsrfTokenValid('presence_' . $reunion->getJeton(), (string) $request->request->get('_token'))) {
            $erreurs[] = 'Votre session a expire, merci de renvoyer le formulaire.';
        }

        [$nomSaisi, $prenomsSaisis] = $this->decouperNomComplet($ancien['nomComplet']);

        if ($nomSaisi === '') {
            $erreurs[] = 'Indiquez votre nom et vos prenoms.';
        }

        $tel = preg_replace('/[^0-9+]/', '', $ancien['telephone']);
        if (strlen(preg_replace('/[^0-9]/', '', $tel)) < 8) {
            $erreurs[] = 'Le numero de telephone doit contenir au moins 8 chiffres.';
        }

        if(mb_strlen($nomSaisi)>100||mb_strlen($prenomsSaisis)>150||mb_strlen($tel)>40||mb_strlen($ancien['email'])>180||mb_strlen($ancien['structure'])>150||mb_strlen($ancien['qualite'])>120)$erreurs[]='Un champ dépasse la longueur autorisée.';
        if($ancien['externe']&&$ancien['structure']==='')$erreurs[]='Indiquez votre structure extérieure.';
        // Un email est nécessaire pour la diffusion après clôture.
        if(trim($ancien['email'])==='')$erreurs[]='Indiquez votre email pour recevoir les mails de la réunion.';

        $email = mb_strtolower($ancien['email']);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'L\'adresse email saisie n\'est pas valide.';
        }

        // Service : un seul menu deroulant, choisi dans la liste des services.
        $serviceLibelle = '';
        if (!$ancien['externe'] && $ancien['serviceId'] !== '' && \Symfony\Component\Uid\Uuid::isValid($ancien['serviceId'])) {
            $service = $this->em->getRepository(Services::class)->find($ancien['serviceId']);
            if ($service) {
                $serviceLibelle = (string) $service->getLibelle();
            }
        }

        // Signature manuscrite : image PNG transmise en base64 par le canvas.
        $signatureB64 = (string) $request->request->get('signature_data', '');
        if (strlen($signatureB64)>450000||!preg_match('#^data:image/png;base64,#', $signatureB64)) {
            $erreurs[] = 'La signature est obligatoire : tracez-la dans le cadre prevu.';
        }

        if ($erreurs === []) {
            if ($participants->existeDeja($reunion, $nomSaisi, $tel, $email)) {
                $erreurs[] = 'Ce participant semble deja enregistre pour cette reunion (meme nom et meme telephone).';
            }
        }

        $nomFichierSignature = null;
        if ($erreurs === []) {
            $binaire = base64_decode(substr($signatureB64, strlen('data:image/png;base64,')), true);
            if ($binaire === false || strlen($binaire)<100||strlen($binaire)>300000||!($image=@getimagesizefromstring($binaire))||$image[2]!==IMAGETYPE_PNG||$image[0]>2400||$image[1]>1200) {
                $erreurs[] = 'La signature est vide ou illisible.';
            } else {
                $dossier = $this->getParameter('kernel.project_dir') . '/public/' . $this->dossierSignatures;
                if (!is_dir($dossier)) {
                    @mkdir($dossier, 0775, true);
                }
                $nomFichierSignature = 'sig_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.png';
                if (@file_put_contents($dossier . $nomFichierSignature, $binaire) === false) {
                    $erreurs[] = 'Impossible d\'enregistrer la signature, merci de reessayer.';
                    $nomFichierSignature = null;
                }
            }
        }

        if ($erreurs !== []) {
            return $this->prive($this->render('reunion/presence.html.twig', array_merge($this->contexte($reunion), [
                'participants' => [],
                'envoye'       => false,
                'erreurs'      => $erreurs,
                'ancien'       => $ancien,
            ]), new Response('', 422)));
        }

        $participant = new ParticipantReunion();

        // Heure d'ARRIVEE : horodatee automatiquement par le systeme au moment
        // de la validation (aucune saisie, champ grise cote formulaire). C'est
        // cette heure qui permet de detecter les retards (>= 15 min apres le debut).
        $arrivee = new \DateTimeImmutable();

        $participant->setReunion($reunion)
            ->setNom(mb_strtoupper($nomSaisi))
            ->setPrenoms($prenomsSaisis)
            ->setArriveeAt($arrivee)
            ->setService($serviceLibelle !== '' ? $serviceLibelle : null)
            ->setTelephone($tel)
            ->setEmail($email !== '' ? $email : null)
            ->setExterne($ancien['externe'])
            ->setStructure($ancien['externe']?$ancien['structure']:null)
            ->setQualite($ancien['qualite']!==''?$ancien['qualite']:null)
            ->setSignature($nomFichierSignature)
            ->setIp($request->getClientIp());

        $this->em->persist($participant);
        $this->em->flush();
        $this->consultation->enregistrer($reunion,$participant);

        return $this->prive($this->render('reunion/presence.html.twig', array_merge($this->contexte($reunion), [
            'participants' => [],
            'envoye'       => true,
            'erreurs'      => [],
            'ancien'       => [],
            'dernier'      => $participant,
        ])));
    }

    /**
     * Decoupe « KOUASSI Jean-Marc » en nom (premier mot, en majuscules) et
     * prenoms (le reste, dans l'ordre saisi). Un seul mot : il sert de nom.
     *
     * @return array{0: string, 1: string}
     */
    private function decouperNomComplet(string $saisie): array
    {
        $morceaux = preg_split('/\s+/u', trim($saisie), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($morceaux === []) {
            return ['', ''];
        }

        $nom     = mb_strtoupper(array_shift($morceaux));
        $prenoms = implode(' ', $morceaux);

        return [$nom, $prenoms];
    }

    /**
     * Convertit la saisie d'heure d'arrivee (HH:MM) en DateTimeImmutable
     * positionne sur le jour de la reunion. Si la reunion est aujourd'hui et
     * que l'heure saisie est tres en avance par rapport a l'heure courante
     * (ex. 23:00 saisie a 08:00), on ramene la valeur a « maintenant ».
     * En cas de saisie vide ou invalide : instant courant.
     */
    private function arriveeDepuisSaisie(string $saisie, ?Reunion $reunion): \DateTimeImmutable
    {
        $maintenant = new \DateTimeImmutable();
        if ($saisie === '') {
            return $maintenant;
        }

        $base = ($reunion && $reunion->getDateDebut()) ? $reunion->getDateDebut() : $maintenant;
        $jour = $base->format('Y-m-d');

        if (preg_match('/^(\d{1,2})[:hH](\d{2})$/', $saisie, $m)) {
            $h = min(23, max(0, (int) $m[1]));
            $i = min(59, max(0, (int) $m[2]));
            try {
                $date = new \DateTimeImmutable(sprintf('%s %02d:%02d:00', $jour, $h, $i));
                // Heure manifestement saisie par erreur (plus de 6 h dans le futur) : on garde l'instant reel.
                if ($date->getTimestamp() > $maintenant->getTimestamp() + 6 * 3600) {
                    return $maintenant;
                }

                return $date;
            } catch (\Throwable) {
                return $maintenant;
            }
        }

        return $maintenant;
    }

    /** Recu individuel imprimable (preuve de presence). */
    #[Route('/presence/reunion/{jeton}/recu/{id}', name: 'app_presence_reunion_recu', methods: ['GET'])]
    public function recu(string $jeton, string $id): Response
    {
        $reunion = $this->trouver($jeton);
        if (!$reunion) {
            return new Response('Reunion introuvable', 404);
        }

        $participant = $this->em->getRepository(ParticipantReunion::class)->findOneBy([
            'id'      => $id,
            'reunion' => $reunion,
        ]);

        if (!$participant) {
            return new Response('Participant introuvable', 404);
        }

        return $this->render('reunion/presence_recu.html.twig', [
            'reunion'     => $reunion,
            'participant' => $participant,
            'dossierSignatures' => $this->dossierSignatures,
        ]);
    }

    /** Compte rendu PDF, consultable par les participants quand l'admin l'a publie. */
    #[Route('/presence/reunion/{jeton}/compte-rendu', name: 'app_presence_reunion_cr', methods: ['GET'])]
    public function compteRendu(string $jeton): Response
    {
        $reunion = $this->trouver($jeton);
        if (!$reunion || !$reunion->isCompteRenduConsultable()) {
            return new Response('Compte rendu non disponible', 404);
        }

        $chemin = $this->getParameter('kernel.project_dir') . '/public/' . $this->dossierComptesRendus . $reunion->getCompteRendu();
        if (!is_file($chemin)) {
            return new Response('Compte rendu non disponible', 404);
        }

        $nom = 'CR-' . preg_replace('/[^a-z0-9]+/i', '-', (string) $reunion->getTitre()) . '.pdf';

        return new BinaryFileResponse($chemin, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nom . '"',
        ]);
    }
}
