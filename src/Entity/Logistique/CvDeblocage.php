<?php

namespace App\Entity\Logistique;

use App\Repository\Logistique\CvDeblocageRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Table(name: 'logistique.cv_deblocage')]
#[ORM\Entity(repositoryClass: CvDeblocageRepository::class)]
class CvDeblocage
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\Column(length: 25, unique: true)]
    private ?string $numero_cv = null;

    #[ORM\Column(nullable: true)]
    private ?float $poids = null;

    /**
     * @var Collection<Uuid, CvExecution>
     */
    #[ORM\OneToMany(targetEntity: CvExecution::class, mappedBy: 'code_cv_deblocage')]
    private Collection $cvExecutions;

    #[ORM\ManyToOne(inversedBy: 'cvDeblocages')]
    private ?Proprietaire $code_proprietaire = null;

    public function __construct()
    {
        $this->cvExecutions = new ArrayCollection();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getNumeroCv(): ?string
    {
        return $this->numero_cv;
    }

    public function setNumeroCv(string $numero_cv): static
    {
        $this->numero_cv = $numero_cv;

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

    /**
     * @return Collection<Uuid, CvExecution>
     */
    public function getCvExecutions(): Collection
    {
        return $this->cvExecutions;
    }

    public function addCvExecution(CvExecution $cvExecution): static
    {
        if (!$this->cvExecutions->contains($cvExecution)) {
            $this->cvExecutions->add($cvExecution);
            $cvExecution->setCodeCvDeblocage($this);
        }

        return $this;
    }

    public function removeCvExecution(CvExecution $cvExecution): static
    {
        if ($this->cvExecutions->removeElement($cvExecution)) {
            // set the owning side to null (unless already changed)
            if ($cvExecution->getCodeCvDeblocage() === $this) {
                $cvExecution->setCodeCvDeblocage(null);
            }
        }

        return $this;
    }

    public function getCodeProprietaire(): ?Proprietaire
    {
        return $this->code_proprietaire;
    }

    public function setCodeProprietaire(?Proprietaire $code_proprietaire): static
    {
        $this->code_proprietaire = $code_proprietaire;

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
