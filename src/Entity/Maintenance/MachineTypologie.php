<?php

namespace App\Entity\Maintenance;

use App\Entity\Equipement;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'maintenance.machine_typologie')]
#[ORM\UniqueConstraint(name: 'uniq_machine_typologie', columns: ['machine_id', 'typologie_id'])]
class MachineTypologie
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(inversedBy: 'typologies')]
    #[ORM\JoinColumn(name: 'machine_id', nullable: false, onDelete: 'CASCADE')]
    private ?Equipement $machine = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'typologie_id', nullable: false, onDelete: 'RESTRICT')]
    private ?TypologieMaintenance $typologie = null;

    #[ORM\Column(name: 'periodicite_jours', nullable: true)]
    private ?int $periodiciteJours = null;

    #[ORM\Column(name: 'duree_heures', nullable: true)]
    private ?float $dureeHeures = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $commentaire = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $active = true;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid { return $this->id; }
    public function getMachine(): ?Equipement { return $this->machine; }
    public function setMachine(?Equipement $machine): static { $this->machine = $machine; return $this; }
    public function getTypologie(): ?TypologieMaintenance { return $this->typologie; }
    public function setTypologie(?TypologieMaintenance $typologie): static { $this->typologie = $typologie; return $this; }
    public function getPeriodiciteJours(): ?int { return $this->periodiciteJours; }
    public function setPeriodiciteJours(?int $periodiciteJours): static { $this->periodiciteJours = $periodiciteJours !== null ? max(1, $periodiciteJours) : null; return $this; }
    public function getDureeHeures(): ?float { return $this->dureeHeures; }
    public function setDureeHeures(?float $dureeHeures): static { $this->dureeHeures = $dureeHeures !== null ? max(0, $dureeHeures) : null; return $this; }
    public function getCommentaire(): ?string { return $this->commentaire; }
    public function setCommentaire(?string $commentaire): static { $this->commentaire = $commentaire; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): static { $this->active = $active; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
