<?php
namespace App\Service\Organisation;
use App\Entity\Organisation\Campagne;
use App\Repository\Organisation\CampagneRepository;
use Symfony\Component\Uid\Uuid;
final class ChoixCampagne {
    public function __construct(private CampagneRepository $repo) {}
    public function cleSelection(?string $utilisateur): string { return 'shipping_campagne_'.hash('sha256',$utilisateur??''); }
    public function selection(\Symfony\Component\HttpFoundation\Session\SessionInterface $session, ?string $utilisateur): string {
        $id=$session->get($this->cleSelection($utilisateur));
        if(is_string($id) && Uuid::isValid($id) && $this->repo->find(Uuid::fromString($id))) return $id;
        return (string)($this->enCours()?->getId()??'');
    }
    public function catalogue(): array { return $this->repo->catalogue(); }
    public function enCours(): ?Campagne { return $this->repo->enCours(); }
    /** Absence de filtre = campagne courante ; absence de campagne courante = liste vide, jamais toutes implicitement. */
    public function filtre(mixed $id): string {
        if ($id===null || $id==='') return (string)($this->enCours()?->getId() ?? 'aucune');
        if (in_array($id,['toutes','sans','aucune'],true)) return $id;
        if (!is_string($id) || !Uuid::isValid($id) || !$this->repo->find(Uuid::fromString($id))) return (string)($this->enCours()?->getId() ?? 'aucune');
        return $id;
    }
    public function appliquer($qb, string $alias, string $id): void {
        if ($id==='toutes') return;
        if ($id==='sans') { $qb->andWhere($alias.'.campagne IS NULL'); return; }
        if ($id==='aucune') { $qb->andWhere('1 = 0'); return; }
        $qb->andWhere($alias.'.campagne = :campagne_filtre')->setParameter('campagne_filtre',Uuid::fromString($id));
    }
    /** Un ancien enregistrement sans champ envoyé conserve sa campagne ; un nouveau prend celle en cours. */
    public function affectation(array $d, ?Campagne $ancienne=null, bool $creation=true): ?Campagne {
        if (!array_key_exists('campagne_id',$d) || $d['campagne_id']==='' || $d['campagne_id']===null) {
            if (!$creation) return $ancienne;
            $c=$this->enCours();
            if (!$c) throw new \InvalidArgumentException('Aucune campagne en cours : demandez à l’administrateur de la définir ou sélectionnez une campagne.');
            return $c;
        }
        $id=$d['campagne_id'];
        if (!is_string($id) || !Uuid::isValid($id)) throw new \InvalidArgumentException('Campagne invalide.');
        $c=$this->repo->find(Uuid::fromString($id));
        if (!$c) throw new \InvalidArgumentException('Campagne introuvable.');
        return $c;
    }
    public function sousCampagne(array $d, ?Campagne $c, ?\DateTimeInterface $date=null, ?string $ancienne=null): ?string {
        if(!array_key_exists('sous_campagne',$d) && !$date) return $c ? $ancienne : null;
        $s=$d['sous_campagne'] ?? '';
        if (!is_string($s) || !in_array($s,['','PRINCIPALE','INTERMEDIAIRE'],true)) throw new \InvalidArgumentException('Sous-campagne invalide.');
        if (!$c) { if ($s!=='') throw new \InvalidArgumentException('Sélectionnez la campagne mère.'); return null; }
        if ($s!=='') return $s;
        return $date ? $c->sousCampagnePour($date) : null;
    }
}
