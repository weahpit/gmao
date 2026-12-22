<?php
namespace App\Service\Gmao;
use App\Entity\Gmao\Dossier;
final class ReglesWorkflow
{
    public const TRANSITIONS = [
        'DEMANDE'=>['ACCEPTEE','REJETEE'], 'ACCEPTEE'=>['PLANIFIEE'],
        'PLANIFIEE'=>['EN_COURS'], 'EN_COURS'=>['SUSPENDUE','A_VALIDER'],
        'SUSPENDUE'=>['EN_COURS'], 'A_VALIDER'=>['EN_COURS','CLOTUREE'], 'CLOTUREE'=>[], 'REJETEE'=>[],
    ];
    public static function verifierTransition(Dossier $d, string $cible, string $motif): void
    {
        if (!in_array($cible, self::TRANSITIONS[$d->getStatut()] ?? [], true)) throw new \DomainException('Transition non autorisée.');
        if (in_array($cible, ['SUSPENDUE','REJETEE','EN_COURS'], true) && in_array($d->getStatut(), ['EN_COURS','DEMANDE','A_VALIDER'], true) && trim($motif)==='') throw new \DomainException('Un motif est obligatoire.');
        if ($cible==='PLANIFIEE' && !$d->getMachine() && !$d->getOrgane() && !$d->getEquipement()) throw new \DomainException('Affectez une machine, un composant ou une pièce PDR avant de planifier.');
        if ($cible==='PLANIFIEE' && (!$d->getDebutPrevu() || !$d->getFinPrevue() || !$d->getTechniciens())) throw new \DomainException('Affectez au moins un technicien et une plage de dates avant de planifier.');
        if ($cible==='PLANIFIEE' && $d->getFinPrevue()<=$d->getDebutPrevu()) throw new \DomainException('La fin planifiée doit être postérieure au début.');
        if (in_array($cible,['A_VALIDER','CLOTUREE'], true) && trim($d->getCompteRendu())==='') throw new \DomainException('Le compte rendu est obligatoire.');
    }
    public static function entier(mixed $v, int $minimum=0, int $maximum=1000000000): int
    {
        $val = filter_var($v, FILTER_VALIDATE_INT);
        if ($val===false || $val<$minimum || $val>$maximum) throw new \DomainException('Valeur entière hors limites.');
        return $val;
    }
    public static function date(string $v): ?\DateTimeImmutable
    {
        if ($v==='') return null;
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $v);
        if (!$d || $d->format('Y-m-d\TH:i')!==$v) throw new \DomainException('Date ou heure invalide.');
        return $d;
    }
}
