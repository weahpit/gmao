<?php

namespace App\Entity\Stock;

use App\Repository\Stock\DechargementCacaoRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Dechargement de cacao : un bon de dechargement (un camion) tel qu'il figure
 * dans le fichier Excel/CSV d'exploitation.
 *
 * Les lignes importees proviennent du modele officiel :
 *   Code | Date | Site | Produit | Cooperative | Immat | Transporteur |
 *   Nbre Sacs | PoidsNet | Statut | Date de Dechargement | Obersavation |
 *   PNP | Traitant | Categorie
 *
 * Le champ `code` (numero de bon, ex. SC101389-2025-2-15) est la cle
 * metier : il est UNIQUE, ce qui garantit qu'un meme bon ne peut pas etre
 * enregistre deux fois, meme si deux utilisateurs importent le meme fichier.
 */
#[ORM\Entity(repositoryClass: DechargementCacaoRepository::class)]
#[ORM\Table(name: 'stock_dechargement_cacao')]
#[ORM\UniqueConstraint(name: 'uniq_dechargement_code', columns: ['code'])]
#[ORM\Index(name: 'idx_dechargement_site', columns: ['site_dechargement'])]
#[ORM\Index(name: 'idx_dechargement_refoule', columns: ['refoule'])]
#[ORM\Index(name: 'idx_dechargement_date', columns: ['date_bon'])]
#[ORM\Index(name: 'idx_dechargement_coop', columns: ['cooperative'])]
class DechargementCacao
{
    public const STATUTS = ['ACCEPTE'=>'Accepté','ANNULE'=>'Annulé','REFOULE'=>'Refoulé'];
    #[ORM\ManyToOne(targetEntity: NatureCacao::class)]
    #[ORM\JoinColumn(name: 'nature_id', nullable: true, onDelete: 'RESTRICT')]
    private ?NatureCacao $nature = null;
    #[ORM\Column(name: 'nb_sacs_acceptes', nullable: true)]
    private ?int $nbSacsAcceptes = null;
    #[ORM\Column(name: 'ticket_pesee', length: 100, nullable: true)]
    private ?string $ticketPesee = null;
    #[ORM\Column(name: 'statut_origine', length: 120, nullable: true)]
    private ?string $statutOrigine = null;

    public const CONFORMITES_UE = ['EURD'=>'EURD','NON EURD'=>'NON EURD'];
    #[ORM\Column(name: 'conformite_ue', length: 20, nullable: true)]
    private ?string $conformiteUe = null;
    public function getConformiteUe(): ?string { return $this->conformiteUe; }
    public function setConformiteUe(?string $v): static {
        $v = $v === null ? null : mb_strtoupper(trim($v));
        if ($v === '') $v = null;
        if ($v !== null && !isset(self::CONFORMITES_UE[$v])) throw new \InvalidArgumentException('Conformité UE attendue : EURD ou NON EURD.');
        $this->conformiteUe = $v; return $this;
    }

    public const SOURCE_IMPORT = 'IMPORT_XLS';
    public const SOURCE_SAISIE = 'SAISIE';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    /** Numero de bon de chargement / dechargement (cle metier). */
    #[ORM\Column(length: 60, unique: true)]
    private ?string $code = null;

    /** Date du bon (date de chargement / depart). */
    #[ORM\Column(name: 'date_bon', type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $dateBon = null;

    /** Site saisi dans le fichier historique (colonne Site). */
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $site = null;

    /** Site physique de déchargement, distinct du libellé libre du fichier. */
    #[ORM\Column(name: 'site_dechargement', length: 50, nullable: true)]
    private ?string $siteDechargement = null;

    /** Camion refusé/refoulé : exclu des nouveaux ordres d'usinage. */
    #[ORM\Column(nullable: false, options: ['default' => false])]
    private bool $refoule = false;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $produit = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $cooperative = null;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $immatriculation = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $transporteur = null;

    #[ORM\Column(name: 'nbre_sacs', nullable: true)]
    private ?int $nbreSacs = null;

    #[ORM\Column(name: 'poids_net', type: Types::FLOAT, nullable: true)]
    private ?float $poidsNet = null;

    /** Statut brut du fichier (ex. "Accepte(05/12/2025)"). */
    #[ORM\Column(length: 120, nullable: true)]
    private ?string $statut = null;

    #[ORM\Column(name: 'date_dechargement', type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $dateDechargement = null;

    /** Observation (colonne "Obersavation" du fichier). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $observation = null;

    /** Poids net pondere / PNP. */
    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    private ?float $pnp = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $traitant = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $categorie = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $source = null;

