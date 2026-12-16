<?php

namespace App\Entity\Production;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Journal append-only du magasinage : entrées, sorties et déplacements de lots
 * entre casiers. Sert aussi au calcul de la disponibilité à une date passée.
 */
#[ORM\Entity]
#[ORM\Table(name: 'production.magasin_casier_journal')]
#[ORM\Index(name: 'IDX_MAG_CASIER_JOURNAL_DATE', columns: ['cree_le'])]
class JournalCasierMagasin
{
    public const ENTREE = 'ENTREE';
    public const SORTIE = 'SORTIE';
    public const DEPLACEMENT = 'DEPLACEMENT';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: CasierMagasin::class)]
    #[ORM\JoinColumn(name: 'casier_id', nullable: true, onDelete: 'CASCADE')]
    private ?CasierMagasin $casier = null;

    #[ORM\Column(name: 'casier_nom', length: 40)]
    private string $casierNom = '';

    #[ORM\ManyToOne(targetEntity: Lot::class)]
    #[ORM\JoinColumn(name: 'lot_id', nullable: true, onDelete: 'SET NULL')]
    private ?Lot $lot = null;

    #[ORM\Column(name: 'lot_numero', length: 40, nullable: true)]
    private ?string $lotNumero = null;

    #[ORM\Column(length: 20)]
    private string $action = self::ENTREE;

    #[ORM\Column(name: 'poids_kg', nullable: true)]
    private ?float $poidsKg = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $detail = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $auteur = null;

    #[ORM\Column(name: 'cree_le', type: 'datetime_immutable')]
    private \DateTimeImmutable $creeLe;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->creeLe = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): Uuid { return $this->id; }
    public function getCasier(): ?CasierMagasin { return $this->casier; }
    public function setCasier(?CasierMagasin $casier): self { $this->casier = $casier; return $this; }
    public function getCasierNom(): string { return $this->casierNom; }
    public function setCasierNom(string $nom): self { $this->casierNom = $nom; return $this; }
    public function getLot(): ?Lot { return $this->lot; }
    public function setLot(?Lot $lot): self { $this->lot = $lot; return $this; }
    public function getLotNumero(): ?string { return $this->lotNumero; }
    public function setLotNumero(?string $numero): self { $this->lotNumero = $numero; return $this; }
    public function getAction(): string { return $this->action; }
    public function setAction(string $action): self { $this->action = $action; return $this; }
    public function getPoidsKg(): ?float { return $this->poidsKg; }
    public function setPoidsKg(?float $poids): self { $this->poidsKg = $poids; return $this; }
    public function getDetail(): ?array { return $this->detail; }
    public function setDetail(?array $detail): self { $this->detail = $detail; return $this; }
    public function getAuteur(): ?string { return $this->auteur; }
    public function setAuteur(?string $auteur): self { $this->auteur = $auteur; return $this; }
    public function getCreeLe(): \DateTimeImmutable { return $this->creeLe; }
}
