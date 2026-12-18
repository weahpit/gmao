<?php

namespace App\Entity;

use App\Repository\PermissionRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: PermissionRepository::class)]
class Permission
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\ManyToOne(inversedBy: 'permissions')]
    private ?Menu $code_menu = null;

    #[ORM\ManyToOne(inversedBy: 'permissions')]
    private ?Groupe $code_groupe = null;

    #[ORM\Column(name: 'peut_consulter', options: ['default' => true])]
    private bool $peut_consulter = true;

    #[ORM\Column(name: 'peut_ecrire', options: ['default' => false])]
    private bool $peut_ecrire = false;

    #[ORM\Column(name: 'peut_supprimer', options: ['default' => false])]
    private bool $peut_supprimer = false;

    #[ORM\Column(name: 'peut_imprimer', options: ['default' => false])]
    private bool $peut_imprimer = false;

    #[ORM\Column(name: 'peut_exporter', options: ['default' => false])]
    private bool $peut_exporter = false;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column(length: 255)]
    private ?string $created_by = null;

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getCodeMenu(): ?Menu
    {
        return $this->code_menu;
    }

    public function setCodeMenu(?Menu $code_menu): static
    {
        $this->code_menu = $code_menu;

        return $this;
    }

    public function getCodeGroupe(): ?Groupe
    {
        return $this->code_groupe;
    }

    public function setCodeGroupe(?Groupe $code_groupe): static
    {
        $this->code_groupe = $code_groupe;

        return $this;
    }

    public function peutConsulter(): bool
    {
        return $this->peut_consulter;
    }

    public function setPeutConsulter(bool $valeur): static
    {
        $this->peut_consulter = $valeur;

        return $this;
    }

    public function peutEcrire(): bool
    {
        return $this->peut_ecrire;
    }

    public function setPeutEcrire(bool $valeur): static
    {
        $this->peut_ecrire = $valeur;

        return $this;
    }

    public function peutSupprimer(): bool
    {
        return $this->peut_supprimer;
    }

    public function setPeutSupprimer(bool $valeur): static
    {
        $this->peut_supprimer = $valeur;

        return $this;
    }

    public function peutImprimer(): bool
    {
        return $this->peut_imprimer;
    }

    public function setPeutImprimer(bool $valeur): static
    {
        $this->peut_imprimer = $valeur;

        return $this;
    }

    public function peutExporter(): bool
    {
        return $this->peut_exporter;
    }

    public function setPeutExporter(bool $valeur): static
    {
        $this->peut_exporter = $valeur;

        return $this;
    }

    /**
     * @return array{consulter: bool, ecrire: bool, supprimer: bool, imprimer: bool, exporter: bool}
     */
    public function getDroits(): array
    {
        return [
            'consulter' => $this->peut_consulter,
            'ecrire' => $this->peut_ecrire,
            'supprimer' => $this->peut_supprimer,
            'imprimer' => $this->peut_imprimer,
            'exporter' => $this->peut_exporter,
        ];
    }

    public function peut(string $droit): bool
    {
        return match (strtolower($droit)) {
            'consulter', 'view', 'read', 'lecture' => $this->peut_consulter,
            'ecrire', 'écrire', 'write', 'edit' => $this->peut_ecrire,
            'supprimer', 'delete' => $this->peut_supprimer,
            'imprimer', 'print' => $this->peut_imprimer,
            'exporter', 'export' => $this->peut_exporter,
            default => false,
        };
    }

    public function aAuMoinsUnDroit(): bool
    {
        return $this->peut_consulter || $this->peut_ecrire || $this->peut_supprimer || $this->peut_imprimer || $this->peut_exporter;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTimeImmutable $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getCreatedBy(): ?string
    {
        return $this->created_by;
    }

    public function setCreatedBy(string $created_by): static
    {
        $this->created_by = $created_by;

        return $this;
    }
}
