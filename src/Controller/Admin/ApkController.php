<?php

namespace App\Controller\Admin;

use App\Entity\ApkVersion;
use App\Service\Mobile\ApkManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

final class ApkController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ApkManager $apk,
    ) {
    }

    private function exigerAdmin(): void
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
    }

    #[Route('/administration/apk', name: 'admin_apk_index', methods: ['GET'])]
    public function index(): Response
    {
        $this->exigerAdmin();
        $versions = [];
        $erreur = null;
        try {
            $versions = $this->apk->toutes();
        } catch (\Throwable) {
            $erreur = 'La table des versions APK n’est pas encore créée. Exécutez les migrations puis rechargez cette page.';
        }
        return $this->render('admin/apk/index.html.twig', [
            'versions' => $versions,
            'derniere' => $this->apk->dernierePubliee(),
            'erreur' => $erreur,
            'maxMo' => 200,
        ]);
    }

    #[Route('/administration/apk/publier', name: 'admin_apk_publier', methods: ['POST'])]
    public function publier(Request $request): Response
    {
        $this->exigerAdmin();
        if (!$this->isCsrfTokenValid('apk_publier', (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Session expirée. Rechargez la page.');
            return $this->redirectToRoute('admin_apk_index');
        }

        $fichier = $request->files->get('apk');
        $version = trim((string) $request->request->get('version', ''));
        $notes = trim((string) $request->request->get('notes', ''));

        try {
            if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._+-]{0,29}$/', $version)) {
                throw new \DomainException('Version obligatoire : chiffres, lettres, points, tirets (30 caractères maximum). Exemple : 1.4.0.');
            }
            if (!$fichier instanceof UploadedFile || $fichier->getError() !== UPLOAD_ERR_OK) {
                throw new \DomainException('Sélectionnez un fichier APK valide.');
            }
            if ($fichier->getSize() > 200 * 1024 * 1024) {
                throw new \DomainException('Le fichier APK dépasse la taille maximale de 200 Mo.');
            }
            $ext = strtolower($fichier->getClientOriginalExtension());
            if ($ext !== 'apk') {
                throw new \DomainException('Seuls les fichiers .apk sont acceptés.');
            }
            if (class_exists(\ZipArchive::class)) {
                $zip = new \ZipArchive();
                if ($zip->open($fichier->getPathname()) !== true || $zip->locateName('AndroidManifest.xml') === false) {
                    throw new \DomainException('Ce fichier n’est pas un APK Android valide (AndroidManifest.xml manquant).');
                }
                $zip->close();
            }
            if ($this->em->getRepository(ApkVersion::class)->findOneBy(['version' => $version])) {
                throw new \DomainException('Cette version existe déjà. Utilisez un numéro de version différent.');
            }

            $dossier = $this->apk->dossier();
            if (!is_dir($dossier) && !@mkdir($dossier, 0775, true) && !is_dir($dossier)) {
                throw new \DomainException('Impossible de créer le dossier public/uploads/apk. Vérifiez les droits d’écriture.');
            }
            if (!is_writable($dossier)) {
                throw new \DomainException('Le dossier public/uploads/apk n’est pas accessible en écriture pour PHP.');
            }
            $nom = bin2hex(random_bytes(16)) . '.apk';
            $original = mb_substr(basename(str_replace('\\', '/', $fichier->getClientOriginalName())), 0, 200);
            $fichier->move($dossier, $nom);

            $apk = (new ApkVersion())
                ->setVersion($version)
                ->setFichier('uploads/apk/' . $nom)
                ->setNomOriginal($original)
                ->setTaille((int) filesize($dossier . '/' . $nom))
                ->setNotes($notes !== '' ? mb_substr($notes, 0, 4000) : null)
                ->setCreatedBy($this->getUser()?->getUserIdentifier() ?? 'admin');
            $this->apk->publier($apk);
            $this->addFlash('success', 'Version ' . $version . ' publiée : elle est désormais proposée sur la page de connexion.');
        } catch (\Throwable $e) {
            $this->addFlash('danger', $e instanceof \DomainException ? $e->getMessage() : 'Enregistrement impossible : ' . $e->getMessage());
        }
        return $this->redirectToRoute('admin_apk_index');
    }

    private function version(string $id): ApkVersion
    {
        if (!Uuid::isValid($id)) {
            throw $this->createNotFoundException('Version introuvable.');
        }
        $apk = $this->em->getRepository(ApkVersion::class)->find(Uuid::fromString($id));
        if (!$apk) {
            throw $this->createNotFoundException('Version introuvable.');
        }
        return $apk;
    }

    #[Route('/administration/apk/{id}/activer', name: 'admin_apk_activer', methods: ['POST'])]
    public function activer(string $id, Request $request): Response
    {
        $this->exigerAdmin();
        if (!$this->isCsrfTokenValid('apk_action_' . $id, (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Session expirée. Rechargez la page.');
            return $this->redirectToRoute('admin_apk_index');
        }
        $apk = $this->version($id);
        $this->apk->publier($apk);
        $this->addFlash('success', 'La version ' . $apk->getVersion() . ' est maintenant la dernière version publiée.');
        return $this->redirectToRoute('admin_apk_index');
    }

    #[Route('/administration/apk/{id}/supprimer', name: 'admin_apk_supprimer', methods: ['POST'])]
    public function supprimer(string $id, Request $request): Response
    {
        $this->exigerAdmin();
        if (!$this->isCsrfTokenValid('apk_action_' . $id, (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Session expirée. Rechargez la page.');
            return $this->redirectToRoute('admin_apk_index');
        }
        $apk = $this->version($id);
        $chemin = $this->apk->chemin($apk);
        $this->em->remove($apk);
        $this->em->flush();
        if (is_file($chemin)) { @unlink($chemin); }
        $this->addFlash('success', 'Version supprimée.');
        return $this->redirectToRoute('admin_apk_index');
    }

    #[Route('/administration/apk/{id}/telecharger', name: 'admin_apk_telecharger', methods: ['GET'])]
    public function telecharger(string $id): BinaryFileResponse
    {
        $this->exigerAdmin();
        return $this->reponseFichier($this->version($id));
    }

    #[Route('/telechargement/apk', name: 'app_apk_download', methods: ['GET'])]
    public function telechargerDerniere(): Response
    {
        $apk = $this->apk->dernierePubliee();
        if (!$apk || !is_file($this->apk->chemin($apk))) {
            throw $this->createNotFoundException('Aucune application Android n’est publiée pour le moment.');
        }
        return $this->reponseFichier($apk);
    }

    private function reponseFichier(ApkVersion $apk): BinaryFileResponse
    {
        $chemin = $this->apk->chemin($apk);
        if (!is_file($chemin)) {
            throw $this->createNotFoundException('Fichier APK manquant sur le serveur.');
        }
        $nom = 'citrac-mobile-' . preg_replace('/[^A-Za-z0-9._-]/', '_', $apk->getVersion()) . '.apk';
        $response = new BinaryFileResponse($chemin);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $nom);
        $response->headers->set('Content-Type', 'application/vnd.android.package-archive');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Cache-Control', 'public, max-age=300');
        return $response;
    }
}
