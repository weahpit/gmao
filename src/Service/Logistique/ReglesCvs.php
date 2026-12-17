<?php

declare(strict_types=1);

namespace App\Service\Logistique;

use App\Entity\Logistique\{CvDeblocage, CvExecution, FormuleExport, Dossier, Proprietaire};
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;

/** Volumes en kg, controles en grammes entiers pour eviter les erreurs d'arrondi. */
final class ReglesCvs
{
    public function __construct(private EntityManagerInterface $em) {}

    public static function grammes(mixed $valeur): int
    {
        if (!is_scalar($valeur) || is_bool($valeur)) throw new \InvalidArgumentException('Volume invalide.');
        $texte = is_float($valeur) ? number_format($valeur, 3, '.', '') : trim((string) $valeur);
        $texte = str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], $texte);
        if (!preg_match('/^([0-9]{1,10})(?:\.([0-9]{1,3}))?$/D', $texte, $m)) {
            throw new \InvalidArgumentException('Utilisez un nombre positif en kg, avec au maximum trois decimales.');
        }
        return (int) $m[1] * 1000 + (int) str_pad($m[2] ?? '', 3, '0');
    }

    public static function kilos(int $grammes): string
    {
        return intdiv($grammes, 1000) . '.' . str_pad((string) ($grammes % 1000), 3, '0', STR_PAD_LEFT);
    }

    public function bilanDeblocage(CvDeblocage $cv): array
    {
        $accorde = self::grammes($cv->getPoids() ?? 0);
        $executions = $this->em->getRepository(CvExecution::class)->findBy(['code_cv_deblocage' => $cv]);
        $octroye = 0;
        foreach ($executions as $execution) $octroye += self::grammes($execution->getPoids() ?? 0);
        return ['volume' => $accorde / 1000, 'octroye' => $octroye / 1000, 'restant' => ($accorde - $octroye) / 1000];
    }

    public function bilanExecution(CvExecution $execution): array
    {
        $lignes = $this->em->createQueryBuilder()->select('f.utilise', 'p.libelle')->from(FormuleExport::class, 'f')
            ->leftJoin('f.dossier', 'd')->leftJoin('d.produit', 'p')
            ->where('f.execution = :execution')->setParameter('execution', $execution)->getQuery()->getArrayResult();
        $utilise = 0;
        foreach ($lignes as $ligne) {
            $utilise += PoidsFeve::grammesLibelle(self::grammes($ligne['utilise'] ?? 0), $ligne['libelle'] ?? null);
        }

        $volume = self::grammes($execution->getPoids() ?? 0);
        $historiques = $this->em->createQueryBuilder()->select('d.tonnage', 'p.libelle')->from(Dossier::class, 'd')
            ->leftJoin('d.produit', 'p')
            ->where('(LOWER(d.cv_execution) = :id OR LOWER(d.cv_execution) = :numero)')
            ->andWhere('NOT EXISTS (SELECT f2.id FROM ' . FormuleExport::class . ' f2 WHERE f2.dossier = d)')
            ->setParameter('id', strtolower((string) $execution->getId()))->setParameter('numero', mb_strtolower((string) $execution->getNumeroCvExecution()))
            ->getQuery()->getArrayResult();
        $historique = 0;
        foreach ($historiques as $ligne) {
            $historique += PoidsFeve::grammesLibelle(self::grammes($ligne['tonnage'] ?? 0), $ligne['libelle'] ?? null);
        }

        $consomme = $utilise + $historique;
        return ['volume' => $volume / 1000, 'consomme' => $consomme / 1000, 'restant' => ($volume - $consomme) / 1000];
    }

    public function creerDeblocage(string $numero, mixed $volume, Proprietaire $proprietaire, ?string $periode = null): CvDeblocage
    {
        $numero = $this->numero($numero, 25);
        $kg = self::grammes($volume);
        if ($kg <= 0) throw new \InvalidArgumentException('Le volume accorde doit etre superieur a zero.');
        if ($this->em->getRepository(CvDeblocage::class)->findOneBy(['numero_cv' => $numero])) throw new \InvalidArgumentException('Ce numero de CV deblocage existe deja.');
        $cv = (new CvDeblocage())->setNumeroCv($numero)->setPoids($kg / 1000)->setCodeProprietaire($proprietaire)->setPeriode($this->periode($periode));
        $this->em->persist($cv);
        $this->em->flush();
        return $cv;
    }

    public function creerExecution(CvDeblocage $deblocage, string $numero, mixed $volume, ?string $periode = null): CvExecution
    {
        $numero = $this->numero($numero, 25);
        if ($deblocage->getClotureLe() !== null) throw new \InvalidArgumentException('CV de déblocage clôturé : aucune nouvelle exécution.');
        if (!$deblocage->getCodeProprietaire()) throw new \InvalidArgumentException('Renseignez le proprietaire du CV de deblocage avant de creer une execution.');
        $grammes = self::grammes($volume);
        if ($grammes <= 0) throw new \InvalidArgumentException('Le volume du contrat d’execution est obligatoire et doit etre positif.');
        return $this->em->wrapInTransaction(function () use ($deblocage, $numero, $grammes, $periode): CvExecution {
            $this->em->refresh($deblocage, LockMode::PESSIMISTIC_WRITE);
            $restant = self::grammes(max(0, $this->bilanDeblocage($deblocage)['restant']));
            if ($grammes > $restant) throw new \InvalidArgumentException('Le contrat depasse le volume deblocage restant : ' . self::kilos($restant) . ' kg.');
            if ($this->em->getRepository(CvExecution::class)->findOneBy(['code_cv_deblocage' => $deblocage, 'numero_cv_execution' => $numero])) throw new \InvalidArgumentException('Ce contrat d’execution existe deja.');
            $cv = (new CvExecution())->setNumeroCvExecution($numero)->setPoids($grammes / 1000)->setCodeCvDeblocage($deblocage)->setPeriode($this->periode($periode));
            $this->em->persist($cv);
            return $cv;
        });
    }

    /** Corrige le volume, le numéro ou la période d'un contrat d'exécution. */
    public function modifierVolumeExecution(CvExecution $execution, mixed $volume, ?string $periode = null, ?string $numero = null): void
    {
        if ($execution->getClotureLe() !== null || $execution->getCodeCvDeblocage()?->getClotureLe() !== null) throw new \InvalidArgumentException('CV clôturé : volume non modifiable. Réouvrez-le d’abord.');
        $kg = self::grammes($volume);
        if ($kg <= 0 || !$execution->getCodeCvDeblocage()) throw new \InvalidArgumentException('Volume positif et CV deblocage requis.');
        $numeroCv = $this->numero($numero ?? (string) $execution->getNumeroCvExecution(), 25);
        $existant = $this->em->getRepository(CvExecution::class)->findOneBy(['numero_cv_execution' => $numeroCv]);
        if ($existant && (string) $existant->getId() !== (string) $execution->getId()) throw new \InvalidArgumentException('Ce numéro de contrat d’exécution existe déjà.');
        $this->em->wrapInTransaction(function () use ($execution, $kg, $periode, $numeroCv): void {
            $deb = $execution->getCodeCvDeblocage();
            $this->em->refresh($deb, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($execution, LockMode::PESSIMISTIC_WRITE);
            $bilan = $this->bilanExecution($execution);
            if ($kg < self::grammes($bilan['consomme'])) throw new \InvalidArgumentException('Volume inferieur aux formules deja consommees.');
            $total = self::grammes($this->bilanDeblocage($deb)['octroye']) - self::grammes($execution->getPoids() ?? 0) + $kg;
            if ($total > self::grammes($deb->getPoids() ?? 0)) throw new \InvalidArgumentException('Le total des executions depasse le CV deblocage.');
            $execution->setPoids($kg / 1000)->setNumeroCvExecution($numeroCv);
            if ($periode !== null) $execution->setPeriode($this->periode($periode));
        });
    }

    /** Corrige le volume accordé d'un CV de déblocage sans passer sous les octrois déjà consentis. */
    public function modifierDeblocage(CvDeblocage $cv, mixed $volume, ?string $periode = null, ?string $numero = null): void
    {
        if ($cv->getClotureLe() !== null) throw new \InvalidArgumentException('CV clôturé : volume non modifiable. Réouvrez-le d’abord.');
        $kg = self::grammes($volume);
        if ($kg <= 0) throw new \InvalidArgumentException('Le volume accordé doit être supérieur à zéro.');
        $numeroCv = $this->numero($numero ?? (string) $cv->getNumeroCv(), 25);
        $existant = $this->em->getRepository(CvDeblocage::class)->findOneBy(['numero_cv' => $numeroCv]);
        if ($existant && (string) $existant->getId() !== (string) $cv->getId()) throw new \InvalidArgumentException('Ce numéro de CV de déblocage existe déjà.');
        $this->em->wrapInTransaction(function () use ($cv, $kg, $periode, $numeroCv): void {
            $this->em->refresh($cv, LockMode::PESSIMISTIC_WRITE);
            $bilan = $this->bilanDeblocage($cv);
            if ($kg < self::grammes($bilan['octroye'])) throw new \InvalidArgumentException('Le volume accordé ne peut pas être inférieur aux exécutions déjà octroyées (' . self::kilos(self::grammes($bilan['octroye'])) . ' kg).');
            $cv->setPoids($kg / 1000)->setNumeroCv($numeroCv);
            if ($periode !== null) $cv->setPeriode($this->periode($periode));
        });
    }

    /** Corrige une formule et recalcule sa consommation en poids fève. */
    public function modifierFormule(FormuleExport $formule, mixed $volume, ?string $numero = null): void
    {
        $execution = $formule->getExecution();
        if (!$execution) throw new \InvalidArgumentException('Formule sans contrat d’exécution.');
        if ($formule->getDossier()?->isCloture()) throw new \InvalidArgumentException('Dossier clôturé : rouvrez-le avant de corriger sa formule.');
        if ($execution->getClotureLe() !== null || $execution->getCodeCvDeblocage()?->getClotureLe() !== null) throw new \InvalidArgumentException('CV clôturé : formule non modifiable.');
        $kg = self::grammes($volume);
        if ($kg <= 0) throw new \InvalidArgumentException('Le volume de la formule doit être supérieur à zéro.');
        $numeroFormule = $this->numero($numero ?? (string) $formule->getNumero(), 60);
        $existant = $this->em->getRepository(FormuleExport::class)->findOneBy(['numero' => $numeroFormule]);
        if ($existant && (string) $existant->getId() !== (string) $formule->getId()) throw new \InvalidArgumentException('Ce numéro de formule existe déjà.');
        $this->em->wrapInTransaction(function () use ($formule, $execution, $kg, $numeroFormule): void {
            $this->em->refresh($execution, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($formule, LockMode::PESSIMISTIC_WRITE);
            $produit = $formule->getDossier()?->getProduit();
            $bilan = $this->bilanExecution($execution);
            $ancien = PoidsFeve::grammes(self::grammes($formule->getUtilise()), $produit);
            $nouveau = PoidsFeve::grammes($kg, $produit);
            $disponible = self::grammes(max(0, $bilan['restant'])) + $ancien;
            if ($nouveau > $disponible) throw new \InvalidArgumentException('La formule dépasse le reste du contrat d’exécution (' . self::kilos($disponible) . ' kg fève disponibles).');
            $formule->setNumero($numeroFormule)->setVolume(self::kilos($kg))->setUtilise(self::kilos($kg));
        });
    }

    /** Le volume d'une formule est derive de son chargement, jamais saisi a la creation. */
    public function creerFormule(CvExecution $execution, string $numero, ?array $fichier = null): FormuleExport
    {
        $numero = $this->numero($numero, 60);
        if ($execution->getClotureLe() !== null || $execution->getCodeCvDeblocage()?->getClotureLe() !== null) throw new \InvalidArgumentException('CV clôturé : aucune nouvelle formule.');
        if (!$execution->getCodeCvDeblocage()?->getCodeProprietaire()) throw new \InvalidArgumentException('Le CV d’execution doit etre lie a un deblocage avec proprietaire.');
        return $this->em->wrapInTransaction(function () use ($execution, $numero, $fichier): FormuleExport {
            $this->em->refresh($execution, LockMode::PESSIMISTIC_WRITE);
            if ($this->em->getRepository(FormuleExport::class)->findOneBy(['numero'=>$numero])) throw new \InvalidArgumentException('Numero de formule deja utilise.');
            $f = (new FormuleExport())->setExecution($execution)->setNumero($numero)->setVolume('0.000')->setUtilise('0.000');
            if ($fichier) $f->setFichier($fichier['fichier'])->setNomOriginal($fichier['nom']);
            $this->em->persist($f);
            return $f;
        });
    }

    /** Une formule : total automatique. Plusieurs : repartition, somme exactement egale au net TC. */
    public static function repartirPoids(array $affectations, int $poidsGrammes): array
    {
        if ($poidsGrammes < 0) throw new \InvalidArgumentException('Poids negatif interdit.');
        foreach ($affectations as $a) if (!is_array($a)) throw new \InvalidArgumentException('Formule invalide.');
        $affectations = array_values(array_filter($affectations, static fn(array $a): bool => trim((string)($a['id'] ?? '')) !== '' || trim((string)($a['volume'] ?? '')) !== ''));
        if (!$affectations) return [];
        if (count($affectations) === 1 || $poidsGrammes === 0) {
            foreach ($affectations as &$a) $a['volume'] = self::kilos($poidsGrammes);
            unset($a);
        } else {
            $somme = 0;
            foreach ($affectations as &$a) {
                $g = self::grammes(($a['volume'] ?? '') === '' ? 0 : $a['volume']);
                $somme += $g;
                $a['volume'] = self::kilos($g);
            }
            unset($a);
            if ($somme !== $poidsGrammes) throw new \InvalidArgumentException('La repartition entre formules doit totaliser exactement le poids net des conteneurs : '.self::kilos($poidsGrammes).' kg.');
        }
        return $affectations;
    }

    /** Saisie progressive : couverture partielle autorisee, plafonds toujours controles. */
    public function affecter(Dossier $dossier, array $affectations, int $poidsGrammes): void
    {
        if (!$this->em->getConnection()->isTransactionActive()) throw new \LogicException('Affectation hors transaction.');
        if ($poidsGrammes < 0) throw new \InvalidArgumentException('Poids negatif interdit.');
        $affectations = self::repartirPoids($affectations, $poidsGrammes);
        $fichiers = $dossier->getId() ? $this->em->getRepository(FormuleExport::class)->findBy(['dossier' => $dossier]) : [];
        $choisies = [];
        foreach ($affectations as $a) {
            if (!is_array($a)) throw new \InvalidArgumentException('Formule invalide.');
            $id = strtolower((string) ($a['id'] ?? ''));
            if ($id === '' && trim((string) ($a['volume'] ?? '')) === '') continue;
            if (!\Symfony\Component\Uid\Uuid::isValid($id) || isset($choisies[$id])) throw new \InvalidArgumentException('Formule manquante ou selectionnee deux fois.');
            $formule = $this->em->find(FormuleExport::class, \Symfony\Component\Uid\Uuid::fromString($id));
            $kg = self::grammes(($a['volume'] ?? '') === '' ? 0 : $a['volume']);
            if (!$formule) throw new \InvalidArgumentException('Formule inconnue.');
            $choisies[$id] = ['formule' => $formule, 'kg' => $kg, 'imputation' => $poidsGrammes > 0 ? $kg : 0];
        }
        $executions = [];
        foreach (array_merge($fichiers, array_column($choisies, 'formule')) as $f) {
            $e = $f->getExecution();
            $executions[(string) $e->getId()] = $e;
        }
        ksort($executions);
        foreach ($executions as $e) $this->em->refresh($e, LockMode::PESSIMISTIC_WRITE);
        $ancien = [];
        foreach ($fichiers as $f) {
            $this->em->refresh($f, LockMode::PESSIMISTIC_WRITE);
            $id = (string) $f->getExecution()->getId();
            $ancien[$id] = ($ancien[$id] ?? 0) + PoidsFeve::grammes(self::grammes($f->getUtilise()), $f->getDossier()?->getProduit());
        }
        $nouveau = []; $total = 0; $deblocages = [];
        foreach ($choisies as $a) {
            $f = $a['formule'];
            $this->em->refresh($f, LockMode::PESSIMISTIC_WRITE);
            if ($f->getDossier() && (string) $f->getDossier()->getId() !== (string) $dossier->getId()) throw new \InvalidArgumentException('Une formule est deja affectee a un autre dossier.');
            $e = $f->getExecution(); $deb = $e->getCodeCvDeblocage();
            if (!$deb || (string) $deb->getCodeProprietaire()?->getId() !== (string) $dossier->getProprietaire()?->getId()) throw new \InvalidArgumentException('Le proprietaire du dossier et celui des CV doivent correspondre.');
            // Les formules d'un dossier peuvent provenir de CV de deblocage differents (meme proprietaire) ;
            // plusieurs executions sont egalement possibles.
            $deblocages[(string) $deb->getId()] = $deb->getNumeroCv();
            $id = (string) $e->getId();
            $nouveau[$id] = ($nouveau[$id] ?? 0) + PoidsFeve::grammes($a['imputation'], $dossier->getProduit());
            $total += $a['imputation'];
        }
        if ($total > $poidsGrammes) throw new \InvalidArgumentException('Les volumes imputes aux formules depassent le poids net charge. Reduisez les imputations.');
        foreach ($executions as $id => $e) {
            $reste = self::grammes(max(0, $this->bilanExecution($e)['restant'])) + ($ancien[$id] ?? 0);
            if (($nouveau[$id] ?? 0) > $reste) throw new \InvalidArgumentException('Contrat ' . $e->getNumeroCvExecution() . ' insuffisant : ' . self::kilos($reste) . ' kg disponibles.');
        }
        foreach ($fichiers as $f) $f->setDossier(null)->setVolume('0.000')->setUtilise('0.000');
        foreach ($choisies as $a) $a['formule']->setDossier($dossier)->setVolume(self::kilos($a['imputation']))->setUtilise(self::kilos($a['imputation']));
        $dossier->setCvDeblocage($deblocages ? (string) array_key_first($deblocages) : null)->setCvExecution($nouveau ? (string) array_key_first($nouveau) : null)->setFormule($choisies !== []);
    }

    private function dossierReference(string $champ,string $id,?string $numero): bool {
        if(!in_array($champ,['cv_execution','cv_deblocage'],true))throw new \LogicException('Champ historique interdit.');
        $q=$this->em->createQueryBuilder()->select('COUNT(d.id)')->from(Dossier::class,'d')
            ->where('LOWER(TRIM(d.'.$champ.')) = :id')->setParameter('id',strtolower($id));
        $n=mb_strtolower(trim((string)$numero));
        if($n!=='')$q->orWhere('LOWER(TRIM(d.'.$champ.')) = :numero')->setParameter('numero',$n);
        return (int)$q->getQuery()->getSingleScalarResult()>0;
    }
    public function supprimerDeblocage(CvDeblocage $cv): void {
        $this->em->wrapInTransaction(function()use($cv): void {
            $this->em->refresh($cv,LockMode::PESSIMISTIC_WRITE);
            if($this->em->getRepository(CvExecution::class)->count(['code_cv_deblocage'=>$cv])>0)throw new \InvalidArgumentException('Suppression impossible : ce CV de déblocage possède des CV d’exécution. Supprimez d’abord les éléments enfants inutilisés.');
            if($this->dossierReference('cv_deblocage',(string)$cv->getId(),$cv->getNumeroCv()))throw new \InvalidArgumentException('Suppression impossible : ce CV de déblocage est référencé par un dossier, y compris historique.');
            $this->em->remove($cv);
        });
    }
    public function supprimerExecution(CvExecution $cv): void {
        $this->em->wrapInTransaction(function()use($cv): void {
            if($cv->getCodeCvDeblocage())$this->em->refresh($cv->getCodeCvDeblocage(),LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($cv,LockMode::PESSIMISTIC_WRITE);
            if($this->em->getRepository(FormuleExport::class)->count(['execution'=>$cv])>0)throw new \InvalidArgumentException('Suppression impossible : ce CV d’exécution possède des formules. Supprimez d’abord les formules inutilisées.');
            if($this->dossierReference('cv_execution',(string)$cv->getId(),$cv->getNumeroCvExecution()))throw new \InvalidArgumentException('Suppression impossible : ce CV d’exécution est référencé par un dossier, y compris historique.');
            $this->em->remove($cv);
        });
    }
    /** Le fichier ne sera nettoyé qu’après la validation de la transaction. */
    public function supprimerFormule(FormuleExport $f): ?string {
        return $this->em->wrapInTransaction(function()use($f): ?string {
            if($f->getExecution())$this->em->refresh($f->getExecution(),LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($f,LockMode::PESSIMISTIC_WRITE);
            if($f->getDossier()||self::grammes($f->getUtilise())>0||self::grammes($f->getVolume())>0)throw new \InvalidArgumentException('Suppression impossible : cette formule est affectée à un dossier ou possède un volume imputé. Retirez d’abord son affectation dans le dossier ouvert.');
            $fichier=$f->getFichier();$this->em->remove($f);return $fichier;
        });
    }

    private function numero(string $numero, int $max): string
    {
        $numero = mb_strtoupper(trim($numero));
        if ($numero === '' || mb_strlen($numero) > $max) throw new \InvalidArgumentException('Numero obligatoire (maximum ' . $max . ' caracteres).');
        return $numero;
    }

    private function periode(?string $v): ?string
    {
        $v = mb_strtoupper(trim((string) $v), 'UTF-8');
        if (mb_strlen($v) > 100) throw new \InvalidArgumentException('Période : 100 caractères maximum.');
        return $v !== '' ? $v : null;
    }

}
