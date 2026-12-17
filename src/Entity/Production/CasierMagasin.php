<?php

namespace App\Entity\Production;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Casier dessiné sur le plan d'un magasin. Un casier contient au plus un lot.
 * Coordonnées exprimées en centièmes de pour cent (0 à 10 000) du plan.
 */
#[ORM\Entity]
#[ORM\Table(name: 'production.magasin_casier')]
class CasierMagasin
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: MagasinPlan::class)]
    #[ORM\JoinColumn(name: 'plan_id', nullable: false, onDelete: 'CASCADE')]
    private MagasinPlan $plan;

    #[ORM\Column(length: 40)]
    private string $nom = '';

    #[ORM\Column]
    private int $x = 0;

    #[ORM\Column]
    private int $y = 0;

    #[ORM\Column]
    private int $largeur = 1000;

    #[ORM\Column]
    private int $hauteur = 800;

    #[ORM\Column]
    private int $rayon = 8;

    #[ORM\ManyToOne(targetEntity: Lot::class)]
    #[ORM\JoinColumn(name: 'lot_id', nullable: true, onDelete: 'SET NULL')]
    private ?Lot $lot = null;

    #[ORM\Column(name: 'place_le', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $placeLe = null;

    #[ORM\Column(name: 'cree_le', type: 'datetime_immutable')]
    private \DateTimeImmutable $creeLe;

    #[ORM\Column(name: 'maj_le', type: 'datetime_immutable')]
    private \DateTimeImmutable $majLe;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->creeLe = $now;
        $this->majLe = $now;
    }

    public function getId(): Uuid { return $this->id; }
    public function getPlan(): MagasinPlan { return $this->plan; }
    public function setPlan(MagasinPlan $plan): self { $this->plan = $plan; return $this; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): self { $this->nom = $nom; return $this; }
    public function getX(): int { return $this->x; }
    public function setX(int $x): self { $this->x = $x; return $this; }
    public function getY(): int { return $this->y; }
    public function setY(int $y): self { $this->y = $y; return $this; }
    public function getLargeur(): int { return $this->largeur; }
    public function setLargeur(int $largeur): self { $this->largeur = $largeur; return $this; }
    public function getHauteur(): int { return $this->hauteur; }
    public function setHauteur(int $hauteur): self { $this->hauteur = $hauteur; return $this; }
    public function getRayon(): int { return $this->rayon; }
    public function setRayon(int $rayon): self { $this->rayon = $rayon; return $this; }
    public function getLot(): ?Lot { return $this->lot; }
    public function setLot(?Lot $lot): self { $this->lot = $lot; return $this; }
    public function getPlaceLe(): ?\DateTimeImmutable { return $this->placeLe; }
    public function setPlaceLe(?\DateTimeImmutable $date): self { $this->placeLe = $date; return $this; }
    public function getCreeLe(): \DateTimeImmutable { return $this->creeLe; }
    public function getMajLe(): \DateTimeImmutable { return $this->majLe; }
    public function toucher(): self { $this->majLe = new \DateTimeImmutable('now', new \DateTimeZone('UTC')); return $this; }
    public function contientLot(): bool { return $this->lot !== null; }
    public function getPoidsDispo(): float { return (float) ($this->lot?->getPoidsNetDispo() ?? 0.0); }
    public function getLibelleComplet(): string { return $this->nom . ($this->lot !== null ? ' · lot ' . $this->lot->getNumeroLot() : ''); }
}
