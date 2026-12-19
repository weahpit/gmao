<?php

namespace App\Controller\Procedure;

use App\Entity\Groupe;
use App\Entity\Procedure\ProcedureCitrac;
use App\Entity\Procedure\ProcedureRubrique;
use App\Entity\User;
use App\Repository\Procedure\ProcedureCitracRepository;
use App\Repository\Procedure\ProcedureRubriqueRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/procedures', name: 'procedures_citrac_')]
#[IsGranted('ROLE_USER')]
final class ProcedureCitracController extends AbstractController
{
    public const ROLES = [
        'ROLE_ADMIN' => 'Administrateur', 'ROLE_DG' => 'Direction générale', 'ROLE_AQ' => 'Assurance qualité',
        'ROLE_RESP_AQ' => 'Responsable qualité', 'ROLE_DL' => 'Direction logistique', 'ROLE_LOGISTIQUE' => 'Logistique',
        'ROLE_PRODUCTION' => 'Production', 'ROLE_STOCK' => 'Stock', 'ROLE_PDR' => 'PDR / maintenance',
        'ROLE_MAINTENANCE' => 'Maintenance', 'ROLE_RH' => 'Ressources humaines',
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProcedureCitracRepository $procedures,
        private readonly ProcedureRubriqueRepository $rubriques,
    ) {
    }

    private function utilisateur(): ?User
    {
        $user = $this->getUser();
        return $user instanceof User ? $user : null;
    }

    private function peutGerer(): bool
    {
        return $this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_AQ') || $this->isGranted('ROLE_RESP_AQ');
    }

    private function exigerGestion(): void
    {
        if (!$this->peutGerer()) {
            throw $this->createAccessDeniedException('Seul l’Assurance Qualité peut gérer les procédures CITRAC.');
        }
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $utilisateur = $this->utilisateur();
        if (!$utilisateur) { return $this->redirectToRoute('app_login'); }
        $gestion = $this->peutGerer();
        $toutes = $gestion ? $this->procedures->pourGestion() : $this->procedures->pourUtilisateur($utilisateur);

        $q = mb_strtolower(trim((string) $request->query->get('q', '')));
        $rubriqueId = (string) $request->query->get('rubrique', '');
        $portee = strtoupper((string) $request->query->get('portee', ''));

        $liste = array_values(array_filter($toutes, static function (ProcedureCitrac $p) use ($q, $rubriqueId, $portee): bool {
            if ($rubriqueId !== '' && (string) $p->getRubrique()?->getId() !== $rubriqueId) { return false; }
            if (in_array($portee, ['PUBLIC', 'PRIVE'], true) && $p->getPortee() !== $portee) { return false; }
            if ($q !== '') {
                $texte = mb_strtolower($p->getReference() . ' ' . $p->getTitre() . ' ' . ($p->getDescription() ?? '') . ' ' . ($p->getRubrique()?->getNom() ?? ''));
                return str_contains($texte, $q);
            }
            return true;
        }));

        $parRubrique = [];
        foreach ($liste as $procedure) {
            $cle = $procedure->getRubrique()?->getId() ? (string) $procedure->getRubrique()->getId() : '0';
            if (!isset($parRubrique[$cle])) {
                $parRubrique[$cle] = ['rubrique' => $procedure->getRubrique(), 'procedures' => []];
            }
            $parRubrique[$cle]['procedures'][] = $procedure;
        }

        return $this->render('procedure/index.html.twig', [
            'groupes' => $parRubrique,
            'rubriques' => $this->rubriques->findActives(),
            'toutesRubriques' => $this->rubriques->findBy([], ['ordre' => 'ASC', 'nom' => 'ASC']),
            'filtres' => ['q' => $q, 'rubrique' => $rubriqueId, 'portee' => $portee],
            'gestion' => $gestion,
            'total' => count($liste),
            'publiques' => count(array_filter($liste, static fn (ProcedureCitrac $p): bool => $p->estPublique())),
            'privees' => count(array_filter($liste, static fn (ProcedureCitrac $p): bool => !$p->estPublique())),
            'rolesLibelles' => self::ROLES,
        ]);
    }

