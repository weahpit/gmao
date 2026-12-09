<?php
declare(strict_types=1);
namespace App\Twig;
use App\Entity\User;
use App\Entity\Rh\Employe;
use Doctrine\ORM\EntityManagerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** Affichage seul : aucune copie, synchronisation ou modification des dossiers RH. */
final class PhotosPersonnesExtension extends AbstractExtension
{
    public function __construct(private readonly EntityManagerInterface $em) {}
    public function getFunctions(): array
    {
        return [new TwigFunction('citrac_photos_utilisateurs',[$this,'utilisateurs']),
                new TwigFunction('citrac_photo_employe',[$this,'employe']),
                new TwigFunction('citrac_photo_utilisateur',[$this,'utilisateur'])];
    }
    private function chemin(?string $photo,string $prefixe): ?string
    {
        if (!$photo) return null;
        $photo = str_replace('\\','/',trim($photo));
        // Tolère les anciennes valeurs déjà préfixées, sans doubler photos/.
        foreach (['public/data/rh/','data/rh/','public/data/users/photos/','data/users/photos/'] as $debut) {
            if (str_starts_with($photo,$debut)) { $photo=substr($photo,strlen($debut)); break; }
        }
        if (!preg_match('~\A[A-Za-z0-9_./ -]+\z~D',$photo) || str_contains($photo,'..') || str_starts_with($photo,'/')) return null;
        if (!preg_match('~\.(?:jpe?g|png|webp)\z~i',$photo)) return null;
        if ($prefixe==='data/rh/' && !str_starts_with($photo,'photos/')) $photo='photos/'.$photo;
        return $prefixe.$photo;
    }
    public function utilisateur(?User $u): ?string { return $u ? $this->chemin($u->getPhoto(),'data/users/photos/') : null; }
    public function employe(?Employe $e): ?string
    {
        if (!$e) return null;
        return $this->chemin($e->getPhoto(),'data/rh/') ?? $this->utilisateur($e->getUtilisateur());
    }
    /** Une requête pour les comptes sans photo, rattachement RH explicite uniquement. */
    public function utilisateurs(iterable $users): array
    {
        $photos=[]; $ids=[];
        foreach ($users as $u) {
            if (!$u instanceof User) continue;
            $id=(string)$u->getId();$photos[$id]=$this->utilisateur($u);
            if (!$photos[$id]) $ids[]=$u->getId();
        }
        if ($ids) {
            $employees=$this->em->createQueryBuilder()->select('e','u')->from(Employe::class,'e')
                ->join('e.utilisateur','u')->where('u.id IN (:ids)')->setParameter('ids',$ids)->getQuery()->getResult();
            foreach ($employees as $e) $photos[(string)$e->getUtilisateur()->getId()]=$this->employe($e);
        }
        return $photos;
    }
}
