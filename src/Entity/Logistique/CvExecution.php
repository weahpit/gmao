<?php

namespace App\Entity\Logistique;

use App\Repository\Logistique\CvExecutionRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Table(name: 'logistique.cv_execution')]
#[ORM\Entity(repositoryClass: CvExecutionRepository::class)]
class CvExecution
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\Column(length: 25)]
    private ?string $numero_cv_execution = null;

    #[ORM\Column(nullable: true)]
    private ?float $poids = null;

    #[ORM\ManyToOne(inversedBy: 'cvExecutions')]
    private ?CvDeblocage $code_cv_deblocage = null;

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getNumeroCvExecution(): ?string
    {
        return $this->numero_cv_execution;
    }

    public function setNumeroCvExecution(string $numero_cv_execution): static
    {
        $this->numero_cv_execution = $numero_cv_execution;

        return $this;
    }

    public function getPoids(): ?float
    {
        return $this->poids;
    }

    public function setPoids(?float $poids): static
    {
        $this->poids = $poids;

        return $this;
    }

    public function getCodeCvDeblocage(): ?CvDeblocage
    {
        return $this->code_cv_deblocage;
    }

    public function setCodeCvDeblocage(?CvDeblocage $code_cv_deblocage): static
    {
        $this->code_cv_deblocage = $code_cv_deblocage;

        return $this;
    }

    #[ORM\Column(length: 100, nullable: true)] private ?string $periode = null;
    public function getPeriode(): ?string { return $this->periode; }
    public function setPeriode(?string $v): static { $this->periode = $v; return $this; }


    #[ORM\Column(name: 'cloture_le', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $clotureLe = null;

    #[ORM\Column(name: 'cloture_par', length: 180, nullable: true)]
    private ?string $cloturePar = null;

    #[ORM\Column(name: 'motif_cloture', length: 255, nullable: true)]
    private ?string $motifCloture = null;

    public function getClotureLe(): ?\DateTimeImmutable { return $this->clotureLe; }
    public function setClotureLe(?\DateTimeImmutable $v): static { $this->clotureLe = $v; return $this; }
    public function getCloturePar(): ?string { return $this->cloturePar; }
    public function setCloturePar(?string $v): static { $this->cloturePar = $v; return $this; }
    public function getMotifCloture(): ?string { return $this->motifCloture; }
    public function setMotifCloture(?string $v): static { $this->motifCloture = $v; return $this; }

    public function isCloture(): bool { return $this->clotureLe !== null; }
}
