<?php

namespace App\Entity\Maintenance;

use App\Entity\Equipement;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'maintenance.machine_document')]
class MachineDocument
{
    public const TYPES = [
        'NOTICE' => 'Notice constructeur',
        'PLAN' => 'Plan / schéma',
        'PROCEDURE' => 'Procédure de maintenance',
        'CERTIFICAT' => 'Certificat / conformité',
        'GARANTIE' => 'Garantie',
        'AUTRE' => 'Autre document',
    ];

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(inversedBy: 'documents')]
    #[ORM\JoinColumn(name: 'machine_id', nullable: false, onDelete: 'CASCADE')]
    private ?Equipement $machine = null;

    #[ORM\Column(length: 180)]
    private string $nom = '';

    #[ORM\Column(length: 30, options: ['default' => 'AUTRE'])]
    private string $type = 'AUTRE';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'type_document_id', nullable: true, onDelete: 'SET NULL')]
    private ?TypeDocumentTechnique $typeDocument = null;

    #[ORM\Column(length: 255)]
    private string $fichier = '';

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $mime = null;

    #[ORM\Column(options: ['default' => 0])]
    private int $taille = 0;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'created_by', length: 180, nullable: true)]
    private ?string $createdBy = null;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid { return $this->id; }
    public function getMachine(): ?Equipement { return $this->machine; }
    public function setMachine(?Equipement $machine): static { $this->machine = $machine; return $this; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): static { $this->nom = trim($nom); return $this; }
    public function getType(): string { return $this->type; }
    public function getTypeDocument(): ?TypeDocumentTechnique { return $this->typeDocument; }
    public function setTypeDocument(?TypeDocumentTechnique $typeDocument): static { $this->typeDocument = $typeDocument; return $this; }
    public function setType(string $type): static { $this->type = array_key_exists($type, self::TYPES) ? $type : 'AUTRE'; return $this; }
    public function getFichier(): string { return $this->fichier; }
    public function setFichier(string $fichier): static { $this->fichier = $fichier; return $this; }
    public function getMime(): ?string { return $this->mime; }
    public function setMime(?string $mime): static { $this->mime = $mime; return $this; }
    public function getTaille(): int { return $this->taille; }
    public function setTaille(int $taille): static { $this->taille = max(0, $taille); return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getCreatedBy(): ?string { return $this->createdBy; }
    public function setCreatedBy(?string $createdBy): static { $this->createdBy = $createdBy; return $this; }
    public function getTypeLibelle(): string { return self::TYPES[$this->type] ?? self::TYPES['AUTRE']; }
    public function getTailleLisible(): string
    {
        if ($this->taille >= 1048576) {
            return number_format($this->taille / 1048576, 1, ',', ' ') . ' Mo';
        }
        return number_format(max(1, (int) round($this->taille / 1024)), 0, ',', ' ') . ' Ko';
    }
}
