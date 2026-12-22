<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'public.apk_version')]
#[ORM\Index(name: 'idx_apk_version_active', columns: ['actif', 'created_at'])]
class ApkVersion
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\Column(length: 30)]
    private string $version = '';

    #[ORM\Column(length: 255)]
    private string $fichier = '';

    #[ORM\Column(length: 255)]
    private string $nom_original = '';

    #[ORM\Column(type: Types::BIGINT, options: ['default' => 0])]
    private int $taille = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $actif = false;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $created_by = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?Uuid { return $this->id; }
    public function getVersion(): string { return $this->version; }
    public function setVersion(string $version): self { $this->version = trim($version); return $this; }
    public function getFichier(): string { return $this->fichier; }
    public function setFichier(string $fichier): self { $this->fichier = $fichier; return $this; }
    public function getNomOriginal(): string { return $this->nom_original; }
    public function setNomOriginal(string $nom): self { $this->nom_original = $nom; return $this; }
    public function getTaille(): int { return $this->taille; }
    public function setTaille(int $taille): self { $this->taille = max(0, $taille); return $this; }
    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): self { $this->notes = $notes !== null && trim($notes) !== '' ? trim($notes) : null; return $this; }
    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): self { $this->actif = $actif; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $date): self { $this->createdAt = $date; return $this; }
    public function getCreatedBy(): ?string { return $this->created_by; }
    public function setCreatedBy(?string $by): self { $this->created_by = $by; return $this; }

    public function getTailleLisible(): string
    {
        if ($this->taille >= 1048576) {
            return number_format($this->taille / 1048576, 1, ',', ' ') . ' Mo';
        }
        return number_format(max(1, (int) round($this->taille / 1024)), 0, ',', ' ') . ' Ko';
    }
}
