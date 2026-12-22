<?php
namespace App\Entity\Gmao;
use App\Entity\Maintenance\Organe;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name: 'gmao_dossier', schema: 'maintenance')]
#[ORM\Index(name: 'gm_dossier_statut_date', columns: ['statut','fin_prevue'])]
#[ORM\Index(name: 'gm_dossier_equipement', columns: ['equipement_id'])]
#[ORM\Index(name: 'gm_dossier_demandeur', columns: ['demandeur','created_at'])]
final class Dossier
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'uuid', unique: true)]
    private Uuid $id;
    #[ORM\OneToOne(targetEntity: \App\Entity\Maintenance\FicheIntervention::class)]
    #[ORM\JoinColumn(name: 'fiche_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    private ?\App\Entity\Maintenance\FicheIntervention $fiche = null;
    #[ORM\ManyToOne(targetEntity: \App\Entity\Equipement::class)]
    #[ORM\JoinColumn(name: 'equipement_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    private ?\App\Entity\Equipement $equipement = null;
    /** Machine du parc machines ciblée par l'intervention (facultative). */
    #[ORM\ManyToOne(targetEntity: \App\Entity\Equipement::class)]
    #[ORM\JoinColumn(name: 'machine_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?\App\Entity\Equipement $machine = null;
    /** Composant / organe de la machine ciblé par l'intervention (facultatif). */
    #[ORM\ManyToOne(targetEntity: Organe::class)]
    #[ORM\JoinColumn(name: 'organe_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Organe $organe = null;
    #[ORM\OneToOne(targetEntity: \App\Entity\AlerteAnomalie::class)]
    #[ORM\JoinColumn(name: 'alerte_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    private ?\App\Entity\AlerteAnomalie $alerte = null;
    #[ORM\Column(name: 'reference', type: 'string', length: 50, unique: true)]
    private string $reference = '';
    #[ORM\Column(name: 'sujet', type: 'string', length: 255)]
    private string $sujet = '';
    #[ORM\Column(name: 'description', type: 'text')]
    private string $description = '';
    #[ORM\Column(name: 'statut', type: 'string', length: 24)]
    private string $statut = 'DEMANDE';
    #[ORM\Column(name: 'priorite', type: 'string', length: 20)]
    private string $priorite = 'NORMALE';
    #[ORM\Column(name: 'type', type: 'string', length: 20)]
    private string $type = 'CORRECTIF';
    #[ORM\Column(name: 'demandeur', type: 'string', length: 255)]
    private string $demandeur = '';
    #[ORM\Column(name: 'service', type: 'string', length: 255)]
    private string $service = '';
    #[ORM\Column(name: 'techniciens', type: 'json')]
    private array $techniciens = [];
    #[ORM\Column(name: 'debut_prevu', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $debutPrevu = null;
    #[ORM\Column(name: 'fin_prevue', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $finPrevue = null;
    #[ORM\Column(name: 'debut_reel', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $debutReel = null;
    #[ORM\Column(name: 'fin_reelle', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $finReelle = null;
    #[ORM\Column(name: 'arret_minutes', type: 'integer')]
    private int $arretMinutes = 0;
    #[ORM\Column(name: 'cause', type: 'text')]
    private string $cause = '';
    #[ORM\Column(name: 'compte_rendu', type: 'text')]
    private string $compteRendu = '';
    #[ORM\Column(name: 'validation_par', type: 'string', length: 255, nullable: true)]
    private ?string $validationPar = null;
    #[ORM\Column(name: 'validation_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $validationAt = null;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;
    public function __construct() { $this->id = Uuid::v7(); $this->createdAt = new \DateTimeImmutable(); }
    public function getId(): Uuid { return $this->id; }
    public function getFiche(): ?\App\Entity\Maintenance\FicheIntervention { return $this->fiche; }
    public function setFiche(?\App\Entity\Maintenance\FicheIntervention $value): self { $this->fiche = $value; return $this; }
    public function getEquipement(): ?\App\Entity\Equipement { return $this->equipement; }
    public function setEquipement(?\App\Entity\Equipement $value): self { $this->equipement = $value; return $this; }
    public function getMachine(): ?\App\Entity\Equipement { return $this->machine; }
    public function setMachine(?\App\Entity\Equipement $value): self { $this->machine = $value; return $this; }
    public function getOrgane(): ?Organe { return $this->organe; }
    public function setOrgane(?Organe $value): self { $this->organe = $value; return $this; }
    /** Cible lisible : machine prioritaire, sinon équipement historique, sinon pièce PDR. */
    public function getCiblePrincipale(): ?\App\Entity\Equipement { return $this->machine ?: $this->equipement; }
    public function getAlerte(): ?\App\Entity\AlerteAnomalie { return $this->alerte; }
    public function setAlerte(?\App\Entity\AlerteAnomalie $value): self { $this->alerte = $value; return $this; }
    public function getReference(): string { return $this->reference; }
    public function setReference(string $value): self { $this->reference = $value; return $this; }
    public function getSujet(): string { return $this->sujet; }
    public function setSujet(string $value): self { $this->sujet = $value; return $this; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $value): self { $this->description = $value; return $this; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $value): self { $this->statut = $value; return $this; }
    public function getPriorite(): string { return $this->priorite; }
    public function setPriorite(string $value): self { $this->priorite = $value; return $this; }
    public function getType(): string { return $this->type; }
    public function setType(string $value): self { $this->type = $value; return $this; }
    public function getDemandeur(): string { return $this->demandeur; }
    public function setDemandeur(string $value): self { $this->demandeur = $value; return $this; }
    public function getService(): string { return $this->service; }
    public function setService(string $value): self { $this->service = $value; return $this; }
    public function getTechniciens(): array { return $this->techniciens; }
    public function setTechniciens(array $value): self { $this->techniciens = $value; return $this; }
    public function getDebutPrevu(): ?\DateTimeImmutable { return $this->debutPrevu; }
    public function setDebutPrevu(?\DateTimeImmutable $value): self { $this->debutPrevu = $value; return $this; }
    public function getFinPrevue(): ?\DateTimeImmutable { return $this->finPrevue; }
    public function setFinPrevue(?\DateTimeImmutable $value): self { $this->finPrevue = $value; return $this; }
    public function getDebutReel(): ?\DateTimeImmutable { return $this->debutReel; }
    public function setDebutReel(?\DateTimeImmutable $value): self { $this->debutReel = $value; return $this; }
    public function getFinReelle(): ?\DateTimeImmutable { return $this->finReelle; }
    public function setFinReelle(?\DateTimeImmutable $value): self { $this->finReelle = $value; return $this; }
    public function getArretMinutes(): int { return $this->arretMinutes; }
    public function setArretMinutes(int $value): self { $this->arretMinutes = $value; return $this; }
    public function getCause(): string { return $this->cause; }
    public function setCause(string $value): self { $this->cause = $value; return $this; }
    public function getCompteRendu(): string { return $this->compteRendu; }
    public function setCompteRendu(string $value): self { $this->compteRendu = $value; return $this; }
    public function getValidationPar(): ?string { return $this->validationPar; }
    public function setValidationPar(?string $value): self { $this->validationPar = $value; return $this; }
    public function getValidationAt(): ?\DateTimeImmutable { return $this->validationAt; }
    public function setValidationAt(?\DateTimeImmutable $value): self { $this->validationAt = $value; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $value): self { $this->createdAt = $value; return $this; }

    public function getStatutLabel(): string { return self::STATUTS[$this->statut] ?? $this->statut; }
    public function getEditable(): bool { return !in_array($this->statut, ['CLOTUREE', 'REJETEE'], true); }
    public const STATUTS = ['DEMANDE'=>'Demande', 'ACCEPTEE'=>'Acceptée', 'PLANIFIEE'=>'Planifiée', 'EN_COURS'=>'En cours', 'SUSPENDUE'=>'Suspendue', 'A_VALIDER'=>'À valider', 'CLOTUREE'=>'Clôturée', 'REJETEE'=>'Rejetée'];
}
