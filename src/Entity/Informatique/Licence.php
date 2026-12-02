<?php
namespace App\Entity\Informatique;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name: 'it_licence', schema: 'maintenance')]
class Licence
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;
    #[ORM\Column(name: 'reference', type: 'string', length: 100, unique: true)]
    private string $reference = '';
    #[ORM\Column(name: 'logiciel', type: 'string', length: 150)]
    private string $logiciel = '';
    #[ORM\Column(name: 'editeur', type: 'string', length: 150)]
    private string $editeur = '';
    #[ORM\Column(name: 'places', type: 'integer')]
    private int $places = 1;
    #[ORM\Column(name: 'expiration', type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $expiration = null;
    #[ORM\Column(name: 'notes', type: 'text')]
    private string $notes = '';
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;
    public function __construct() { $this->id=Uuid::v7(); $this->createdAt=new \DateTimeImmutable(); }
    public function getId(): Uuid { return $this->id; }
    public function getReference(): string { return $this->reference; }
    public function setReference(string $v): self { $this->reference=$v; return $this; }
    public function getLogiciel(): string { return $this->logiciel; }
    public function setLogiciel(string $v): self { $this->logiciel=$v; return $this; }
    public function getEditeur(): string { return $this->editeur; }
    public function setEditeur(string $v): self { $this->editeur=$v; return $this; }
    public function getPlaces(): int { return $this->places; }
    public function setPlaces(int $v): self { $this->places=$v; return $this; }
    public function getExpiration(): ?\DateTimeImmutable { return $this->expiration; }
    public function setExpiration(?\DateTimeImmutable $v): self { $this->expiration=$v; return $this; }
    public function getNotes(): string { return $this->notes; }
    public function setNotes(string $v): self { $this->notes=$v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $v): self { $this->createdAt=$v; return $this; }
}
