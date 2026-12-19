<?php

namespace App\Entity\Procedure;

use App\Entity\Groupe;
use App\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'public.procedure_citrac')]
class ProcedureCitrac
{
    public const PORTEE_PUBLIQUE = 'PUBLIC';
    public const PORTEE_PRIVEE = 'PRIVE';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 40, unique: true)]
    private string $reference = '';

    #[ORM\Column(length: 255)]
    private string $titre = '';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'rubrique_id', nullable: false, onDelete: 'RESTRICT')]
    private ?ProcedureRubrique $rubrique = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 255)]
    private string $fichier = '';

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $mime = null;

    #[ORM\Column(options: ['default' => 0])]
    private int $taille = 0;

    #[ORM\Column(length: 10, options: ['default' => 'PUBLIC'])]
    private string $portee = self::PORTEE_PUBLIQUE;

    #[ORM\Column(options: ['default' => true])]
    private bool $actif = true;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'created_by', length: 180, nullable: true)]
    private ?string $createdBy = null;

    /** @var Collection<int, Groupe> */
    #[ORM\ManyToMany(targetEntity: Groupe::class)]
    #[ORM\JoinTable(name: 'public.procedure_groupe', joinColumns: [new ORM\JoinColumn(name: 'procedure_id', referencedColumnName: 'id', onDelete: 'CASCADE')], inverseJoinColumns: [new ORM\JoinColumn(name: 'groupe_id', referencedColumnName: 'id', onDelete: 'CASCADE')])]
    private Collection $groupes;

    /** @var list<string> */
    #[ORM\Column(type: 'json', options: ['default' => '[]'])]
    private array $roles = [];

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->createdAt = new \DateTimeImmutable();
        $this->groupes = new ArrayCollection();
    }

    public function getId(): Uuid { return $this->id; }
    public function getReference(): string { return $this->reference; }
    public function setReference(string $reference): static { $this->reference = strtoupper(trim($reference)); return $this; }
    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): static { $this->titre = trim($titre); return $this; }
    public function getRubrique(): ?ProcedureRubrique { return $this->rubrique; }
    public function setRubrique(?ProcedureRubrique $rubrique): static { $this->rubrique = $rubrique; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }
    public function getFichier(): string { return $this->fichier; }
    public function setFichier(string $fichier): static { $this->fichier = $fichier; return $this; }
    public function getMime(): ?string { return $this->mime; }
    public function setMime(?string $mime): static { $this->mime = $mime; return $this; }
    public function getTaille(): int { return $this->taille; }
    public function setTaille(int $taille): static { $this->taille = max(0, $taille); return $this; }
    public function getPortee(): string { return $this->portee; }
    public function setPortee(string $portee): static { $this->portee = $portee === self::PORTEE_PRIVEE ? self::PORTEE_PRIVEE : self::PORTEE_PUBLIQUE; return $this; }
    public function isPublique(): bool { return $this->portee === self::PORTEE_PUBLIQUE; }
    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getCreatedBy(): ?string { return $this->createdBy; }
    public function setCreatedBy(?string $createdBy): static { $this->createdBy = $createdBy; return $this; }

    /** @return Collection<int, Groupe> */
    public function getGroupes(): Collection { return $this->groupes; }
    public function addGroupe(Groupe $groupe): static
    {
        if (!$this->groupes->contains($groupe)) { $this->groupes->add($groupe); }
        return $this;
    }
    public function removeGroupe(Groupe $groupe): static { $this->groupes->removeElement($groupe); return $this; }

    /** @return list<string> */
    public function getRoles(): array { return $this->roles; }
    /** @param list<string> $roles */
    public function setRoles(array $roles): static { $this->roles = array_values(array_unique(array_filter($roles))); return $this; }

    public function estAccessible(?User $utilisateur): bool
    {
        if (!$utilisateur) { return false; }
        if ($this->isPublique()) { return true; }
        if (in_array('ROLE_ADMIN', $utilisateur->getRoles(), true)) { return true; }
        if (array_intersect(['ROLE_AQ', 'ROLE_RESP_AQ'], $utilisateur->getRoles()) !== []) { return true; }
        $groupe = $utilisateur->getCodeGroupe();
        if ($groupe && $this->groupes->contains($groupe)) { return true; }
        return array_intersect($this->roles, $utilisateur->getRoles()) !== [];
    }

    public function getTailleLisible(): string
    {
        if ($this->taille >= 1048576) { return number_format($this->taille / 1048576, 1, ',', ' ') . ' Mo'; }
        return number_format(max(1, (int) round($this->taille / 1024)), 0, ',', ' ') . ' Ko';
    }
}
