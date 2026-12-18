<?php

namespace App\Entity\Maintenance;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'maintenance.typologie_maintenance')]
class TypologieMaintenance
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 30, unique: true)]
    private string $code = '';

    #[ORM\Column(length: 120)]
    private string $libelle = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 20, options: ['default' => '#2f6b4f'])]
    private string $couleur = '#2f6b4f';

    #[ORM\Column(options: ['default' => true])]
    private bool $actif = true;

    public function __construct()
    {
        $this->id = Uuid::v7();
    }

    public function getId(): Uuid { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $code): static { $this->code = strtoupper(trim($code)); return $this; }
    public function getLibelle(): string { return $this->libelle; }
    public function setLibelle(string $libelle): static { $this->libelle = trim($libelle); return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }
    public function getCouleur(): string { return $this->couleur; }
    public function setCouleur(string $couleur): static
    {
        $this->couleur = preg_match('/^#[0-9a-fA-F]{6}$/', $couleur) ? $couleur : '#2f6b4f';
        return $this;
    }
    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }
    public function __toString(): string { return $this->libelle; }
}
