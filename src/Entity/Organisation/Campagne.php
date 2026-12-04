<?php
namespace App\Entity\Organisation;
use App\Repository\Organisation\CampagneRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: CampagneRepository::class)]
#[ORM\Table(name: 'organisation_campagne')]
#[ORM\UniqueConstraint(name: 'uniq_campagne_nom', columns: ['nom'])]
#[ORM\UniqueConstraint(name: 'uniq_campagne_courante', columns: ['en_cours'], options: ['where'=>'en_cours = true'])]
class Campagne
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;
    #[ORM\Column(length: 120)]
    private string $nom = '';
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $debut = null;
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $fin = null;
    #[ORM\Column(name: 'principale_debut', type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $principaleDebut = null;
    #[ORM\Column(name: 'principale_fin', type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $principaleFin = null;
    #[ORM\Column(name: 'intermediaire_debut', type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $intermediaireDebut = null;
    #[ORM\Column(name: 'intermediaire_fin', type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $intermediaireFin = null;
    #[ORM\Column(name: 'en_cours', options: ['default'=>false])]
    private bool $enCours = false;
    public function getId(): ?Uuid { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $v): static { $this->nom=$v; return $this; }
    public function getDebut(): ?\DateTimeImmutable { return $this->debut; }
    public function setDebut(\DateTimeImmutable $v): static { $this->debut=$v; return $this; }
    public function getFin(): ?\DateTimeImmutable { return $this->fin; }
    public function setFin(\DateTimeImmutable $v): static { $this->fin=$v; return $this; }
    public function getPrincipaleDebut(): ?\DateTimeImmutable { return $this->principaleDebut; }
    public function setPrincipaleDebut(\DateTimeImmutable $v): static { $this->principaleDebut=$v; return $this; }
    public function getPrincipaleFin(): ?\DateTimeImmutable { return $this->principaleFin; }
    public function setPrincipaleFin(\DateTimeImmutable $v): static { $this->principaleFin=$v; return $this; }
    public function getIntermediaireDebut(): ?\DateTimeImmutable { return $this->intermediaireDebut; }
    public function setIntermediaireDebut(\DateTimeImmutable $v): static { $this->intermediaireDebut=$v; return $this; }
    public function getIntermediaireFin(): ?\DateTimeImmutable { return $this->intermediaireFin; }
    public function setIntermediaireFin(\DateTimeImmutable $v): static { $this->intermediaireFin=$v; return $this; }
    public function isEnCours(): bool { return $this->enCours; }
    public function setEnCours(bool $v): static { $this->enCours=$v; return $this; }
    public function getSousCampagnes(): array {
        return ['PRINCIPALE'=>['nom'=>'Principale','debut'=>$this->principaleDebut,'fin'=>$this->principaleFin], 'INTERMEDIAIRE'=>['nom'=>'Intermédiaire','debut'=>$this->intermediaireDebut,'fin'=>$this->intermediaireFin]];
    }
    public function contient(\DateTimeInterface $d): bool { $v=$d->format('Y-m-d'); return $this->debut && $this->fin && $v >= $this->debut->format('Y-m-d') && $v <= $this->fin->format('Y-m-d'); }
    public function sousCampagnePour(\DateTimeInterface $d): ?string {
        foreach ($this->getSousCampagnes() as $cle=>$s) if ($s['debut'] && $s['fin'] && $d->format('Y-m-d') >= $s['debut']->format('Y-m-d') && $d->format('Y-m-d') <= $s['fin']->format('Y-m-d')) return $cle;
        return null;
    }
    public function __toString(): string { return $this->nom; }
}
