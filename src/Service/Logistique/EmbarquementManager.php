<?php

declare(strict_types=1);

namespace App\Service\Logistique;

use App\Entity\Logistique\Client;
use App\Entity\Logistique\Dossier;
use App\Entity\Logistique\Navire;
use App\Entity\Logistique\Proprietaire;
use App\Entity\Production\Produit;
use App\Repository\Logistique\DossierRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Coeur metier des dossiers d'embarquement.
 *
 * Tout ce qui touche a un dossier (recherche, compteurs, ouverture,
 * cloture/reouverture) est rassemble ici. Les controleurs redeviennent de
 * simples passe-plats : ils lisent la requete, appellent ce service et
 * affichent le resultat. Une seule regle metier par methode, donc plus facile
 * a corriger sans casser les ecrans.
 */
class EmbarquementManager
{
    /** Nombre de dossiers par page dans la liste. */
    public const PAR_PAGE = 25;

    public function __construct(
        private readonly DossierRepository $dossiers,
        private readonly EntityManagerInterface $em,
        private readonly \App\Service\Organisation\ChoixCampagne $campagnes,
        private readonly \Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface $droits,
    ) {
    }

    // -----------------------------------------------------------------
    //  Recherche
    // -----------------------------------------------------------------

    /**
     * Nettoie les filtres recus de l'URL. Les valeurs invalides sont ignorees
     * (plutot que de faire echouer la page) et la valeur retenue est renvoyee
     * pour que le formulaire reste coherent avec le resultat affiche.
     *
     * @param array<string, mixed> $bruts
     *
     * @return array{q:string, statut:string, navire:string, du:string, au:string, tri:string}
     */
    public function normaliserFiltres(array $bruts): array
    {
        $filtres = [
            'campagne'=>$this->campagnes->filtre(($bruts['campagne']??'')===''?'toutes':$bruts['campagne']),
            'sous_campagne'=>in_array($bruts['sous_campagne']??'',['PRINCIPALE','INTERMEDIAIRE'],true)?$bruts['sous_campagne']:'',
            'tri'    => in_array(($bruts['tri'] ?? ''), ['historique_desc','historique_asc'], true) ? $bruts['tri'] : 'historique_desc',
            'q'      => trim((string) ($bruts['q'] ?? '')),
            'statut' => (string) ($bruts['statut'] ?? ''),
            'navire' => (string) ($bruts['navire'] ?? ''),
            'du'     => (string) ($bruts['du'] ?? ''),
            'au'     => (string) ($bruts['au'] ?? ''),
        ];

        if (!in_array($filtres['statut'], ['', 'encours', 'cloture', 'a_planifier'], true)) {
            $filtres['statut'] = '';
        }

        // Un identifiant de navire invalide ne doit pas casser la liste.
        if ($filtres['navire'] !== '') {
            try {
                Uuid::fromString($filtres['navire']);
            } catch (\Throwable) {
                $filtres['navire'] = '';
            }
        }

        foreach (['du', 'au'] as $cle) {
            if ($filtres[$cle] === '') {
                continue;
            }
            try {
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $filtres[$cle]);
                if (!$date || $date->format('Y-m-d') !== $filtres[$cle]) $filtres[$cle] = '';
            } catch (\Throwable) {
                $filtres[$cle] = '';
            }
        }