    #[Route('/nouvelle', name: 'nouvelle', methods: ['GET', 'POST'])]
    #[Route('/{id}/modifier', name: 'modifier', methods: ['GET', 'POST'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function formulaire(Request $request, ?string $id = null): Response
    {
        $this->exigerGestion();
        $modification = $id !== null;
        $procedure = $modification && Uuid::isValid((string) $id) ? $this->procedures->find(Uuid::fromString((string) $id)) : null;
        if ($modification && !$procedure) { throw $this->createNotFoundException('Procédure introuvable.'); }
        $procedure ??= (new ProcedureCitrac())->setPortee(ProcedureCitrac::PORTEE_PUBLIQUE);

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('procedure_citrac', (string) $request->request->get('_token'))) {
                $this->addFlash('danger', 'Session expirée : rechargez le formulaire.');
                return $this->redirectToRoute('procedures_citrac_nouvelle');
            }
            try {
                $this->enregistrer($procedure, $request);
                $this->addFlash('success', $id ? 'Procédure mise à jour.' : 'Procédure enregistrée et publiée.');
                return $this->redirectToRoute('procedures_citrac_index');
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            } catch (\Throwable $e) {
                $this->addFlash('danger', 'Enregistrement impossible : ' . $e->getMessage());
            }
        }

        return $this->render('procedure/form.html.twig', [
            'procedure' => $procedure,
            'modification' => $modification,
            'rubriques' => $this->rubriques->findActives(),
            'groupes' => $this->em->getRepository(Groupe::class)->findBy([], ['nom_groupe' => 'ASC']),
            'roles' => self::ROLES,
        ]);
    }

    private function enregistrer(ProcedureCitrac $procedure, Request $request): void
    {
        $titre = trim((string) $request->request->get('titre'));
        $reference = strtoupper(trim((string) $request->request->get('reference')));
        if ($titre === '' || mb_strlen($titre) > 255) { throw new \DomainException('Le titre est obligatoire, 255 caractères maximum.'); }
        if ($reference === '') {
            $reference = 'PROC-' . date('Ym') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        }
        if (mb_strlen($reference) > 40) { throw new \DomainException('La référence ne peut pas dépasser 40 caractères.'); }
        $doublon = $this->procedures->findOneBy(['reference' => $reference]);
        if ($doublon && (string) $doublon->getId() !== (string) $procedure->getId()) {
            throw new \DomainException('La référence « ' . $reference . ' » est déjà utilisée.');
        }

        $rubrique = $request->request->get('rubrique');
        $rubrique = $rubrique && Uuid::isValid((string) $rubrique) ? $this->rubriques->find(Uuid::fromString((string) $rubrique)) : null;
        if (!$rubrique) { throw new \DomainException('Sélectionnez une rubrique.'); }

        $fichier = $request->files->get('fichier');
        if (!$fichier && !$procedure->getFichier()) { throw new \DomainException('Sélectionnez le fichier de la procédure.'); }

        if ($fichier) {
            if (!$fichier->isValid()) { throw new \DomainException('Envoi du fichier refusé par le serveur.'); }
            $taille = (int) $fichier->getSize();
            $mime = (string) $fichier->getClientMimeType();
            $nomOriginal = (string) $fichier->getClientOriginalName();
            $ext = strtolower((string) $fichier->getClientOriginalExtension());
            if ($taille > 30 * 1024 * 1024) { throw new \DomainException('Le fichier est limité à 30 Mo.'); }
            if (!in_array($ext, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg', 'webp'], true)) {
                throw new \DomainException('Format non autorisé. Utilisez PDF, Word, Excel ou une image.');
            }
            $dossier = $this->getParameter('kernel.project_dir') . '/public/uploads/procedures';
            if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
                throw new \DomainException('Le dossier de stockage des procédures est inaccessible.');
            }
            $nomFichier = 'proc_' . Uuid::v7()->toRfc4122() . '.' . $ext;
            $ancien = $procedure->getFichier();
            $fichier->move($dossier, $nomFichier);
            $procedure->setFichier('uploads/procedures/' . $nomFichier)->setMime($mime)->setTaille($taille);
            if ($ancien && $ancien !== $procedure->getFichier()) {
                $cheminAncien = $this->getParameter('kernel.project_dir') . '/public/' . $ancien;
                if (is_file($cheminAncien)) { @unlink($cheminAncien); }
            }
            if (trim((string) $request->request->get('description')) === '') {
                $procedure->setDescription($nomOriginal);
            }
        }

        $groupes = [];
        foreach ((array) $request->request->all('groupes') as $groupeId) {
            if (is_string($groupeId) && Uuid::isValid($groupeId) && ($groupe = $this->em->getRepository(Groupe::class)->find(Uuid::fromString($groupeId)))) {
                $groupes[] = $groupe;
            }
        }
        $roles = array_values(array_filter((array) $request->request->all('roles'), static fn ($role): bool => is_string($role) && array_key_exists($role, self::ROLES)));

        $procedure->setTitre($titre)->setReference($reference)->setRubrique($rubrique)
            ->setDescription(trim((string) $request->request->get('description')) ?: null)
            ->setPortee((string) $request->request->get('portee'))
            ->setActif($request->request->get('actif') === '1')
            ->setRoles($roles)
            ->setCreatedBy($procedure->getCreatedBy() ?: $this->getUser()?->getUserIdentifier());
        foreach ($procedure->getGroupes()->toArray() as $ancienGroupe) { $procedure->removeGroupe($ancienGroupe); }
        foreach ($groupes as $groupe) { $procedure->addGroupe($groupe); }

        $this->em->persist($procedure);
        $this->em->flush();
    }

    #[Route('/{id}/telecharger', name: 'telecharger', methods: ['GET'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function telecharger(string $id): BinaryFileResponse
    {
        $procedure = $this->procedures->find(Uuid::fromString($id));
        if (!$procedure || !$procedure->isActif()) { throw $this->createNotFoundException('Procédure introuvable.'); }
        if (!$this->peutGerer() && !$procedure->estAccessible($this->utilisateur())) {
            throw $this->createAccessDeniedException('Cette procédure privée ne fait pas partie de votre périmètre.');
        }
        $racine = realpath($this->getParameter('kernel.project_dir') . '/public/uploads/procedures');
        $chemin = realpath($this->getParameter('kernel.project_dir') . '/public/' . $procedure->getFichier());
        if (!$racine || !$chemin || !str_starts_with($chemin, $racine . DIRECTORY_SEPARATOR) || !is_file($chemin)) {
            throw $this->createNotFoundException('Fichier introuvable.');
        }
        $response = new BinaryFileResponse($chemin);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $procedure->getReference() . ' - ' . $procedure->getTitre() . '.' . pathinfo($chemin, PATHINFO_EXTENSION));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        return $response;
    }

    #[Route('/{id}/supprimer', name: 'supprimer', methods: ['POST'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function supprimer(string $id, Request $request): Response
    {
        $this->exigerGestion();
        if (!$this->isCsrfTokenValid('procedure_supprimer', (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('procedures_citrac_index');
        }
        $procedure = $this->procedures->find(Uuid::fromString($id));
        if ($procedure) {
            $chemin = $this->getParameter('kernel.project_dir') . '/public/' . $procedure->getFichier();
            if (is_file($chemin)) { @unlink($chemin); }
            $this->em->remove($procedure);
            $this->em->flush();
            $this->addFlash('success', 'Procédure supprimée.');
        }
        return $this->redirectToRoute('procedures_citrac_index');
    }

    #[Route('/rubriques/ajout', name: 'rubrique_ajout', methods: ['POST'])]
    public function rubriqueAjout(Request $request): JsonResponse
    {
        $this->exigerGestion();
        if (!$this->isCsrfTokenValid('procedure_rubrique', (string) $request->request->get('_token'))) {
            return $this->json(['message' => 'Session expirée.'], 403);
        }
        $nom = trim((string) $request->request->get('nom'));
        if ($nom === '') { return $this->json(['message' => 'Le nom de la rubrique est obligatoire.'], 422); }
        $existante = $this->rubriques->findOneBy(['nom' => $nom]);
        if ($existante) { return $this->json(['id' => (string) $existante->getId(), 'nom' => $existante->getNom(), 'existant' => true]); }
        $code = strtoupper(trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $nom), '_'));
        $code = substr($code !== '' ? $code : 'RUB', 0, 36);
        while ($this->rubriques->findOneBy(['code' => $code])) { $code = substr($code, 0, 32) . '_' . random_int(2, 99); }
        $rubrique = (new ProcedureRubrique())->setNom($nom)->setCode($code)->setOrdre(50);
        $this->em->persist($rubrique);
        $this->em->flush();
        return $this->json(['id' => (string) $rubrique->getId(), 'nom' => $rubrique->getNom(), 'existant' => false]);
    }
}
