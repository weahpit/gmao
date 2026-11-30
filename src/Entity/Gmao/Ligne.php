<?php
namespace App\Entity\Gmao;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name: 'gmao_ligne', schema: 'maintenance')]
#[ORM\Index(name: 'gm_ligne_dossier_type', columns: ['dossier_id','type','created_at'])]
final class Ligne
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'uuid', unique: true)]
    private Uuid $id;
    #[ORM\ManyToOne(targetEntity: Dossier::class)]
    #[ORM\JoinColumn(name: 'dossier_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private Dossier $dossier;
    #[ORM\Column(name: 'type', type: 'string', length: 20)]
    private string $type = '';
    #[ORM\Column(name: 'libelle', type: 'string', length: 255)]
    private string $libelle = '';
    #[ORM\Column(name: 'donnees', type: 'json')]
    private array $donnees = [];
    #[ORM\Column(name: 'auteur', type: 'string', length: 255)]
    private string $auteur = '';
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;
    public function __construct() { $this->id = Uuid::v7(); $this->createdAt = new \DateTimeImmutable(); }
    public function getId(): Uuid { return $this->id; }
    public function getDossier(): Dossier { return $this->dossier; }
    public function setDossier(Dossier $value): self { $this->dossier = $value; return $this; }
    public function getType(): string { return $this->type; }
    public function setType(string $value): self { $this->type = $value; return $this; }
    public function getLibelle(): string { return $this->libelle; }
    public function setLibelle(string $value): self { $this->libelle = $value; return $this; }
    public function getDonnees(): array { return $this->donnees; }
    public function setDonnees(array $value): self { $this->donnees = $value; return $this; }
    public function getAuteur(): string { return $this->auteur; }
    public function setAuteur(string $value): self { $this->auteur = $value; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $value): self { $this->createdAt = $value; return $this; }
}
