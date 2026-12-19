<?php

namespace App\Repository\Procedure;

use App\Entity\Procedure\ProcedureRubrique;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ProcedureRubrique> */
class ProcedureRubriqueRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProcedureRubrique::class);
    }

    /** @return ProcedureRubrique[] */
    public function findActives(): array
    {
        return $this->findBy(['actif' => true], ['ordre' => 'ASC', 'nom' => 'ASC']);
    }
}
