<?php

namespace App\Entity\Maintenance;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'maintenance.categorie_machine')]
class CategorieMachine
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    public function __construct()
    {
        $this->id = Uuid::v7();
    }

    public function getId(): Uuid { return $this->id; }

    #[ORM\Column(length: 120)]
    private string $code = '';

    public function getCode(): string { return $this->code; }
    public function setCode(string $code): static { $this->code = trim($code); return $this; }

    #[ORM\Column(length: 120)]
    private string $libelle = '';

    public function getLibelle(): string { return $this->libelle; }
    public function setLibelle(string $libelle): static { $this->libelle = trim($libelle); return $this; }

    #[ORM\Column(options: ['default' => true])]
    private bool $actif = true;

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }

    public function __toString(): string { return $this->code; }
}
