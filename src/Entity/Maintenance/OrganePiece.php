<?php

namespace App\Entity\Maintenance;

use App\Entity\Equipement;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'maintenance.machine_organe_piece')]
#[ORM\UniqueConstraint(name: 'uniq_organe_article', columns: ['organe_id', 'article_id'])]
class OrganePiece
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(inversedBy: 'pieces')]
    #[ORM\JoinColumn(name: 'organe_id', nullable: false, onDelete: 'CASCADE')]
    private ?Organe $organe = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'article_id', nullable: false, onDelete: 'RESTRICT')]
    private ?Equipement $article = null;

    #[ORM\Column(options: ['default' => 1])]
    private int $quantite = 1;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $repere = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid { return $this->id; }
    public function getOrgane(): ?Organe { return $this->organe; }
    public function setOrgane(?Organe $organe): static { $this->organe = $organe; return $this; }
    public function getArticle(): ?Equipement { return $this->article; }
    public function setArticle(?Equipement $article): static { $this->article = $article; return $this; }
    public function getQuantite(): int { return $this->quantite; }
    public function setQuantite(int $quantite): static { $this->quantite = max(1, $quantite); return $this; }
    public function getRepere(): ?string { return $this->repere; }
    public function setRepere(?string $repere): static { $this->repere = $repere; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
