<?php

declare(strict_types=1);
namespace App\Entity\Notification;

use App\Repository\Notification\RegleNotificationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/** Une ligne par rubrique de notification ; destinataires = UUID d'utilisateurs. */
#[ORM\Entity(repositoryClass: RegleNotificationRepository::class)]
#[ORM\Table(name: 'notification_regle')]
#[ORM\UniqueConstraint(name: 'UNIQ_NOTIFICATION_REGLE_CODE', fields: ['code'])]
class RegleNotification
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 40)]
    private string $code;

    #[ORM\Column(length: 40)]
    private string $module;

    #[ORM\Column(length: 160)]
    private string $libelle;

    #[ORM\Column(length: 160)]
    private string $declenchement;

    /** Reception DA : ENREGISTREMENT ou VALIDATION_DG. NULL pour les autres rubriques. */
    #[ORM\Column(length: 20, nullable: true)]
    private ?string $moment = null;

    #[ORM\Column]
    private bool $actif = true;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $destinataires = [];

    #[ORM\Column(name: 'modifie_le', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $modifieLe;

    #[ORM\Column(name: 'modifie_par', length: 180, nullable: true)]
    private ?string $modifiePar = null;

    public function __construct(string $code = '')
    {
        $this->id = Uuid::v4();
        $this->code = $code;
        $this->modifieLe = new \DateTimeImmutable();
    }

    public function getId(): Uuid { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $v): static { $this->code = $v; return $this; }
    public function getModule(): string { return $this->module; }
    public function setModule(string $v): static { $this->module = $v; return $this; }
    public function getLibelle(): string { return $this->libelle; }
    public function setLibelle(string $v): static { $this->libelle = $v; return $this; }
    public function getDeclenchement(): string { return $this->declenchement; }
    public function setDeclenchement(string $v): static { $this->declenchement = $v; return $this; }
    public function getMoment(): ?string { return $this->moment; }
    public function setMoment(?string $v): static { $this->moment = $v; return $this; }
    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $v): static { $this->actif = $v; return $this; }
    /** @return list<string> */
    public function getDestinataires(): array { return array_values($this->destinataires); }
    /** @param list<string> $v */
    public function setDestinataires(array $v): static { $this->destinataires = array_values(array_unique($v)); return $this; }
    public function getModifieLe(): \DateTimeImmutable { return $this->modifieLe; }
    public function touchePar(?string $auteur): static { $this->modifieLe = new \DateTimeImmutable(); $this->modifiePar = $auteur; return $this; }
    public function getModifiePar(): ?string { return $this->modifiePar; }
}
