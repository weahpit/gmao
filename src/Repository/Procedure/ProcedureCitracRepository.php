<?php

namespace App\Repository\Procedure;

use App\Entity\Procedure\ProcedureCitrac;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ProcedureCitrac> */
class ProcedureCitracRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProcedureCitrac::class);
    }

    /** @return ProcedureCitrac[] */
    public function findActives(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.rubrique', 'r')->addSelect('r')
            ->leftJoin('p.groupes', 'g')->addSelect('g')
            ->where('p.actif = true')
            ->orderBy('r.ordre', 'ASC')->addOrderBy('p.reference', 'ASC')
            ->getQuery()->getResult();
    }

    /** @return ProcedureCitrac[] */
    public function pourUtilisateur(User $utilisateur, int $limite = 0): array
    {
        $resultat = array_values(array_filter(
            $this->findActives(),
            static fn (ProcedureCitrac $procedure): bool => $procedure->estAccessible($utilisateur)
        ));
        return $limite > 0 ? array_slice($resultat, 0, $limite) : $resultat;
    }

    /** @return ProcedureCitrac[] */
    public function pourGestion(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.rubrique', 'r')->addSelect('r')
            ->orderBy('r.ordre', 'ASC')->addOrderBy('p.reference', 'ASC')
            ->getQuery()->getResult();
    }
}
