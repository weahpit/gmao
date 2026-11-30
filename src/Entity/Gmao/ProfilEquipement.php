<?php
namespace App\Entity\Gmao;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name: 'gmao_profil_equipement', schema: 'maintenance')]
final class ProfilEquipement
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'uuid', unique: true)]
    private Uuid $id;
    #[ORM\OneToOne(targetEntity: \App\Entity\Equipement::class)]
    #[ORM\JoinColumn(name: 'equipement_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private \App\Entity\Equipement $equipement;
    #[ORM\Column(name: 'localisation', type: 'string', length: 255)]
    private string $localisation = '';
    #[ORM\Column(name: 'criticite', type: 'string', length: 20)]
    private string $criticite = 'NORMALE';
    #[ORM\Column(name: 'etat', type: 'string', length: 20)]
    private string $etat = 'EN_SERVICE';
    #[ORM\Column(name: 'compteur', type: 'integer')]
    private int $compteur = 0;
    #[ORM\Column(name: 'unite_compteur', type: 'string', length: 20)]
    private string $uniteCompteur = 'heures';
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;
    public function __construct() { $this->id = Uuid::v7(); $this->createdAt = new \DateTimeImmutable(); }
    public function getId(): Uuid { return $this->id; }
    public function getEquipement(): \App\Entity\Equipement { return $this->equipement; }
    public function setEquipement(\App\Entity\Equipement $value): self { $this->equipement = $value; return $this; }
    public function getLocalisation(): string { return $this->localisation; }
    public function setLocalisation(string $value): self { $this->localisation = $value; return $this; }
    public function getCriticite(): string { return $this->criticite; }
    public function setCriticite(string $value): self { $this->criticite = $value; return $this; }
    public function getEtat(): string { return $this->etat; }
    public function setEtat(string $value): self { $this->etat = $value; return $this; }
    public function getCompteur(): int { return $this->compteur; }
    public function setCompteur(int $value): self { $this->compteur = $value; return $this; }
    public function getUniteCompteur(): string { return $this->uniteCompteur; }
    public function setUniteCompteur(string $value): self { $this->uniteCompteur = $value; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $value): self { $this->createdAt = $value; return $this; }
}
