<?php
namespace App\Entity\Informatique;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name: 'it_materiel', schema: 'maintenance')]
class Materiel
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;
    #[ORM\Column(name: 'designation', type: 'string', length: 255)]
    private string $designation = '';
    #[ORM\Column(name: 'modele', type: 'string', length: 100)]
    private string $modele = '';
    #[ORM\Column(name: 'numero_inventaire', type: 'string', length: 20, unique: true)]
    private string $numeroInventaire = '';
    #[ORM\Column(name: 'categorie', type: 'string', length: 30)]
    private string $categorie = 'ORDINATEUR';
    #[ORM\Column(name: 'etat', type: 'string', length: 20)]
    private string $etat = 'DISPONIBLE';
    #[ORM\Column(name: 'numero_serie', type: 'string', length: 100, nullable: true, unique: true)]
    private ?string $numeroSerie = null;
    #[ORM\Column(name: 'localisation', type: 'string', length: 255)]
    private string $localisation = '';
    #[ORM\Column(name: 'specifications', type: 'text')]
    private string $specifications = '';
    #[ORM\Column(name: 'date_achat', type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateAchat = null;
    #[ORM\Column(name: 'fin_garantie', type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $finGarantie = null;
    #[ORM\Column(name: 'cout_achat', type: 'integer')]
    private int $coutAchat = 0;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;
    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;
    #[ORM\OneToOne(targetEntity: \App\Entity\Equipement::class)]
    #[ORM\JoinColumn(name: 'equipement_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private \App\Entity\Equipement $equipement;
    #[ORM\ManyToOne(targetEntity: \App\Entity\Services::class)]
    #[ORM\JoinColumn(name: 'service_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    private ?\App\Entity\Services $service = null;
    #[ORM\ManyToOne(targetEntity:ZonePlan::class)]
    #[ORM\JoinColumn(name:'zone_plan_id',nullable:true,onDelete:'RESTRICT')]
    private ?ZonePlan $zonePlan=null;
    #[ORM\Column(name:'photo_fichier',length:255,nullable:true)] private ?string $photoFichier=null;
    public function getPhotoFichier(): ?string { return $this->photoFichier; }
    public function setPhotoFichier(?string $v): self { $this->photoFichier=$v;return $this; }
    public function getZonePlan(): ?ZonePlan { return $this->zonePlan; }
    public function setZonePlan(?ZonePlan $zone): self { $this->zonePlan=$zone;return $this; }
    #[ORM\Column(name:'cpu',length:255,options:['default'=>''])] private string $cpu='';
    public function getCpu(): string { return $this->cpu; }
    public function setCpu(string $v): self { $this->cpu=$v;return $this; }
    #[ORM\Column(name:'ram',length:255,options:['default'=>''])] private string $ram='';
    public function getRam(): string { return $this->ram; }
    public function setRam(string $v): self { $this->ram=$v;return $this; }
    #[ORM\Column(name:'os',length:255,options:['default'=>''])] private string $os='';
    public function getOs(): string { return $this->os; }
    public function setOs(string $v): self { $this->os=$v;return $this; }
    #[ORM\Column(name:'domaine',length:255,options:['default'=>''])] private string $domaine='';
    public function getDomaine(): string { return $this->domaine; }
    public function setDomaine(string $v): self { $this->domaine=$v;return $this; }
    #[ORM\Column(name:'disque_dur',length:255,options:['default'=>''])] private string $disqueDur='';
    public function getDisqueDur(): string { return $this->disqueDur; }
    public function setDisqueDur(string $v): self { $this->disqueDur=$v;return $this; }
    public function __construct() { $this->id=Uuid::v7(); $this->createdAt=new \DateTimeImmutable(); $this->updatedAt=new \DateTimeImmutable(); }
    public function getId(): Uuid { return $this->id; }
    public const CATEGORIES=['ORDINATEUR'=>'Ordinateur fixe','PORTABLE'=>'Ordinateur portable','SERVEUR'=>'Serveur','IMPRIMANTE'=>'Imprimante','RESEAU'=>'Réseau / routeur / switch','ONDULEUR'=>'Onduleur','TABLETTE'=>'Tablette','TELEPHONE'=>'Téléphone / tablette (historique)','PERIPHERIQUE'=>'Périphérique','COMPOSANT'=>'Composant','AUTRE'=>'Autre'];
    public const ETATS=['DISPONIBLE'=>'Disponible','AFFECTE'=>'Affecté','MAINTENANCE'=>'En maintenance','REFORME'=>'Réformé'];
    public function getDesignation(): string { return $this->designation; }
    public function setDesignation(string $v): self { $this->designation=$v; return $this; }
    public function getModele(): string { return $this->modele; }
    public function setModele(string $v): self { $this->modele=$v; return $this; }
    public function getNumeroInventaire(): string { return $this->numeroInventaire; }
    public function setNumeroInventaire(string $v): self { $this->numeroInventaire=$v; return $this; }
    public function getCategorie(): string { return $this->categorie; }
    public function setCategorie(string $v): self { $this->categorie=$v; return $this; }
    public function getEtat(): string { return $this->etat; }
    public function setEtat(string $v): self { $this->etat=$v; return $this; }
    public function getNumeroSerie(): ?string { return $this->numeroSerie; }
    public function setNumeroSerie(?string $v): self { $this->numeroSerie=$v; return $this; }
    public function getLocalisation(): string { return $this->localisation; }
    public function setLocalisation(string $v): self { $this->localisation=$v; return $this; }
    public function getSpecifications(): string { return $this->specifications; }
    public function setSpecifications(string $v): self { $this->specifications=$v; return $this; }
    public function getDateAchat(): ?\DateTimeImmutable { return $this->dateAchat; }
    public function setDateAchat(?\DateTimeImmutable $v): self { $this->dateAchat=$v; return $this; }
    public function getFinGarantie(): ?\DateTimeImmutable { return $this->finGarantie; }
    public function setFinGarantie(?\DateTimeImmutable $v): self { $this->finGarantie=$v; return $this; }
    public function getCoutAchat(): int { return $this->coutAchat; }
    public function setCoutAchat(int $v): self { $this->coutAchat=$v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $v): self { $this->createdAt=$v; return $this; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeImmutable $v): self { $this->updatedAt=$v; return $this; }
    public function getEquipement(): \App\Entity\Equipement { return $this->equipement; }
    public function setEquipement(\App\Entity\Equipement $v): self { $this->equipement=$v; return $this; }
    public function getService(): ?\App\Entity\Services { return $this->service; }
    public function setService(?\App\Entity\Services $v): self { $this->service=$v; return $this; }
}
