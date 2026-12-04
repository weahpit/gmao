<?php
namespace App\Repository\Organisation;
use App\Entity\Organisation\Campagne;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
class CampagneRepository extends ServiceEntityRepository {
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry,Campagne::class); }
    public function enCours(): ?Campagne { return $this->findOneBy(['enCours'=>true]); }
    public function catalogue(): array { return $this->findBy([],['debut'=>'DESC','nom'=>'ASC']); }
}
