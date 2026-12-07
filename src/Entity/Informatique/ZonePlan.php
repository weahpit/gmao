<?php
namespace App\Entity\Informatique;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity] #[ORM\Table(name:'it_zone_plan',schema:'maintenance')]
class ZonePlan {
    #[ORM\Id] #[ORM\Column(type:'uuid',unique:true)] private Uuid $id;
    #[ORM\ManyToOne(targetEntity:PlanLocalisation::class)] #[ORM\JoinColumn(name:'plan_id',nullable:false,onDelete:'RESTRICT')] private PlanLocalisation $plan;
    #[ORM\Column(length:80,unique:true)] private string $code;
    #[ORM\Column(length:255)] private string $libelle;
    #[ORM\Column(length:30)] private string $cellules;
    #[ORM\Column] private int $x;
    #[ORM\Column] private int $y;
    #[ORM\Column] private int $largeur;
    #[ORM\Column] private int $hauteur;
    #[ORM\Column(length:255,options:['default'=>''])] private string $secteur='';
    public function __construct() { $this->id=Uuid::v4();$this->cellules=''; }
    public function getSecteur(): string { return $this->secteur; }
    public function setSecteur(string $v): self { $this->secteur=$v;return $this; }
    public function setPlan(PlanLocalisation $v): self { $this->plan=$v;return $this; }
    public function setCode(string $v): self { $this->code=$v;return $this; }
    public function setLibelle(string $v): self { $this->libelle=$v;return $this; }
    public function setX(int $v): self { $this->x=$v;return $this; }
    public function setY(int $v): self { $this->y=$v;return $this; }
    public function setLargeur(int $v): self { $this->largeur=$v;return $this; }
    public function setHauteur(int $v): self { $this->hauteur=$v;return $this; }
    public function getId(): Uuid { return $this->id; }
    public function getPlan(): PlanLocalisation { return $this->plan; }
    public function getCode(): string { return $this->code; }
    public function getLibelle(): string { return $this->libelle; }
    public function getCellules(): string { return $this->cellules; }
    public function getX(): int { return $this->x; }
    public function getY(): int { return $this->y; }
    public function getLargeur(): int { return $this->largeur; }
    public function getHauteur(): int { return $this->hauteur; }
    public function getLocalisationComplete(): string { return $this->plan->getTitre().' / '.($this->secteur!==''?$this->secteur.' / ':'').$this->libelle; }
}
