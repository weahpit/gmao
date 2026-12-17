<?php

namespace App\Entity\Production;

use App\Entity\Logistique\Magasin;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Plan d'un magasin de lots : support graphique (largeur x hauteur) sur
 * lequel sont dessinés les casiers. Un seul plan par magasin.
 */
#[ORM\Entity]
#[ORM\Table(name: 'production.magasin_plan')]
class MagasinPlan
{
    public const TYPES = [
        'FEVES' => 'Fèves',
        'MASSE' => 'Masse',
        'BEURRE' => 'Beurre',
        'TOURTEAU' => 'Tourteaux',
        'AUTRE' => 'Autre',
    ];

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Magasin::class)]
    #[ORM\JoinColumn(name: 'magasin_id', nullable: false, unique: true, onDelete: 'CASCADE')]
    private Magasin $magasin;

    #[ORM\Column(name: 'type_magasin', length: 20)]
    private string $typeMagasin = 'FEVES';

    #[ORM\Column(length: 120)]
    private string $titre = '';

    #[ORM\Column]
    private int $largeur = 1600;

    #[ORM\Column]
    private int $hauteur = 1000;

    #[ORM\Column(name: 'largeur_defaut')]
    private int $largeurDefaut = 1000;

    #[ORM\Column(name: 'hauteur_defaut')]
    private int $hauteurDefaut = 800;

    #[ORM\Column(name: 'rayon_defaut')]
    private int $rayonDefaut = 8;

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
    public function getMagasin(): Magasin { return $this->magasin; }
    public function setMagasin(Magasin $magasin): self { $this->magasin = $magasin; return $this; }
    public function getTypeMagasin(): string { return $this->typeMagasin; }
    public function setTypeMagasin(string $type): self { $this->typeMagasin = array_key_exists($type, self::TYPES) ? $type : 'AUTRE'; return $this; }
    public function getTypeLibelle(): string { return self::TYPES[$this->typeMagasin] ?? self::TYPES['AUTRE']; }
    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): self { $this->titre = $titre; return $this; }
    public function getLargeur(): int { return $this->largeur; }
    public function setLargeur(int $largeur): self { $this->largeur = $largeur; return $this; }
    public function getHauteur(): int { return $this->hauteur; }
    public function setHauteur(int $hauteur): self { $this->hauteur = $hauteur; return $this; }
    public function getLargeurDefaut(): int { return $this->largeurDefaut; }
    public function setLargeurDefaut(int $largeur): self { $this->largeurDefaut = $largeur; return $this; }
    public function getHauteurDefaut(): int { return $this->hauteurDefaut; }
    public function setHauteurDefaut(int $hauteur): self { $this->hauteurDefaut = $hauteur; return $this; }
    public function getRayonDefaut(): int { return $this->rayonDefaut; }
    public function setRayonDefaut(int $rayon): self { $this->rayonDefaut = $rayon; return $this; }
    public function getCreeLe(): \DateTimeImmutable { return $this->creeLe; }
    public function getMajLe(): \DateTimeImmutable { return $this->majLe; }
    public function toucher(): self { $this->majLe = new \DateTimeImmutable('now', new \DateTimeZone('UTC')); return $this; }
}
