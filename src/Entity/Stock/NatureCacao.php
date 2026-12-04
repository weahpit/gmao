<?php
namespace App\Entity\Stock;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name: 'stock_nature_cacao')]
class NatureCacao {
    #[ORM\Id, ORM\Column(type: 'uuid', unique: true), ORM\GeneratedValue(strategy: 'CUSTOM'), ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id=null;
    #[ORM\Column(length: 20, unique: true)] private string $code='';
    #[ORM\Column(length: 150)] private string $libelle='';
    #[ORM\Column(options: ['default'=>true])] private bool $actif=true;
    public function getId(): ?Uuid { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $v): static { $this->code=mb_strtoupper(trim($v)); return $this; }
    public function getLibelle(): string { return $this->libelle; }
    public function setLibelle(string $v): static { $this->libelle=trim($v);return $this; }
    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $v): static { $this->actif=$v;return $this; }
}
