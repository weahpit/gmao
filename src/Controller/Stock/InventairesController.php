<?php
namespace App\Controller\Stock;

use App\Entity\{Equipement, MouvementEquipement};
use App\Service\Stock\{AccesStockPdr, CalculInventairePdr};
use App\Services\pdfService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

final class InventairesController extends AbstractController
{
    public function __construct(private CalculInventairePdr $calcul, private AccesStockPdr $acces, private EntityManagerInterface $em,private \App\Service\Stock\InventairePdrV95 $inventaire) {}

    private function autoriser(): void
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_REMEMBERED');
        if (!$this->acces->peutVoir()) throw $this->createAccessDeniedException('Accès au stock PDR non autorisé.');
    }

    private function autoriserArticle(Equipement $eq): void
    {
        $famille = $eq->getCodeEquipementType()?->getCategorie()?->getCodeFamille()?->getLibelle();
        if (!$this->acces->familleAutorisee($famille)) throw $this->createAccessDeniedException('Article hors de votre périmètre PDR.');
    }

    private function dateInventaire(Request $r): \DateTimeImmutable
    {
        $texte = $r->request->getString('date_inventaire');
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $texte,new \DateTimeZone('Africa/Abidjan'));
        if (!$date || $date->format('Y-m-d') !== $texte) throw new \DomainException('Merci de sélectionner une date valide.');
        return $date;
    }

    #[Route('/inventaires', name: 'app_inventaires')]
    public function index(): Response
    {
        $this->autoriser();
        return $this->render('inventaires/index.html.twig');
    }

    #[Route('api/getAllData', name: 'get_all_data', methods: ['POST'])]
    public function get_all_data(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->autoriser();
        try {
            $date = $this->dateInventaire($request);
            $data = $this->inventaire->extraire($date);
            return new JsonResponse(['code' => 'success', 'msg' => 'Inventaire extrait avec succès.', 'data' => $data]);
        } catch (\DomainException $e) {
            return new JsonResponse(['code' => 'error', 'msg' => $e->getMessage()], 422);
        } catch (\Throwable) {
            return new JsonResponse(['code' => 'error', 'msg' => 'Impossible de calculer l’inventaire. Contactez l’administrateur.'], 500);
        }
    }

    private function article(Request $r, EntityManagerInterface $em): Equipement
    {
        $id = $r->request->getString('id_equipement');
        if (!Uuid::isValid($id)) throw $this->createNotFoundException('Article introuvable.');
        $eq = $em->getRepository(Equipement::class)->find(Uuid::fromString($id));
        if (!$eq) throw $this->createNotFoundException('Article introuvable.');
        $this->autoriserArticle($eq);
        return $eq;
    }

    /** Mouvement historique sur type : attribution seulement à un article unique. */
    private function mouvementsArticle(Equipement $eq): array
    {
        $mouvements = $eq->getMouvementEquipements()->toArray();
        $type = $eq->getCodeEquipementType();
        if ($type && $this->em->getRepository(Equipement::class)->count(['code_equipement_type' => $type]) === 1) {
            foreach ($type->getMouvementEquipements() as $m) {
                if ($m->getCodeEquipement() === null) $mouvements[] = $m;
            }
        }
        return $mouvements;
    }

    private function details(Equipement $eq, \DateTimeImmutable $date, string $critere): array
    {
        $debut = match ($critere) {
            '1' => $date->modify('first day of this month'),
            '2' => $date->setDate((int) $date->format('Y'), intdiv((int) $date->format('n') - 1, 3) * 3 + 1, 1),
            '3' => $date->setDate((int) $date->format('Y'), 1, 1),
            default => null,
        };
        $data = [];
        foreach ($this->mouvementsArticle($eq) as $m) {
            $operation = $this->calcul->date($m);
            if (!$operation || $operation->format('Y-m-d') > $date->format('Y-m-d')
                || ($debut && $operation->format('Y-m-d') < $debut->format('Y-m-d'))
                || !in_array($m->getTypeMvt(), ['1', '2'], true)) continue;
            try { $qte = $this->calcul->quantite($m); } catch (\DomainException) { continue; }
            $data[] = ['id' => (string) $m->getId(), 'tri' => $operation->format('Y-m-d'),
                'date_mvt' => $operation->format('d/m/Y'),
                'entree' => $m->getTypeMvt() === '1' ? $qte : '', 'sortie' => $m->getTypeMvt() === '2' ? $qte : '',
                'service' => $m->getCodeService()?->getLibelle() ?? '',
                'emplacement' => trim(($m->getEmplacement()?->getLibelle() ?? '') . ' ' . ($m->getPrecisionEmplacement() ?? '')),
                'bl' => $m->getBonLivraison() ?? ''];
        }
        usort($data, static fn(array $a, array $b): int => strcmp($b['tri'], $a['tri']) ?: strcmp($a['id'], $b['id']));
        foreach ($data as &$ligne) unset($ligne['tri']);
        return $data;
    }

    #[Route('api/getEquipementDetails', name: 'get_equipement_details', methods: ['POST'])]
    public function get_equipement_details(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->autoriser();
        $eq = $this->article($request, $entityManager);
        try {
            $date = $this->dateInventaire($request);
            $totaux = $this->calcul->calculer($this->mouvementsArticle($eq), $date);
            return new JsonResponse(['code' => 'success', 'msg' => 'Détails extraits.',
                'equipement' => $eq->getNom(), 'reference' => mb_strtoupper((string) $eq->getModele(), 'UTF-8'),
                'qte' => $totaux['actuel'], 'anomalies' => $totaux['anomalies'],
                'photo' => $eq->getCodeEquipementType()?->getPhoto() ?? '',
                'data' => $this->details($eq, $date, $request->request->getString('critere'))]);
        } catch (\DomainException $e) {
            return new JsonResponse(['code' => 'error', 'msg' => $e->getMessage()], 422);
        }
    }

    #[Route('api/getEquipementDetails/print', name: 'get_equipement_details_print', methods: ['POST'])]
    public function get_equipement_details_print(Request $request, EntityManagerInterface $entityManager, pdfService $servicePdf): Response
    {
        $this->autoriser();
        $eq = $this->article($request, $entityManager);
        try { $date = $this->dateInventaire($request); }
        catch (\DomainException $e) { return new Response($e->getMessage(), 422); }
        $data = $this->details($eq, $date, $request->request->getString('critere'));
        // Le générateur PDF itère dans l'ordre des valeurs du tableau : six colonnes, sans id.
        $data = array_map(static fn(array $r): array => [
            'date_mvt' => $r['date_mvt'], 'entree' => $r['entree'], 'sortie' => $r['sortie'],
            'service' => $r['service'], 'emplacement' => $r['emplacement'], 'bl' => $r['bl']], $data);
        $contenu = $servicePdf->genererTableau('Détails Mouvements — ' . $date->format('d/m/Y'),
            ['Date', 'Entrée', 'Sortie', 'Service', 'Emplacement', 'BL'], [20, 20, 20, 30, 60, 40], $data, 'P',
            $eq->getNom() . ' Réf. ' . $eq->getModele());
        return new Response($contenu, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="mouvements.pdf"']);
    }
}