        return $filtres;
    }

    /**
     * Page de dossiers correspondant aux filtres.
     *
     * @param array{q:string, statut:string, navire:string, du:string, au:string, tri:string} $filtres
     *
     * @return array{dossiers: Dossier[], total:int, page:int, nbPages:int, parPage:int}
     */
    public function rechercher(array $filtres, int $page, int $parPage = self::PAR_PAGE): array
    {
        $page    = max(1, $page);
        $parPage = max(5, min(100, $parPage));

        $qb = $this->dossiers->createQueryBuilder('d')
            ->leftJoin('d.client', 'cl')->addSelect('cl')
            ->leftJoin('d.produit', 'p')->addSelect('p')
            ->leftJoin('d.proprietaire', 'pr')->addSelect('pr')
            ->leftJoin('d.code_navire', 'n')->addSelect('n')
            ->leftJoin('d.destination', 'de')->addSelect('de');

        $this->appliquerFiltres($qb, $filtres);

        // Le total est calcule sur la meme requete que la liste, sans les
        // objets hydrates : une seule requete de comptage, pas de collection
        // complete en memoire.
        $total = (int) (clone $qb)
            ->select('COUNT(DISTINCT d.id)')
            ->resetDQLPart('orderBy')
            ->getQuery()
            ->getSingleScalarResult();

        $dossiers = $qb
            ->orderBy('d.created_at', ($filtres['tri'] ?? 'historique_desc') === 'historique_asc' ? 'ASC' : 'DESC')
            ->addOrderBy('d.id', ($filtres['tri'] ?? 'historique_desc') === 'historique_asc' ? 'ASC' : 'DESC')
            ->setFirstResult(($page - 1) * $parPage)
            ->setMaxResults($parPage)
            ->getQuery()
            ->getResult();

        return [
            'dossiers' => $dossiers,
            'total'    => $total,
            'page'     => $page,
            'nbPages'  => max(1, (int) ceil($total / $parPage)),
            'parPage'  => $parPage,
        ];
    }

    /**
     * @param array{q:string, statut:string, navire:string, du:string, au:string, tri:string} $filtres
     */
    private function appliquerFiltres($qb, array $filtres): void
    {
        $this->campagnes->appliquer($qb,'d',$filtres['campagne']??$this->campagnes->filtre(null));
        if(in_array($filtres['sous_campagne']??'',['PRINCIPALE','INTERMEDIAIRE'],true)) $qb->andWhere('d.sousCampagne = :sous')->setParameter('sous',$filtres['sous_campagne']);
        if ($filtres['q'] !== '') {
            $qb->andWhere('(LOWER(d.numero_ot) LIKE :q OR LOWER(cl.nom_client) LIKE :q OR LOWER(n.nom) LIKE :q'
                    . ' OR LOWER(de.denomination) LIKE :q OR LOWER(pr.denomination) LIKE :q OR LOWER(p.libelle) LIKE :q)')
               ->setParameter('q', '%' . mb_strtolower($filtres['q'], 'UTF-8') . '%');
        }

        if ($filtres['statut'] === 'encours') {
            $qb->andWhere('(d.cloture = false OR d.cloture IS NULL)');
        } elseif ($filtres['statut'] === 'cloture') {
            $qb->andWhere('d.cloture = true');
        } elseif ($filtres['statut'] === 'a_planifier') {
            $qb->andWhere('d.date_embarquement IS NULL');
        }

        if ($filtres['navire'] !== '') {
            $qb->andWhere('d.code_navire = :navire')
               ->setParameter('navire', Uuid::fromString($filtres['navire']));
        }

        if ($filtres['du'] !== '') {
            $qb->andWhere('d.created_at >= :du')
               ->setParameter('du', new \DateTimeImmutable($filtres['du'] . ' 00:00:00'));
        }

        if ($filtres['au'] !== '') {
            $qb->andWhere('d.created_at < :au')
               ->setParameter('au', (new \DateTimeImmutable($filtres['au'] . ' 00:00:00'))->modify('+1 day'));
        }
    }

    /**
     * Compteurs du bandeau, en une seule requete.
     *
     * @return array{total:int, en_cours:int, clotures:int, a_planifier:int, ce_mois:int}
     */
    public function statistiques(?array $filtres=null): array
    {
        $qb=$this->dossiers->createQueryBuilder('d');
        $this->campagnes->appliquer($qb,'d',$filtres['campagne']??$this->campagnes->filtre(null));
        if(in_array($filtres['sous_campagne']??'',['PRINCIPALE','INTERMEDIAIRE'],true)) $qb->andWhere('d.sousCampagne = :sous')->setParameter('sous',$filtres['sous_campagne']);
        $compter=static fn($q): int => (int)$q->select('COUNT(d.id)')->getQuery()->getSingleScalarResult();
        return ['total'=>$compter(clone $qb), 'en_cours'=>$compter((clone $qb)->andWhere('d.cloture = false OR d.cloture IS NULL')), 'clotures'=>$compter((clone $qb)->andWhere('d.cloture = true')), 'a_planifier'=>$compter((clone $qb)->andWhere('d.date_embarquement IS NULL')), 'ce_mois'=>$compter((clone $qb)->andWhere('d.date_embarquement >= :mois AND d.date_embarquement < :suite')->setParameter('mois',new \DateTimeImmutable('first day of this month'))->setParameter('suite',new \DateTimeImmutable('first day of next month')))];
    }

    // -----------------------------------------------------------------
    //  Ouverture d'un dossier
    // -----------------------------------------------------------------

    /**
     * Cree un dossier d'embarquement a partir des donnees d'un formulaire.
     *
     * Le retour est toujours un tableau avec une cle `code` :
     *  - SUCCESS        : dossier cree (avec `dossier` et `id_dossier`) ;
     *  - EXISTS         : un dossier porte deja ce numero ;
     *  - MISSING_VALUES : au moins une reference manque ou est introuvable ;
     *  - BAD_DATA       : donnees illisibles.
     *
     * @param array<string, mixed> $donnees
     *
     * @return array{code:string, msg:string, id_dossier?:mixed, dossier?:Dossier}
     */
    public function ouvrir(array $donnees, ?string $auteur = null): array
    {
        if ($donnees === []) {
            return ['code' => 'BAD_DATA', 'msg' => "Données illisibles : aucun dossier d'embarquement n'a été créé."];
        }

        $numeroOt = strtoupper(trim((string) ($donnees['numero_ot'] ?? '')));
        if ($numeroOt === '') {
            return ['code' => 'MISSING_VALUES', 'msg' => "Le numéro d'OT est obligatoire."];
        }

        $references = [
            'client'       => ['cle' => 'code_clt',     'libelle' => 'le client',       'classe' => Client::class],
            'proprietaire' => ['cle' => 'code_proprio', 'libelle' => 'le propriétaire', 'classe' => Proprietaire::class],
            'produit'      => ['cle' => 'code_pdt',     'libelle' => 'le produit',      'classe' => Produit::class],
        ];

        $manquants = [];
        $entites   = [];
        foreach ($references as $nom => $ref) {
            $valeur = $donnees[$ref['cle']] ?? null;
            if (!is_string($valeur) || !\Symfony\Component\Uid\Uuid::isValid($valeur)) {
                $manquants[] = $ref['libelle'];
                continue;
            }
            $entite = $this->em->getRepository($ref['classe'])->find(\Symfony\Component\Uid\Uuid::fromString($valeur));
            if (!$entite) {
                $manquants[] = $ref['libelle'] . ' (identifiant ' . $valeur . ' introuvable)';
                continue;
            }
            $entites[$nom] = $entite;
        }

        if ($manquants !== []) {
            return [
                'code' => 'MISSING_VALUES',
                'msg'  => 'Merci de renseigner ' . implode(', ', $manquants) . '.',
            ];
        }

        $existant = $this->dossiers->findOneBy(['numero_ot' => $numeroOt]);
        if ($existant instanceof Dossier) {
            $date = $existant->getCreatedAt();

            return [
                'code'       => 'EXISTS',
                'msg'        => 'Le dossier ' . $numeroOt . ' existe déjà'
                    . ($date ? ' (créé le ' . $date->format('d/m/Y') . ')' : '') . '.',
                'id_dossier' => $existant->getId(),
                'dossier'    => $existant,
            ];
        }

        try { $campagne=$this->campagnes->affectation($donnees);$sous=$this->campagnes->sousCampagne($donnees,$campagne); } catch (\InvalidArgumentException $e) { return ['code'=>'MISSING_VALUES','msg'=>$e->getMessage()]; }
        $dossier = new Dossier();
        $dossier->setCampagne($campagne)->setSousCampagne($sous);
        $dossier->setNumeroOt($numeroOt);
        $dossier->setClient($entites['client']);
        $dossier->setProprietaire($entites['proprietaire']);
        $dossier->setProduit($entites['produit']);
        $dossier->setTonnage(0);
        $dossier->setNbTc(0);
        $dossier->setCreatedAt(new \DateTimeImmutable());
        $dossier->setCreatedBy($auteur !== null && $auteur !== '' ? $auteur : 'Admin');

        $this->em->persist($dossier);
        $this->em->flush();

        return [
            'code'       => 'SUCCESS',
            'msg'        => 'Dossier ' . $numeroOt . ' créé.',
            'id_dossier' => $dossier->getId(),
            'dossier'    => $dossier,
        ];
    }

    // -----------------------------------------------------------------
    //  Cloture / reouverture
    // -----------------------------------------------------------------

    /**
     * Inverse l'etat du dossier (cloture <-> en cours) et enregistre l'auteur.
     *
     * @return bool nouvel etat : true = cloture
     */
    public function basculerCloture(Dossier $dossier, ?string $auteur = null, ?bool $etatDemande = null): bool
    {
        return $this->em->wrapInTransaction(function () use ($dossier, $auteur, $etatDemande): bool {
            $this->em->refresh($dossier, \Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);
            $cloture = $etatDemande ?? !$dossier->isCloture();
            // Protection métier, même pour un appel qui ne passe pas par le bouton.
            if (!$cloture && !$this->droits->isGranted('ROLE_ADMIN')) {
                throw new \Symfony\Component\Security\Core\Exception\AccessDeniedException('Seul l’administrateur peut réouvrir un dossier clôturé.');
            }
            if ($cloture && !$this->droits->isGranted('ROLE_ADMIN') && !$this->droits->isGranted('ROLE_DL') && !$this->droits->isGranted('ROLE_SHIPPING')) {
                throw new \Symfony\Component\Security\Core\Exception\AccessDeniedException('Clôture réservée aux profils administrateur, DL et Shipping.');
            }
            if ($dossier->isCloture() === $cloture) return $cloture;
            $dossier->setCloture($cloture)->setUpdatedAt(new \DateTimeImmutable());
            if ($auteur !== null && trim($auteur) !== '') $dossier->setUpdatedBy(trim($auteur));
            $this->em->flush();
            return $cloture;
        });
    }

    /** Liste des navires pour le filtre de la page. */
    public function navires(): array
    {
        return $this->em->getRepository(Navire::class)->findBy([], ['nom' => 'ASC']);
    }
}
