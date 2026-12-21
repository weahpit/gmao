<?php

namespace App\Controller\Maintenance;

use App\Entity\Criticite;
use App\Entity\EtatEquipement;
use App\Entity\Maintenance\CategorieMachine;
use App\Entity\Maintenance\ConstructeurMachine;
use App\Entity\Maintenance\NatureMachine;
use App\Entity\Maintenance\TypeDocumentTechnique;
use App\Entity\Maintenance\TypologieMaintenance;
use App\Entity\Marque;
use App\Service\Administration\AccesMenu;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

#[Route('/maintenance/parc-machines/referentiels', name: 'parc_machines_referentiel_')]
final class ReferentielParcController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AccesMenu $acces,
    ) {
    }

    #[Route('/{type}/ajout', name: 'ajout', methods: ['POST'], requirements: ['type' => '[a-z_]+'])]
    public function ajout(string $type, Request $request): JsonResponse
    {
        try {
            $this->acces->exiger('ecrire');
        } catch (\Throwable) {
            return $this->json(['message' => 'Vous n’avez pas le droit d’ajouter une valeur à ce référentiel.'], 403);
        }
        if (!$this->isCsrfTokenValid('parc_referentiel', (string) $request->request->get('_token'))) {
            return $this->json(['message' => 'Session expirée : rechargez la page.'], 403);
        }

        $libelle = trim((string) $request->request->get('libelle'));
        if ($libelle === '' || mb_strlen($libelle) > 120) {
            return $this->json(['message' => 'Libellé obligatoire, 120 caractères maximum.'], 422);
        }

        $config = [
            'marque' => [Marque::class, 'nom', 'setNom'],
            'type_document' => [TypeDocumentTechnique::class, 'libelle', 'setLibelle'],
            'typologie' => [TypologieMaintenance::class, 'libelle', 'setLibelle'],
            'constructeur' => [ConstructeurMachine::class, 'nom', 'setNom'],
            'categorie' => [CategorieMachine::class, 'libelle', 'setLibelle'],
            'nature' => [NatureMachine::class, 'libelle', 'setLibelle'],
            'etat' => [EtatEquipement::class, 'libelle', 'setLibelle'],
            'criticite' => [Criticite::class, 'libelle', 'setLibelle'],
        ];
        if (!isset($config[$type])) {
            return $this->json(['message' => 'Référentiel inconnu.'], 404);
        }

        [$classe, $champ, $setter] = $config[$type];
        $existant = $this->em->createQueryBuilder()->select('r')->from($classe, 'r')
            ->where('LOWER(r.' . $champ . ') = :libelle')
            ->setParameter('libelle', mb_strtolower($libelle))
            ->setMaxResults(1)->getQuery()->getOneOrNullResult();

        if ($existant) {
            return $this->json(['id' => (string) $existant->getId(), 'libelle' => $existant->{'get' . ucfirst($champ)}(), 'type' => $type, 'existant' => true]);
        }

        $objet = new $classe();
        $objet->{$setter}($libelle);
        if (property_exists($objet, 'code') && method_exists($objet, 'setCode')) {
            $objet->setCode($this->codeUnique($classe, $libelle));
        }
        if ($objet instanceof TypeDocumentTechnique) {
            $objet->setOrdre(50);
        }
        if ($objet instanceof TypologieMaintenance) {
            $objet->setCouleur('#2f6b4f');
        }

        try {
            $this->em->persist($objet);
            $this->em->flush();
        } catch (\Throwable $e) {
            return $this->json(['message' => 'Enregistrement impossible : ' . $e->getMessage()], 422);
        }

        return $this->json([
            'id' => (string) $objet->getId(),
            'libelle' => $objet->{'get' . ucfirst($champ)}(),
            'type' => $type,
            'existant' => false,
        ]);
    }

    private function codeUnique(string $classe, string $libelle): string
    {
        $base = strtoupper(trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $this->sansAccents($libelle)), '_'));
        $base = substr($base !== '' ? $base : 'REF', 0, 24);
        $code = $base;
        $i = 2;
        while ($this->em->getRepository($classe)->findOneBy(['code' => $code])) {
            $code = substr($base, 0, 20) . '_' . $i;
            ++$i;
        }
        return $code;
    }

    private function sansAccents(string $texte): string
    {
        return strtr($texte, [
            'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ä' => 'A', 'Ç' => 'C', 'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'Î' => 'I', 'Ï' => 'I', 'Ô' => 'O', 'Ö' => 'O', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ÿ' => 'Y',
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ÿ' => 'y',
        ]);
    }
}