    /** Empreinte de l'import ayant cree la ligne (tracabilite). */
    #[ORM\Column(name: 'import_uuid', length: 100, nullable: true)]
    private ?string $importUuid = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(name: 'created_by', length: 180, nullable: true)]
    private ?string $createdBy = null;

    #[ORM\Column(name: 'updated_by', length: 180, nullable: true)]
    private ?string $updatedBy = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?Uuid { return $this->id; }

    public function getCode(): ?string { return $this->code; }
    public function setCode(?string $v): static { $this->code = $v; return $this; }

    public function getDateBon(): ?\DateTimeInterface { return $this->dateBon; }
    public function setDateBon(?\DateTimeInterface $v): static { $this->dateBon = self::enMutable($v); return $this; }

    public function getSite(): ?string { return $this->site; }
    public function setSite(?string $v): static { $this->site = $v; return $this; }

    public function getSiteDechargement(): ?string { return $this->siteDechargement; }
    public function setSiteDechargement(?string $v): static { $this->siteDechargement = $v !== null ? mb_strtoupper(trim($v)) : null; return $this; }
    public function isRefoule(): bool { return $this->getStatutNormalise() === 'REFOULE'; }
    public function setRefoule(bool $v): static { $this->refoule = $v; return $this; }

    public function getProduit(): ?string { return $this->produit; }
    public function setProduit(?string $v): static { $this->produit = $v; return $this; }

    public function getCooperative(): ?string { return $this->cooperative; }
    public function setCooperative(?string $v): static { $this->cooperative = $v; return $this; }

    public function getImmatriculation(): ?string { return $this->immatriculation; }
    public function setImmatriculation(?string $v): static { $this->immatriculation = $v; return $this; }

    public function getTransporteur(): ?string { return $this->transporteur; }
    public function setTransporteur(?string $v): static { $this->transporteur = $v; return $this; }

    public function getNbreSacs(): ?int { return $this->nbreSacs; }
    public function setNbreSacs(?int $v): static { $this->nbreSacs = $v; return $this; }

    public function getPoidsNet(): ?float { return $this->poidsNet; }
    public function setPoidsNet(?float $v): static { $this->poidsNet = $v; return $this; }

    public function getStatut(): ?string { return $this->statut; }
    public function setStatut(?string $v): static {
        $s = self::normaliserStatut($v);
        if ($s === null) throw new \InvalidArgumentException('Statut attendu : ACCEPTE, ANNULE ou REFOULE.');
        if ($this->statut !== null && $this->statutOrigine === null && $this->statut !== $s) $this->statutOrigine=$this->statut;
        $this->statut=$s; $this->refoule=$s==='REFOULE'; return $this;
    }
    public static function normaliserStatut(?string $v): ?string {
        $s=strtr(mb_strtoupper(trim($v??'')),['É'=>'E','È'=>'E','Ê'=>'E','À'=>'A']);
        foreach (array_keys(self::STATUTS) as $code) if (preg_match('/^'.$code.'(?:$|[^A-Z])/u',$s)) return $code;
        return null;
    }
    public function getStatutNormalise(): ?string { return $this->refoule ? 'REFOULE' : self::normaliserStatut($this->statut); }
    public function isEligibleUsinage(): bool { return $this->getStatutNormalise()==='ACCEPTE'; }
    public function getNature(): ?NatureCacao { return $this->nature; }
    public function setNature(?NatureCacao $v): static { $this->nature=$v; return $this; }
    public function getNbSacsAcceptes(): ?int { return $this->nbSacsAcceptes; }
    public function setNbSacsAcceptes(?int $v): static { $this->nbSacsAcceptes=$v; return $this; }
    public function getTicketPesee(): ?string { return $this->ticketPesee; }
    public function setTicketPesee(?string $v): static { $this->ticketPesee=$v; return $this; }

    public function getDateDechargement(): ?\DateTimeInterface { return $this->dateDechargement; }
    public function setDateDechargement(?\DateTimeInterface $v): static { $this->dateDechargement = self::enMutable($v); return $this; }

    public function getObservation(): ?string { return $this->observation; }
    public function setObservation(?string $v): static { $this->observation = $v; return $this; }

    public function getPnp(): ?float { return $this->pnp; }
    public function setPnp(?float $v): static { $this->pnp = $v; return $this; }

    public function getTraitant(): ?string { return $this->traitant; }
    public function setTraitant(?string $v): static { $this->traitant = $v; return $this; }

    public function getCategorie(): ?string { return $this->categorie; }
    public function setCategorie(?string $v): static { $this->categorie = $v; return $this; }

    public function getSource(): ?string { return $this->source; }
    public function setSource(?string $v): static { $this->source = $v; return $this; }

    public function getImportUuid(): ?string { return $this->importUuid; }
    public function setImportUuid(?string $v): static { $this->importUuid = $v; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(?\DateTimeImmutable $v): static { $this->createdAt = $v; return $this; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(?\DateTimeImmutable $v): static { $this->updatedAt = $v; return $this; }

    public function touch(): static { $this->updatedAt = new \DateTimeImmutable(); return $this; }

    public function getCreatedBy(): ?string { return $this->createdBy; }
    public function setCreatedBy(?string $v): static { $this->createdBy = $v; return $this; }

    public function getUpdatedBy(): ?string { return $this->updatedBy; }
    public function setUpdatedBy(?string $v): static { $this->updatedBy = $v; return $this; }

    /**
     * Les colonnes de date du dechargement sont de type "mutable" : on convertit
     * systématiquement la valeur reçue (DateTimeImmutable, DateTimeInterface...)
     * pour éviter l'erreur de conversion côté Doctrine.
     */
    private static function enMutable(?\DateTimeInterface $v): ?\DateTime
    {
        if ($v === null) {
            return null;
        }

        if ($v instanceof \DateTime) {
            return $v;
        }

        return \DateTime::createFromInterface($v);
    }
}
