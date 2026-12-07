<?php
namespace App\Entity\Informatique;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity] #[ORM\Table(name:'it_plan_localisation',schema:'maintenance')]
class PlanLocalisation {
    #[ORM\Id] #[ORM\Column(type:'uuid',unique:true)] private Uuid $id;
    #[ORM\Column(length:80,unique:true)] private string $code;
    #[ORM\Column(length:255)] private string $titre;
    #[ORM\Column(length:255)] private string $source;
    #[ORM\Column(length:80)] private string $contours;
    #[ORM\Column] private int $largeur;
    #[ORM\Column] private int $hauteur;
    #[ORM\Column(options:['default'=>false])] private bool $archive=false;
    #[ORM\Column(name:'fond_fichier',length:255,nullable:true)] private ?string $fondFichier=null;
    public function getFondFichier(): ?string { return $this->fondFichier; }
    public function setFondFichier(?string $v): self { $this->fondFichier=$v;return $this; }
    public function setContours(string $v): self { $this->contours=$v;return $this; }
    public function __construct() { $this->id=Uuid::v4();$this->contours='';$this->source='Saisie manuelle';$this->largeur=1600;$this->hauteur=900; }
    public function isArchive(): bool { return $this->archive; }
    public function setArchive(bool $v): self { $this->archive=$v;return $this; }
    public function setCode(string $v): self { $this->code=$v;return $this; }
    public function setTitre(string $v): self { $this->titre=$v;return $this; }
    public function setSource(string $v): self { $this->source=$v;return $this; }
    public function setLargeur(int $v): self { $this->largeur=$v;return $this; }
    public function setHauteur(int $v): self { $this->hauteur=$v;return $this; }
    public function getId(): Uuid { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function getTitre(): string { return $this->titre; }
    public function getSource(): string { return $this->source; }
    public function getContours(): string { return $this->contours; }
    public function getLargeur(): int { return $this->largeur; }
    public function getHauteur(): int { return $this->hauteur; }
}
