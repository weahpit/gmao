<?php
namespace App\Entity\Gmao;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name: 'gmao_achat_lie', schema: 'maintenance')]
#[ORM\Index(name: 'gm_achat_dossier', columns: ['dossier_id'])]
final class AchatLie
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'uuid', unique: true)]
    private Uuid $id;
    #[ORM\ManyToOne(targetEntity: Dossier::class)]
    #[ORM\JoinColumn(name: 'dossier_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private Dossier $dossier;
    #[ORM\ManyToOne(targetEntity: \App\Entity\DemandeAchat::class)]
    #[ORM\JoinColumn(name: 'achat_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private \App\Entity\DemandeAchat $achat;
    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;
    public function __construct() { $this->id = Uuid::v7(); $this->createdAt = new \DateTimeImmutable(); }
    public function getId(): Uuid { return $this->id; }
    public function getDossier(): Dossier { return $this->dossier; }
    public function setDossier(Dossier $value): self { $this->dossier = $value; return $this; }
    public function getAchat(): \App\Entity\DemandeAchat { return $this->achat; }
    public function setAchat(\App\Entity\DemandeAchat $value): self { $this->achat = $value; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $value): self { $this->createdAt = $value; return $this; }
}
