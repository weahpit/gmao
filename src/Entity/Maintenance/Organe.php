<?php

namespace App\Entity\Maintenance;

use App\Entity\Equipement;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'maintenance.machine_organe')]
#[ORM\UniqueConstraint(name: 'uniq_organe_machine_code', columns: ['machine_id', 'code'])]
class Organe
{
    public const CRITICITES = ['BASSE', 'NORMALE', 'HAUTE', 'CRITIQUE'];

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(inversedBy: 'organes')]
    #[ORM\JoinColumn(name: 'machine_id', nullable: false, onDelete: 'CASCADE')]
    private ?Equipement $machine = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'article_id', nullable: true, onDelete: 'SET NULL')]
    private ?Equipement $article = null;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'enfants')]
    #[ORM\JoinColumn(name: 'parent_id', nullable: true, onDelete: 'CASCADE')]
    private ?self $parent = null;

    /** @var Collection<int, self> */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parent')]
    private Collection $enfants;

    #[ORM\Column(length: 40)]
    private string $code = '';

    #[ORM\Column(length: 150)]
    private string $nom = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $reference_constructeur = null;

    #[ORM\Column(length: 20, options: ['default' => 'NORMALE'])]
    private string $criticite = 'NORMALE';

    #[ORM\Column(options: ['default' => 1])]
    private int $quantite = 1;

    #[ORM\Column(options: ['default' => true])]
    private bool $actif = true;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, OrganePiece> */
    #[ORM\OneToMany(targetEntity: OrganePiece::class, mappedBy: 'organe')]
    private Collection $pieces;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->createdAt = new \DateTimeImmutable();
        $this->enfants = new ArrayCollection();
        $this->pieces = new ArrayCollection();
    }

    public function getId(): Uuid { return $this->id; }
    public function getMachine(): ?Equipement { return $this->machine; }
    public function setMachine(?Equipement $machine): static { $this->machine = $machine; return $this; }
    public function getArticle(): ?Equipement { return $this->article; }
    public function setArticle(?Equipement $article): static { $this->article = $article; return $this; }
    public function getParent(): ?self { return $this->parent; }
    public function setParent(?self $parent): static { $this->parent = $parent; return $this; }
    /** @return Collection<int, self> */
    public function getEnfants(): Collection { return $this->enfants; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $code): static { $this->code = strtoupper(trim($code)); return $this; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): static { $this->nom = trim($nom); return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }
    public function getReferenceConstructeur(): ?string { return $this->reference_constructeur; }
    public function setReferenceConstructeur(?string $reference_constructeur): static { $this->reference_constructeur = $reference_constructeur; return $this; }
    public function getCriticite(): string { return $this->criticite; }
    public function setCriticite(string $criticite): static { $this->criticite = in_array($criticite, self::CRITICITES, true) ? $criticite : 'NORMALE'; return $this; }
    public function getQuantite(): int { return $this->quantite; }
    public function setQuantite(int $quantite): static { $this->quantite = max(1, $quantite); return $this; }
    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    /** @return Collection<int, OrganePiece> */
    public function getPieces(): Collection { return $this->pieces; }

    public function addPiece(OrganePiece $piece): static
    {
        if (!$this->pieces->contains($piece)) {
            $this->pieces->add($piece);
            $piece->setOrgane($this);
        }
        return $this;
    }

    public function removePiece(OrganePiece $piece): static
    {
        if ($this->pieces->removeElement($piece) && $piece->getOrgane() === $this) {
            $piece->setOrgane(null);
        }
        return $this;
    }

    public function getProfondeur(): int
    {
        $niveau = 1;
        $parent = $this->parent;
        while ($parent !== null && $niveau < 10) {
            ++$niveau;
            $parent = $parent->getParent();
        }
        return $niveau;
    }

    public function __toString(): string { return $this->code . ' · ' . $this->nom; }
}
