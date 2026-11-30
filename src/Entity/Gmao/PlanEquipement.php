<?php
namespace App\Entity\Gmao;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name: 'gmao_plan_equipement', schema: 'maintenance')]
final class PlanEquipement
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'uuid', unique: true)]
    private Uuid $id;
    #[ORM\OneToOne(targetEntity: \App\Entity\Maintenance\PlanMaintenance::class)]
    #[ORM\JoinColumn(name: 'plan_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private \App\Entity\Maintenance\PlanMaintenance $plan;
    #[ORM\ManyToOne(targetEntity: \App\Entity\Equipement::class)]
    #[ORM\JoinColumn(name: 'equipement_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private \App\Entity\Equipement $equipement;
    public function __construct() { $this->id=Uuid::v7(); }
    public function getId(): Uuid { return $this->id; }
    public function getPlan(): \App\Entity\Maintenance\PlanMaintenance { return $this->plan; }
    public function setPlan(\App\Entity\Maintenance\PlanMaintenance $v): self { $this->plan=$v; return $this; }
    public function getEquipement(): \App\Entity\Equipement { return $this->equipement; }
    public function setEquipement(\App\Entity\Equipement $v): self { $this->equipement=$v; return $this; }
}
