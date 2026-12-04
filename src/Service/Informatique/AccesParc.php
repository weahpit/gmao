<?php
namespace App\Service\Informatique;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
final class AccesParc
{
    public function __construct(private Security $security) {}
    public function gestion(): bool { foreach(['ROLE_ADMIN','ROLE_DG','ROLE_RESPONSABLE_MAINTENANCE','ROLE_RESPONSABLE_INFORMATIQUE'] as $role) if($this->security->isGranted($role))return true;return false; }
    public function lecture(): bool { return $this->gestion()||($this->security->isGranted('ROLE_TECHNICIAN')||$this->security->isGranted('ROLE_TECHNICIEN'))||$this->security->isGranted('ROLE_TECHNICIEN_INFORMATIQUE'); }
    public function exiger(bool $autorise): void { if(!$autorise||!$this->security->getUser())throw new AccessDeniedException('Accès au parc informatique non autorisé. Demandez à l’administrateur de vérifier votre rôle : responsable informatique ou technicien informatique. Les droits existants des administrateurs, de la direction et de la maintenance restent conservés.'); }
    public function auteur(): string { return $this->security->getUser()?->getUserIdentifier()??''; }
}
