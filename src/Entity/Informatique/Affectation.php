<?php
namespace App\Entity\Informatique;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name: 'it_affectation', schema: 'maintenance')]
class Affectation
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;
    #[ORM\Column(name: 'beneficiaire', type: 'string', length: 255)]
    private string $beneficiaire = '';
    #[ORM\Column(name: 'service_libelle', type: 'string', length: 255)]
    private string $serviceLibelle = '';
    #[ORM\Column(name: 'localisation', type: 'string', length: 255)]
    private string $localisation = '';
    #[ORM\Column(name: 'debut', type: 'datetime_immutable')]
    private \DateTimeImmutable $debut;
    #[ORM\Column(name: 'fin', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $fin = null;
    #[ORM\Column(name: 'motif', type: 'text')]
    private string $motif = '';
    #[ORM\Column(name: 'retour', type: 'text')]
    private string $retour = '';
    #[ORM\Column(name: 'auteur', type: 'string', length: 255)]
    private string $auteur = '';
    #[ORM\ManyToOne(targetEntity: \App\Entity\Informatique\Materiel::class)]
    #[ORM\JoinColumn(name: 'materiel_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private \App\Entity\Informatique\Materiel $materiel;
    #[ORM\ManyToOne(targetEntity: \App\Entity\User::class)]
    #[ORM\JoinColumn(name: 'utilisateur_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    private ?\App\Entity\User $utilisateur=null;
    #[ORM\ManyToOne(targetEntity: \App\Entity\Services::class)]
    #[ORM\JoinColumn(name: 'service_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    private ?\App\Entity\Services $service = null;
    #[ORM\ManyToOne(targetEntity:\App\Entity\Rh\Employe::class)]
    #[ORM\JoinColumn(name:'employe_id',nullable:true,onDelete:'RESTRICT')]
    private ?\App\Entity\Rh\Employe $employe=null;
    public function getEmploye(): ?\App\Entity\Rh\Employe { return $this->employe; }
    public function setEmploye(\App\Entity\Rh\Employe $e): self { $this->employe=$e;return $this; }
    public function __construct() { $this->id=Uuid::v7(); $this->debut=new \DateTimeImmutable(); }
    public function getId(): Uuid { return $this->id; }
    public function getBeneficiaire(): string { return $this->beneficiaire; }
    public function setBeneficiaire(string $v): self { $this->beneficiaire=$v; return $this; }
    public function getServiceLibelle(): string { return $this->serviceLibelle; }
    public function setServiceLibelle(string $v): self { $this->serviceLibelle=$v; return $this; }
    public function getLocalisation(): string { return $this->localisation; }
    public function setLocalisation(string $v): self { $this->localisation=$v; return $this; }
    public function getDebut(): \DateTimeImmutable { return $this->debut; }
    public function setDebut(\DateTimeImmutable $v): self { $this->debut=$v; return $this; }
    public function getFin(): ?\DateTimeImmutable { return $this->fin; }
    public function setFin(?\DateTimeImmutable $v): self { $this->fin=$v; return $this; }
    public function getMotif(): string { return $this->motif; }
    public function setMotif(string $v): self { $this->motif=$v; return $this; }
    public function getRetour(): string { return $this->retour; }
    public function setRetour(string $v): self { $this->retour=$v; return $this; }
    public function getAuteur(): string { return $this->auteur; }
    public function setAuteur(string $v): self { $this->auteur=$v; return $this; }
    public function getMateriel(): \App\Entity\Informatique\Materiel { return $this->materiel; }
    public function setMateriel(\App\Entity\Informatique\Materiel $v): self { $this->materiel=$v; return $this; }
    public function getUtilisateur(): ?\App\Entity\User { return $this->utilisateur; }
    public function setUtilisateur(?\App\Entity\User $v): self { $this->utilisateur=$v; return $this; }
    public function getService(): ?\App\Entity\Services { return $this->service; }
    public function setService(?\App\Entity\Services $v): self { $this->service=$v; return $this; }
}
