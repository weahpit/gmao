<?php

namespace App\Entity\Production;

use App\Entity\Logistique\Dossier;
use App\Entity\Logistique\Magasin;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Fiche de transfert de lots : préparation par le magasinier, validation par
 * la Direction Logistique ou la Direction Générale, puis exécution
 * (stockage dans un casier ou empotage sur un ordre de transport).
 */
#[ORM\Entity]
#[ORM\Table(name: 'production.transfert_lot')]
class TransfertLot
{
    public const STOCKAGE = 'STOCKAGE';
    public const EMPOTAGE = 'EMPOTAGE';

    public const TYPES = [
        self::STOCKAGE => 'Stockage en casier',
        self::EMPOTAGE => 'Empotage sur un ordre de transport',
    ];

    public const BROUILLON = 'BROUILLON';
    public const EN_ATTENTE = 'EN_ATTENTE';
    public const VALIDE = 'VALIDE';
    public const REFUSE = 'REFUSE';
    public const EXECUTE = 'EXECUTE';

    public const STATUTS = [
        self::BROUILLON => 'Brouillon',
        self::EN_ATTENTE => 'En attente de validation',
        self::VALIDE => 'Validée',
        self::REFUSE => 'Refusée',
        self::EXECUTE => 'Exécutée',
    ];

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 40, unique: true)]
    private string $numero = '';

    #[ORM\Column(length: 20)]
    private string $type = self::STOCKAGE;

    #[ORM\Column(length: 20)]
    private string $statut = self::BROUILLON;

    #[ORM\ManyToOne(targetEntity: Magasin::class)]
    #[ORM\JoinColumn(name: 'magasin_source_id', nullable: false, onDelete: 'RESTRICT')]
    private Magasin $magasinSource;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $commentaire = null;

    #[ORM\ManyToOne(targetEntity: CasierMagasin::class)]
    #[ORM\JoinColumn(name: 'destination_casier_id', nullable: true, onDelete: 'SET NULL')]
    private ?CasierMagasin $destinationCasier = null;

    #[ORM\ManyToOne(targetEntity: Dossier::class)]
    #[ORM\JoinColumn(name: 'destination_dossier_id', nullable: true, onDelete: 'SET NULL')]
    private ?Dossier $destinationDossier = null;

    #[ORM\Column(name: 'cree_par', length: 180)]
    private string $creePar = '';

    #[ORM\Column(name: 'cree_le', type: 'datetime_immutable')]
    private \DateTimeImmutable $creeLe;

    #[ORM\Column(name: 'soumis_par', length: 180, nullable: true)]
    private ?string $soumisPar = null;

    #[ORM\Column(name: 'soumis_le', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $soumisLe = null;

    #[ORM\Column(name: 'valide_par', length: 180, nullable: true)]
    private ?string $validePar = null;

    #[ORM\Column(name: 'valide_le', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $valideLe = null;

    #[ORM\Column(name: 'commentaire_validation', type: 'text', nullable: true)]
    private ?string $commentaireValidation = null;

    #[ORM\Column(name: 'execute_par', length: 180, nullable: true)]
    private ?string $executePar = null;

    #[ORM\Column(name: 'execute_le', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $executeLe = null;

    /** @var Collection<int,TransfertLotLigne> */
    #[ORM\OneToMany(mappedBy: 'transfert', targetEntity: TransfertLotLigne::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $lignes;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->creeLe = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->lignes = new ArrayCollection();
    }

    public function getId(): Uuid { return $this->id; }
    public function getNumero(): string { return $this->numero; }
    public function setNumero(string $numero): self { $this->numero = $numero; return $this; }
    public function getType(): string { return $this->type; }
    public function setType(string $type): self { $this->type = array_key_exists($type, self::TYPES) ? $type : self::STOCKAGE; return $this; }
    public function getTypeLibelle(): string { return self::TYPES[$this->type] ?? $this->type; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): self { $this->statut = $statut; return $this; }
    public function getStatutLibelle(): string { return self::STATUTS[$this->statut] ?? $this->statut; }
    public function getMagasinSource(): Magasin { return $this->magasinSource; }
    public function setMagasinSource(Magasin $magasin): self { $this->magasinSource = $magasin; return $this; }
    public function getCommentaire(): ?string { return $this->commentaire; }
    public function setCommentaire(?string $commentaire): self { $this->commentaire = $commentaire; return $this; }
    public function getDestinationCasier(): ?CasierMagasin { return $this->destinationCasier; }
    public function setDestinationCasier(?CasierMagasin $casier): self { $this->destinationCasier = $casier; return $this; }
    public function getDestinationDossier(): ?Dossier { return $this->destinationDossier; }
    public function setDestinationDossier(?Dossier $dossier): self { $this->destinationDossier = $dossier; return $this; }
    public function getCreePar(): string { return $this->creePar; }
    public function setCreePar(string $auteur): self { $this->creePar = $auteur; return $this; }
    public function getCreeLe(): \DateTimeImmutable { return $this->creeLe; }
    public function getSoumisPar(): ?string { return $this->soumisPar; }
    public function getSoumisLe(): ?\DateTimeImmutable { return $this->soumisLe; }
    public function getValidePar(): ?string { return $this->validePar; }
    public function getValideLe(): ?\DateTimeImmutable { return $this->valideLe; }
    public function getCommentaireValidation(): ?string { return $this->commentaireValidation; }
    public function getExecutePar(): ?string { return $this->executePar; }
    public function getExecuteLe(): ?\DateTimeImmutable { return $this->executeLe; }

    /** @return Collection<int,TransfertLotLigne> */
    public function getLignes(): Collection { return $this->lignes; }

    public function addLigne(TransfertLotLigne $ligne): self
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setTransfert($this);
        }

        return $this;
    }

    public function getPoidsTotal(): float
    {
        $total = 0.0;
        foreach ($this->lignes as $ligne) {
            $total += (float) $ligne->getPoidsKg();
        }

        return $total;
    }

    public function marquerSoumis(string $auteur): self
    {
        $this->statut = self::EN_ATTENTE;
        $this->soumisPar = $auteur;
        $this->soumisLe = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return $this;
    }

    public function marquerValidation(bool $valide, string $auteur, ?string $commentaire): self
    {
        $this->statut = $valide ? self::VALIDE : self::REFUSE;
        $this->validePar = $auteur;
        $this->valideLe = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->commentaireValidation = $commentaire;

        return $this;
    }

    public function remettreEnBrouillon(): self
    {
        $this->statut = self::BROUILLON;
        $this->soumisPar = null;
        $this->soumisLe = null;
        $this->validePar = null;
        $this->valideLe = null;
        $this->commentaireValidation = null;

        return $this;
    }

    public function estModifiable(): bool
    {
        return in_array($this->statut, [self::BROUILLON, self::REFUSE], true);
    }

    public function estEnAttente(): bool
    {
        return $this->statut === self::EN_ATTENTE;
    }

    public function estValide(): bool
    {
        return $this->statut === self::VALIDE;
    }
}
