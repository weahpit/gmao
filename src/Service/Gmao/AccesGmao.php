<?php
namespace App\Service\Gmao;
use App\Entity\Gmao\Dossier;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
final class AccesGmao
{
    public function __construct(private Security $security) {}
    public function auteur(): string { return $this->security->getUser()?->getUserIdentifier() ?? ''; }
    public function responsable(): bool { return $this->security->isGranted('ROLE_ADMIN') || $this->security->isGranted('ROLE_DG') || $this->security->isGranted('ROLE_RESPONSABLE_MAINTENANCE'); }
    public function magasin(): bool { return $this->responsable() || $this->security->isGranted('ROLE_PDR'); }
    public function equipe(): bool { return $this->responsable() || $this->security->isGranted('ROLE_TECHNICIAN') || $this->security->isGranted('ROLE_PDR'); }
    public function peutModifier(Dossier $d): bool { return $this->responsable() || ($this->security->isGranted('ROLE_TECHNICIAN') && in_array($this->auteur(),$d->getTechniciens(),true)); }
    public function exiger(bool $condition): void { if (!$condition || $this->auteur()==='') throw new AccessDeniedException('Accès maintenance non autorisé.'); }
    public function lire(Dossier $d): void { $this->exiger($this->equipe() || $d->getDemandeur()===$this->auteur()); }
}
