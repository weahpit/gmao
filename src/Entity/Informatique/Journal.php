<?php
namespace App\Entity\Informatique;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name: 'it_journal', schema: 'maintenance')]
class Journal
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;
    #[ORM\Column(name: 'action', type: 'string', length: 40)]
    private string $action = '';
    #[ORM\Column(name: 'donnees', type: 'json')]
    private array $donnees = [];
    #[ORM\Column(name: 'auteur', type: 'string', length: 255)]
    private string $auteur = '';
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;
    #[ORM\ManyToOne(targetEntity: \App\Entity\Informatique\Materiel::class)]
    #[ORM\JoinColumn(name: 'materiel_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private \App\Entity\Informatique\Materiel $materiel;
    public function __construct() { $this->id=Uuid::v7(); $this->createdAt=new \DateTimeImmutable(); }
    public function getId(): Uuid { return $this->id; }
    public function getAction(): string { return $this->action; }
    public function setAction(string $v): self { $this->action=$v; return $this; }
    public function getDonnees(): array { return $this->donnees; }
    public function setDonnees(array $v): self { $this->donnees=$v; return $this; }
    public function getAuteur(): string { return $this->auteur; }
    public function setAuteur(string $v): self { $this->auteur=$v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $v): self { $this->createdAt=$v; return $this; }
    public function getMateriel(): \App\Entity\Informatique\Materiel { return $this->materiel; }
    public function setMateriel(\App\Entity\Informatique\Materiel $v): self { $this->materiel=$v; return $this; }
}
