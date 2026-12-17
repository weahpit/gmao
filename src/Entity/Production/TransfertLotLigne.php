<?php

namespace App\Entity\Production;

use App\Entity\Logistique\Magasin;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Ligne d'une fiche de transfert : un lot et le poids à stocker ou à empoter.
 */
#[ORM\Entity]
#[ORM\Table(name: 'production.transfert_lot_ligne')]
class TransfertLotLigne
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: TransfertLot::class, inversedBy: 'lignes')]
    #[ORM\JoinColumn(name: 'transfert_id', nullable: false, onDelete: 'CASCADE')]
    private TransfertLot $transfert;

    #[ORM\ManyToOne(targetEntity: Lot::class)]
    #[ORM\JoinColumn(name: 'lot_id', nullable: false, onDelete: 'RESTRICT')]
    private Lot $lot;

    #[ORM\ManyToOne(targetEntity: Magasin::class)]
    #[ORM\JoinColumn(name: 'destination_magasin_id', nullable: true, onDelete: 'RESTRICT')]
    private ?Magasin $destinationMagasin = null;

    #[ORM\ManyToOne(targetEntity: CasierMagasin::class)]
    #[ORM\JoinColumn(name: 'destination_casier_id', nullable: true, onDelete: 'RESTRICT')]
    private ?CasierMagasin $destinationCasier = null;

    #[ORM\Column(name: 'lot_numero', length: 40)]
    private string $lotNumero = '';

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $produit = null;

    #[ORM\Column(name: 'poids_kg', type: 'float')]
    private float $poidsKg = 0.0;

    #[ORM\Column(name: 'execute_le', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $executeLe = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $detail = null;

    public function __construct()
    {
        $this->id = Uuid::v4();
    }

    public function getId(): Uuid { return $this->id; }
    public function getTransfert(): TransfertLot { return $this->transfert; }
    public function setTransfert(TransfertLot $transfert): self { $this->transfert = $transfert; return $this; }
    public function getLot(): Lot { return $this->lot; }
    public function setLot(Lot $lot): self { $this->lot = $lot; return $this; }
    public function getDestinationMagasin(): ?Magasin { return $this->destinationMagasin; }
    public function setDestinationMagasin(?Magasin $magasin): self { $this->destinationMagasin = $magasin; return $this; }
    public function getDestinationCasier(): ?CasierMagasin { return $this->destinationCasier; }
    public function setDestinationCasier(?CasierMagasin $casier): self { $this->destinationCasier = $casier; return $this; }
    public function getLotNumero(): string { return $this->lotNumero; }
    public function setLotNumero(string $numero): self { $this->lotNumero = $numero; return $this; }
    public function getProduit(): ?string { return $this->produit; }
    public function setProduit(?string $produit): self { $this->produit = $produit; return $this; }
    public function getPoidsKg(): float { return $this->poidsKg; }
    public function setPoidsKg(float $poids): self { $this->poidsKg = $poids; return $this; }
    public function getExecuteLe(): ?\DateTimeImmutable { return $this->executeLe; }
    public function getDetail(): ?array { return $this->detail; }

    public function marquerExecute(array $detail): self
    {
        $this->executeLe = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->detail = $detail;

        return $this;
    }
}
