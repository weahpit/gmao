<?php

namespace App\Entity;

use App\Entity\Maintenance\CategorieMachine;
use App\Entity\Maintenance\ConstructeurMachine;
use App\Entity\Maintenance\FicheIntervention;
use App\Entity\Maintenance\NatureMachine;
use App\Entity\Maintenance\MachineDocument;
use App\Entity\Maintenance\MachineTypologie;
use App\Entity\Maintenance\Organe;
use App\Repository\EquipementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: EquipementRepository::class)]
class Equipement
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\Column(length: 20)]
    private ?string $code = null;

    #[ORM\ManyToOne(inversedBy: 'machines')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Site $site = null;

    #[ORM\ManyToOne(inversedBy: 'machines')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Atelier $atelier = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'categorie_machine_id', nullable: true, onDelete: 'SET NULL')]
    private ?CategorieMachine $categorieMachine = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'nature_machine_id', nullable: true, onDelete: 'SET NULL')]
    private ?NatureMachine $natureMachine = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'constructeur_machine_id', nullable: true, onDelete: 'SET NULL')]
    private ?ConstructeurMachine $constructeurMachine = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    #[ORM\Column(name: 'fiche_technique', type: Types::TEXT, nullable: true)]
    private ?string $fiche_technique = null;

    #[ORM\Column(name: 'annee_mise_service', nullable: true)]
    private ?int $annee_mise_service = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $constructeur = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $puissance = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $capacite = null;

    #[ORM\Column(name: 'localisation_precise', length: 255, nullable: true)]
    private ?string $localisation_precise = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $actif = true;

    #[ORM\Column(name: 'date_derniere_maintenance', type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTime $date_derniere_maintenance = null;

    #[ORM\ManyToOne(inversedBy: 'equipements')]
    private ?Marque $marque = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $modele = null;

    #[ORM\ManyToOne(inversedBy: 'equipements')]
    private ?Fournisseur $code_fournisseur = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $numero_serie = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTime $date_entree = null;

    #[ORM\ManyToOne(inversedBy: 'equipements')]
    private ?TypeEquipement $type_unicite = null;

    #[ORM\Column(nullable: true)]
    private ?float $stock_initial = null;

    #[ORM\Column(nullable: true)]
    private ?float $stock_actuel = null;

    #[ORM\Column(nullable: true)]
    private ?float $stock_final = null;

    #[ORM\ManyToOne(inversedBy: 'equipements')]
    private ?EtatEquipement $etat = null;

    #[ORM\ManyToOne(inversedBy: 'equipements')]
    private ?Criticite $criticite = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\ManyToOne(inversedBy: 'equipements')]
    private ?NatureEquipement $nature = null;

    #[ORM\ManyToOne(inversedBy: 'equipements')]
    private ?EquipementType $code_equipement_type = null;

    /**
     * @var Collection<int, MouvementEquipement>
     */
    #[ORM\OneToMany(targetEntity: MouvementEquipement::class, mappedBy: 'code_equipement')]
    private Collection $mouvementEquipements;

    /**
     * @var Collection<int, FicheIntervention>
     */
    #[ORM\OneToMany(targetEntity: FicheIntervention::class, mappedBy: 'equipement')]
    private Collection $ficheInterventions;

    #[ORM\Column(nullable: true)]
    private ?int $qte = null;

    #[ORM\Column(nullable: true)]
    private ?int $seuil = null;

    /**
     * @var Collection<int, Organe>
     */
    #[ORM\OneToMany(targetEntity: Organe::class, mappedBy: 'machine')]
    private Collection $organes;

    /**
     * @var Collection<int, MachineDocument>
     */
    #[ORM\OneToMany(targetEntity: MachineDocument::class, mappedBy: 'machine')]
    private Collection $documents;

    /**
     * @var Collection<int, MachineTypologie>
     */
    #[ORM\OneToMany(targetEntity: MachineTypologie::class, mappedBy: 'machine')]
    private Collection $typologies;

    public function __construct()
    {
        $this->mouvementEquipements = new ArrayCollection();
        $this->ficheInterventions = new ArrayCollection();
        $this->organes = new ArrayCollection();
        $this->documents = new ArrayCollection();
        $this->typologies = new ArrayCollection();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getMarque(): ?Marque
    {
        return $this->marque;
    }

    public function setMarque(?Marque $marque): static
    {
        $this->marque = $marque;

        return $this;
    }

    public function getModele(): ?string
    {
        return $this->modele;
    }

    public function setModele(?string $modele): static
    {
        $this->modele = $modele;

        return $this;
    }

    public function getCodeFournisseur(): ?Fournisseur
    {
        return $this->code_fournisseur;
    }

    public function setCodeFournisseur(?Fournisseur $code_fournisseur): static
    {
        $this->code_fournisseur = $code_fournisseur;

        return $this;
    }

    public function getNumeroSerie(): ?string
    {
        return $this->numero_serie;
    }

    public function setNumeroSerie(?string $numero_serie): static
    {
        $this->numero_serie = $numero_serie;

        return $this;
    }

    public function getDateEntree(): ?\DateTime
    {
        return $this->date_entree;
    }

    public function setDateEntree(?\DateTime $date_entree): static
    {
        $this->date_entree = $date_entree;

        return $this;
    }

    public function getTypeUnicite(): ?TypeEquipement
    {
        return $this->type_unicite;
    }

    public function setTypeUnicite(?TypeEquipement $type_unicite): static
    {
        $this->type_unicite = $type_unicite;

        return $this;
    }

    public function getStockInitial(): ?float
    {
        return $this->stock_initial;
    }

    public function setStockInitial(?float $stock_initial): static
    {
        $this->stock_initial = $stock_initial;

        return $this;
    }

    public function getStockActuel(): ?float
    {
        return $this->stock_actuel;
    }

    public function setStockActuel(?float $stock_actuel): static
    {
        $this->stock_actuel = $stock_actuel;

        return $this;
    }

    public function getStockFinal(): ?float
    {
        return $this->stock_final;
    }

    public function setStockFinal(?float $stock_final): static
    {
        $this->stock_final = $stock_final;

        return $this;
    }

    public function getEtat(): ?EtatEquipement
    {
        return $this->etat;
    }

    public function setEtat(?EtatEquipement $etat): static
    {
        $this->etat = $etat;

        return $this;
    }

    public function getCriticite(): ?Criticite
    {
        return $this->criticite;
    }

    public function setCriticite(?Criticite $criticite): static
    {
        $this->criticite = $criticite;

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getCategorieMachine(): ?CategorieMachine
    {
        return $this->categorieMachine;
    }

    public function setCategorieMachine(?CategorieMachine $categorieMachine): static
    {
        $this->categorieMachine = $categorieMachine;

        return $this;
    }

    public function getNatureMachine(): ?NatureMachine
    {
        return $this->natureMachine;
    }

    public function setNatureMachine(?NatureMachine $natureMachine): static
    {
        $this->natureMachine = $natureMachine;

        return $this;
    }

    public function getConstructeurMachine(): ?ConstructeurMachine
    {
        return $this->constructeurMachine;
    }

    public function setConstructeurMachine(?ConstructeurMachine $constructeurMachine): static
    {
        $this->constructeurMachine = $constructeurMachine;

        return $this;
    }

    public function getNature(): ?NatureEquipement
    {
        return $this->nature;
    }

    public function setNature(?NatureEquipement $nature): static
    {
        $this->nature = $nature;

        return $this;
    }

    public function getCodeEquipementType(): ?EquipementType
    {
        return $this->code_equipement_type;
    }

    public function setCodeEquipementType(?EquipementType $code_equipement_type): static
    {
        $this->code_equipement_type = $code_equipement_type;

        return $this;
    }

    /**
     * @return Collection<int, MouvementEquipement>
     */
    public function getMouvementEquipements(): Collection
    {
        return $this->mouvementEquipements;
    }

    public function addMouvementEquipement(MouvementEquipement $mouvementEquipement): static
    {
        if (!$this->mouvementEquipements->contains($mouvementEquipement)) {
            $this->mouvementEquipements->add($mouvementEquipement);
            $mouvementEquipement->setCodeEquipement($this);
        }

        return $this;
    }

    public function removeMouvementEquipement(MouvementEquipement $mouvementEquipement): static
    {
        if ($this->mouvementEquipements->removeElement($mouvementEquipement)) {
            // set the owning side to null (unless already changed)
            if ($mouvementEquipement->getCodeEquipement() === $this) {
                $mouvementEquipement->setCodeEquipement(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, FicheIntervention>
     */
    public function getFicheInterventions(): Collection
    {
        return $this->ficheInterventions;
    }

    public function addFicheIntervention(FicheIntervention $ficheIntervention): static
    {
        if (!$this->ficheInterventions->contains($ficheIntervention)) {
            $this->ficheInterventions->add($ficheIntervention);
            $ficheIntervention->setEquipement($this);
        }

        return $this;
    }

    public function removeFicheIntervention(FicheIntervention $ficheIntervention): static
    {
        if ($this->ficheInterventions->removeElement($ficheIntervention)) {
            // set the owning side to null (unless already changed)
            if ($ficheIntervention->getEquipement() === $this) {
                $ficheIntervention->setEquipement(null);
            }
        }

        return $this;
    }

    public function getQte(): ?int
    {
        return $this->qte;
    }

    public function setQte(?int $qte): static
    {
        $this->qte = $qte;

        return $this;
    }

    public function getSeuil(): ?int
    {
        return $this->seuil;
    }

    public function setSeuil(?int $seuil): static
    {
        $this->seuil = $seuil;

        return $this;
    }

    public function getSite(): ?Site
    {
        return $this->site;
    }

    public function setSite(?Site $site): static
    {
        $this->site = $site;

        return $this;
    }

    public function getAtelier(): ?Atelier
    {
        return $this->atelier;
    }

    public function setAtelier(?Atelier $atelier): static
    {
        $this->atelier = $atelier;

        return $this;
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(?string $photo): static
    {
        $this->photo = $photo;

        return $this;
    }

    public function getFicheTechnique(): ?string
    {
        return $this->fiche_technique;
    }

    public function setFicheTechnique(?string $fiche_technique): static
    {
        $this->fiche_technique = $fiche_technique;

        return $this;
    }

    public function getAnneeMiseService(): ?int
    {
        return $this->annee_mise_service;
    }

    public function setAnneeMiseService(?int $annee_mise_service): static
    {
        $this->annee_mise_service = $annee_mise_service;

        return $this;
    }

    public function getConstructeur(): ?string
    {
        return $this->constructeur;
    }

    public function setConstructeur(?string $constructeur): static
    {
        $this->constructeur = $constructeur;

        return $this;
    }

    public function getPuissance(): ?string
    {
        return $this->puissance;
    }

    public function setPuissance(?string $puissance): static
    {
        $this->puissance = $puissance;

        return $this;
    }

    public function getCapacite(): ?string
    {
        return $this->capacite;
    }

    public function setCapacite(?string $capacite): static
    {
        $this->capacite = $capacite;

        return $this;
    }

    public function getLocalisationPrecise(): ?string
    {
        return $this->localisation_precise;
    }

    public function setLocalisationPrecise(?string $localisation_precise): static
    {
        $this->localisation_precise = $localisation_precise;

        return $this;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    public function getDateDerniereMaintenance(): ?\DateTime
    {
        return $this->date_derniere_maintenance;
    }

    public function setDateDerniereMaintenance(?\DateTime $date_derniere_maintenance): static
    {
        $this->date_derniere_maintenance = $date_derniere_maintenance;

        return $this;
    }

    /**
     * @return Collection<int, Organe>
     */
    public function getOrganes(): Collection
    {
        return $this->organes;
    }

    public function addOrgane(Organe $organe): static
    {
        if (!$this->organes->contains($organe)) {
            $this->organes->add($organe);
            $organe->setMachine($this);
        }

        return $this;
    }

    public function removeOrgane(Organe $organe): static
    {
        if ($this->organes->removeElement($organe)) {
            if ($organe->getMachine() === $this) {
                $organe->setMachine(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, MachineDocument>
     */
    public function getDocuments(): Collection
    {
        return $this->documents;
    }

    public function addDocument(MachineDocument $document): static
    {
        if (!$this->documents->contains($document)) {
            $this->documents->add($document);
            $document->setMachine($this);
        }

        return $this;
    }

    public function removeDocument(MachineDocument $document): static
    {
        if ($this->documents->removeElement($document)) {
            if ($document->getMachine() === $this) {
                $document->setMachine(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, MachineTypologie>
     */
    public function getTypologies(): Collection
    {
        return $this->typologies;
    }

    public function addTypologie(MachineTypologie $typologie): static
    {
        if (!$this->typologies->contains($typologie)) {
            $this->typologies->add($typologie);
            $typologie->setMachine($this);
        }

        return $this;
    }

    public function removeTypologie(MachineTypologie $typologie): static
    {
        if ($this->typologies->removeElement($typologie)) {
            if ($typologie->getMachine() === $this) {
                $typologie->setMachine(null);
            }
        }

        return $this;
    }
}
