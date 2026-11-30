<?php
namespace App\Entity\Gmao;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name: 'gmao_reservation', schema: 'maintenance')]
#[ORM\Index(name: 'gm_reservation_article', columns: ['article_id'])]
#[ORM\Index(name: 'gm_reservation_dossier', columns: ['dossier_id'])]
final class Reservation
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'uuid', unique: true)]
    private Uuid $id;
    #[ORM\ManyToOne(targetEntity: Dossier::class)]
    #[ORM\JoinColumn(name: 'dossier_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private Dossier $dossier;
    #[ORM\ManyToOne(targetEntity: \App\Entity\Equipement::class)]
    #[ORM\JoinColumn(name: 'article_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private \App\Entity\Equipement $article;
    #[ORM\Column(name: 'quantite', type: 'integer')]
    private int $quantite = 0;
    #[ORM\Column(name: 'consommee', type: 'integer')]
    private int $consommee = 0;
    #[ORM\Column(name: 'retournee', type: 'integer')]
    private int $retournee = 0;
    #[ORM\Column(name: 'liberee', type: 'integer')]
    private int $liberee = 0;
    #[ORM\Column(name: 'prix_unitaire', type: 'integer')]
    private int $prixUnitaire = 0;
    #[ORM\Column(name: 'auteur', type: 'string', length: 255)]
    private string $auteur = '';
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;
    public function __construct() { $this->id = Uuid::v7(); $this->createdAt = new \DateTimeImmutable(); }
    public function getId(): Uuid { return $this->id; }
    public function getDossier(): Dossier { return $this->dossier; }
    public function setDossier(Dossier $value): self { $this->dossier = $value; return $this; }
    public function getArticle(): \App\Entity\Equipement { return $this->article; }
    public function setArticle(\App\Entity\Equipement $value): self { $this->article = $value; return $this; }
    public function getQuantite(): int { return $this->quantite; }
    public function setQuantite(int $value): self { $this->quantite = $value; return $this; }
    public function getConsommee(): int { return $this->consommee; }
    public function setConsommee(int $value): self { $this->consommee = $value; return $this; }
    public function getRetournee(): int { return $this->retournee; }
    public function setRetournee(int $value): self { $this->retournee = $value; return $this; }
    public function getLiberee(): int { return $this->liberee; }
    public function setLiberee(int $value): self { $this->liberee = $value; return $this; }
    public function getPrixUnitaire(): int { return $this->prixUnitaire; }
    public function setPrixUnitaire(int $value): self { $this->prixUnitaire = $value; return $this; }
    public function getAuteur(): string { return $this->auteur; }
    public function setAuteur(string $value): self { $this->auteur = $value; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $value): self { $this->createdAt = $value; return $this; }

    public function getRestante(): int { return $this->quantite - $this->consommee - $this->liberee; }
    public function getCout(): int { return ($this->consommee - $this->retournee) * $this->prixUnitaire; }
}
