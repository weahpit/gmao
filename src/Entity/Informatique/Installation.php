<?php
namespace App\Entity\Informatique;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name: 'it_installation', schema: 'maintenance')]
class Installation
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;
    #[ORM\Column(name: 'active', type: 'boolean')]
    private bool $active = true;
    #[ORM\Column(name: 'installed_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $installedAt;
    #[ORM\Column(name: 'removed_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $removedAt = null;
    #[ORM\Column(name: 'auteur', type: 'string', length: 255)]
    private string $auteur = '';
    #[ORM\ManyToOne(targetEntity: \App\Entity\Informatique\Materiel::class)]
    #[ORM\JoinColumn(name: 'materiel_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private \App\Entity\Informatique\Materiel $materiel;
    #[ORM\ManyToOne(targetEntity: \App\Entity\Informatique\Licence::class)]
    #[ORM\JoinColumn(name: 'licence_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private \App\Entity\Informatique\Licence $licence;
    public function __construct() { $this->id=Uuid::v7(); $this->installedAt=new \DateTimeImmutable(); }
    public function getId(): Uuid { return $this->id; }
    public function getActive(): bool { return $this->active; }
    public function setActive(bool $v): self { $this->active=$v; return $this; }
    public function getInstalledAt(): \DateTimeImmutable { return $this->installedAt; }
    public function setInstalledAt(\DateTimeImmutable $v): self { $this->installedAt=$v; return $this; }
    public function getRemovedAt(): ?\DateTimeImmutable { return $this->removedAt; }
    public function setRemovedAt(?\DateTimeImmutable $v): self { $this->removedAt=$v; return $this; }
    public function getAuteur(): string { return $this->auteur; }
    public function setAuteur(string $v): self { $this->auteur=$v; return $this; }
    public function getMateriel(): \App\Entity\Informatique\Materiel { return $this->materiel; }
    public function setMateriel(\App\Entity\Informatique\Materiel $v): self { $this->materiel=$v; return $this; }
    public function getLicence(): \App\Entity\Informatique\Licence { return $this->licence; }
    public function setLicence(\App\Entity\Informatique\Licence $v): self { $this->licence=$v; return $this; }
}
