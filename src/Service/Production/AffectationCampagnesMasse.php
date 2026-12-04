<?php
namespace App\Service\Production;
use App\Entity\Production\Lot;
use App\Service\Organisation\ChoixCampagne;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Uid\Uuid;
final class AffectationCampagnesMasse
{
    public function __construct(private EntityManagerInterface $em,private ChoixCampagne $campagnes,private Security $security) {}
    public function appliquer(array $ids,array $donnees): array
    {
        if (!$this->security->isGranted('ROLE_ADMIN') && !$this->security->isGranted('ROLE_DG')) throw new AccessDeniedException('Modification des campagnes non autorisée.');
        if (($donnees['confirmer_campagne']??'') !== 'oui') throw new \InvalidArgumentException('Confirmez la mise à jour des campagnes de la sélection.');
        if (!is_string($donnees['campagne_masse']??null) || !Uuid::isValid($donnees['campagne_masse'])) throw new \InvalidArgumentException('Sélectionnez une campagne cible valide.');
        if (count($ids)>500 || $ids===[]) throw new \InvalidArgumentException('Sélectionnez entre 1 et 500 lots.');
        foreach ($ids as $id) if (!is_string($id) || !Uuid::isValid($id)) throw new \InvalidArgumentException('Un identifiant de lot est invalide.');
        $ids=array_values(array_unique($ids));sort($ids,SORT_STRING);
        $connection=$this->em->getConnection();$connection->beginTransaction();
        try {
            $campagne=$this->campagnes->affectation(['campagne_id'=>$donnees['campagne_masse']],null,false);
            $this->em->refresh($campagne,LockMode::PESSIMISTIC_READ);
            $sousChoisie=$donnees['sous_campagne_masse']??'';
            if (!is_string($sousChoisie) || !in_array($sousChoisie,['','PRINCIPALE','INTERMEDIAIRE'],true)) throw new \InvalidArgumentException('Sous-campagne cible invalide.');
            $modifies=0;$inchangés=0;$ignores=[];
            foreach ($ids as $id) {
                $lot=$this->em->find(Lot::class,Uuid::fromString($id));
                if (!$lot) { $ignores[]='Lot introuvable : '.$id;continue; }
                $this->em->refresh($lot,LockMode::PESSIMISTIC_WRITE);
                $numero=$lot->getNumeroLot();
                if (!$lot->getCodeDossier()->isEmpty()) { $ignores[]=$numero.' : lié à un dossier d’embarquement';continue; }
                $date=$lot->getDateProd();
                if (!$date || !$campagne->contient($date)) { $ignores[]=$numero.' : date de production hors campagne cible';continue; }
                $sous=$this->campagnes->sousCampagne(['sous_campagne'=>$sousChoisie],$campagne,$date);
                if (!$sous || $campagne->sousCampagnePour($date)!==$sous) { $ignores[]=$numero.' : date hors sous-campagne cible';continue; }
                if ((string)$lot->getCampagne()?->getId()===(string)$campagne->getId() && $lot->getSousCampagne()===$sous) { ++$inchangés;continue; }
                $lot->setCampagne($campagne)->setSousCampagne($sous)->setUpdatedAt(new \DateTimeImmutable())->setUpdatedBy($this->security->getUser()?->getUserIdentifier()??'');
                ++$modifies;
            }
            $this->em->flush();$connection->commit();
            return ['modifies'=>$modifies,'inchanges'=>$inchangés,'ignores'=>$ignores,'campagne'=>$campagne->getNom()];
        } catch (\Throwable $e) {
            if ($connection->isTransactionActive()) $connection->rollBack();
            $this->em->clear();throw $e;
        }
    }
}
