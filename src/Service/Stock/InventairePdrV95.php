<?php
namespace App\Service\Stock;
use App\Entity\{Equipement,MouvementEquipement};
use Doctrine\ORM\EntityManagerInterface;
final class InventairePdrV95
{
 public function __construct(private EntityManagerInterface $em,private CalculInventairePdr $calcul,private AccesStockPdr $acces) {}
 public function extraire(\DateTimeImmutable $date): array
 {
            // Jointures évitant une requête par article pour les mouvements/familles.
            $eqs = $this->em->getRepository(Equipement::class)->createQueryBuilder('e')
                ->leftJoin('e.mouvementEquipements', 'm')->addSelect('m')
                ->leftJoin('e.code_equipement_type', 't')->addSelect('t')
                ->leftJoin('t.categorie', 'c')->addSelect('c')
                ->leftJoin('c.code_famille', 'f')->addSelect('f')
                ->orderBy('e.nom', 'ASC')->getQuery()->getResult();
            // Anciennes saisies : mouvements sur le type sans identifiant d'article.
            // Les compter seulement si le type correspond à un article unique : jamais dupliquer.
            $nombreParType = []; $anciensParType = [];
            foreach ($eqs as $eq) {
                $cle = (string) $eq->getCodeEquipementType()?->getId();
                if ($cle !== '') $nombreParType[$cle] = ($nombreParType[$cle] ?? 0) + 1;
            }
            $anciens = $this->em->getRepository(MouvementEquipement::class)->createQueryBuilder('m')
                ->join('m.code_equipement_type', 't')->addSelect('t')
                ->where('m.code_equipement IS NULL')->getQuery()->getResult();
            foreach ($anciens as $m) $anciensParType[(string) $m->getCodeEquipementType()->getId()][] = $m;
            $data = [];
            foreach ($eqs as $eq) {
                $famille = $eq->getCodeEquipementType()?->getCategorie()?->getCodeFamille()?->getLibelle();
                if (!$this->acces->familleAutorisee($famille)) continue;
                $cle = (string) $eq->getCodeEquipementType()?->getId();
                $legacy = $anciensParType[$cle] ?? [];
                $mouvements = $eq->getMouvementEquipements()->toArray();
                $ambigu = 0;
                if (($nombreParType[$cle] ?? 0) === 1) $mouvements = array_merge($mouvements, $legacy);
                else foreach ($legacy as $m) {
                    $operation = $this->calcul->date($m);
                    if ($operation && $operation->format('Y-m-d') <= $date->format('Y-m-d')) $ambigu++;
                }
                $totaux = $this->calcul->calculer($mouvements, $date);
                $totaux['non_repartis'] = $ambigu;
                $seuil = (float) ($eq->getSeuil() ?? $eq->getCodeEquipementType()?->getSeuil() ?? 0);
                $enregistre = (float) ($eq->getQte() ?? 0);
                $data[] = $totaux + ['id' => (string) $eq->getId(), 'nom' => $eq->getNom(),
                    'reference' => mb_strtoupper((string) $eq->getModele(), 'UTF-8'), 'code' => $eq->getCode(),
                    'seuil' => $seuil, 'statut' => $this->calcul->statut($totaux['actuel'], $seuil),
                    'enregistre' => $enregistre,
                    // Comparer à aujourd'hui seulement ; ne pas comparer un historique au stock courant.
                    'ecart' => $date->format('Y-m-d') === (new \DateTimeImmutable('today',new \DateTimeZone('Africa/Abidjan')))->format('Y-m-d')
                        ? round($enregistre - $totaux['actuel'], 6) : null];
            }
return $data;
 }
}
