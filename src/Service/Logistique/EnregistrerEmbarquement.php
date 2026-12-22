<?php

declare(strict_types=1);

namespace App\Service\Logistique;

use App\Entity\Logistique\{Dossier, SuiviEmbarquement, Client, Proprietaire, Navire, Tc, Destination, Banque, Transitaire, CompagnieNavigation};
use App\Entity\Production\{Produit, Lot};
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;
use Symfony\Component\Uid\Uuid;

final class EnregistrerEmbarquement
{
    public function __construct(private EntityManagerInterface $em, private ReglesCvs $cvs, private DocumentsExport $documents, private \App\Service\Organisation\ChoixCampagne $campagnes) {}

    /** Creation/edition atomique : stock, TC, formules, dossier et liste de documents. */
    public function enregistrer(array $donnees, array $conteneurs, array $formules, string $auteur, ?Dossier $dossier = null): Dossier
    {
        foreach (['numero_ot','booking','port_embarquement','numero_bl','rapport_empotage','contrat_africao','port_destination'] as $cle) {
            if (isset($donnees[$cle]) && is_string($donnees[$cle])) $donnees[$cle] = mb_strtoupper($donnees[$cle], 'UTF-8');
        }
        foreach ($conteneurs as &$tc) {
            if (is_array($tc)) foreach (['tc','plomb'] as $cle) {
                if (isset($tc[$cle]) && is_string($tc[$cle])) $tc[$cle] = mb_strtoupper($tc[$cle], 'UTF-8');
            }
            if (is_array($tc) && is_array($tc['lots'] ?? null)) foreach ($tc['lots'] as &$l) if (is_array($l)) $l['id'] = strtolower((string) ($l['id'] ?? ''));
            unset($l);
        }
        unset($tc);
        $conteneurs = array_map(static function (array $tc): array {
            $tc['typeTc'] = $tc['typeTc'] ?? 'Tc20';
            $tc['lots'] = array_values(array_filter($tc['lots'] ?? [], static function ($l): bool {
                if (!is_array($l)) throw new \InvalidArgumentException('Ligne de lot invalide.');
                $poids = trim((string) ($l['qteExporter'] ?? ''));
                $kg = ReglesCvs::grammes($poids === '' ? 0 : $poids);
                $colis = filter_var(($l['nbCartons'] ?? '') === '' ? 0 : $l['nbCartons'], FILTER_VALIDATE_INT);
                if ($colis === false || $colis < 0 || $colis > 10000000) throw new \InvalidArgumentException('Nombre de sacs invalide.');
                return trim((string) ($l['id'] ?? '')) !== '' || $kg !== 0 || $colis !== 0;
            }));
            return $tc;
        }, $conteneurs);
        $conteneurs = array_values(array_filter($conteneurs, static fn (array $tc): bool => trim((string) ($tc['tc'] ?? '')) !== '' || trim((string) ($tc['plomb'] ?? '')) !== '' || $tc['lots'] !== []));
        $formules = array_values(array_filter($formules, static function ($a): bool {
            if (!is_array($a)) throw new \InvalidArgumentException('Formule invalide.');
            return trim((string) ($a['id'] ?? '')) !== '' || trim((string) ($a['volume'] ?? '')) !== '';
        }));
        if (count($conteneurs) > 100 || count($formules) > 30) throw new \InvalidArgumentException('Au maximum 100 conteneurs et 30 formules par dossier.');
        return $this->em->wrapInTransaction(function () use ($donnees, $conteneurs, $formules, $auteur, $dossier): Dossier {
            if ($dossier) {
                $this->em->refresh($dossier, LockMode::PESSIMISTIC_WRITE);
                if ($dossier->isCloture()) throw new \InvalidArgumentException('Dossier clôturé : demander à l’administrateur de le réouvrir avant modification.');
            }
            $creation = $dossier === null;
            $dossier ??= new Dossier();
            $campagne=$this->campagnes->affectation($donnees,$dossier->getCampagne(),$creation);
            $sous=$this->campagnes->sousCampagne($donnees,$campagne,null,$campagne===$dossier->getCampagne()?$dossier->getSousCampagne():null);
            $dossier->setCampagne($campagne)->setSousCampagne($sous);
            // Les métadonnées proviennent exclusivement du stockage contrôlé par le serveur.
            // Sans nouveau fichier, conserver les instructions existantes.
            if (isset($donnees['_instructions_fichier'])) {
                $fichier=$donnees['_instructions_fichier'];$nom=$donnees['_instructions_nom']??null;
                if (!is_string($fichier) || !preg_match('/^[a-f0-9]{32}\.(pdf|docx?|xlsx?|jpe?g|png|webp)$/D',$fichier) || !is_string($nom) || mb_strlen($nom)>255) throw new \InvalidArgumentException('Instructions : métadonnées de fichier invalides.');
                $dossier->setInstructionsFichier($fichier)->setInstructionsNom($nom);
            }
            $numero = mb_strtoupper(trim((string) ($donnees['numero_ot'] ?? '')));
            if ($numero === '' || mb_strlen($numero) > 20) throw new \InvalidArgumentException('Numero OT obligatoire (20 caracteres maximum).');
            $existant = $this->em->getRepository(Dossier::class)->findOneBy(['numero_ot' => $numero]);
            if ($existant && (string) $existant->getId() !== (string) $dossier->getId()) throw new \InvalidArgumentException('Ce numero OT existe deja.');
            $client = $this->reference(Client::class, $donnees['client'] ?? '');
            $proprietaire = $this->reference(Proprietaire::class, $donnees['proprietaire'] ?? '');
            $produit = $this->reference(Produit::class, $donnees['produit'] ?? '');
            if (!$produit->getCodeProprio() || (string) $produit->getCodeProprio()->getId() !== (string) $proprietaire->getId()) throw new \InvalidArgumentException('Ce produit appartient a un autre proprietaire.');
            if (!$creation && ((string) $dossier->getClient()?->getId() !== (string) $client->getId() || (string) $dossier->getProduit()?->getId() !== (string) $produit->getId())) throw new \InvalidArgumentException('Le client et le produit d’un dossier suivi ne peuvent pas etre changes : creez un nouveau dossier pour conserver sa tracabilite documentaire.');
            $dossier->setNumeroOt($numero)->setClient($client)->setProprietaire($proprietaire)->setProduit($produit);
            $dossier->setCodeNavire(($donnees['navire'] ?? '') !== '' ? $this->reference(Navire::class, $donnees['navire']) : null);
            $dossier->setDestination(($donnees['destination'] ?? '') !== '' ? $this->reference(Destination::class, $donnees['destination']) : null);
            foreach (['banque_nantissement'=>[Banque::class,'setBanqueNantissement'], 'transitaire'=>[Transitaire::class,'setTransitaire'], 'compagnie_navigation'=>[CompagnieNavigation::class,'setCompagnieNavigation']] as $cle=>[$classe,$setter]) {
                $dossier->$setter(($donnees[$cle] ?? '') !== '' ? $this->reference($classe,$donnees[$cle]) : null);
            }
            foreach (['booking'=>['setBooking',100], 'port_embarquement'=>['setPortEmbarquement',150], 'numero_bl'=>['setNumeroBl',100]] as $cle=>[$setter,$limite]) {
                $v=trim((string) ($donnees[$cle] ?? ''));
                if (mb_strlen($v)>$limite) throw new \InvalidArgumentException($cle.' : '.$limite.' caractères maximum.');
                $dossier->$setter($v ?: null);
            }
            $adresse = trim((string) ($donnees['adresse'] ?? ''));
            if (mb_strlen($adresse) > 255) throw new \InvalidArgumentException('adresse : 255 caractères maximum.');
            $dossier->setAdresse($adresse ?: null);
            if ($creation) $dossier->setCreatedAt(new \DateTimeImmutable())->setCreatedBy($auteur)->setCloture(false);
            $dossier->setUpdatedAt(new \DateTimeImmutable())->setUpdatedBy($auteur);
            $suivi = $creation ? null : $this->em->getRepository(SuiviEmbarquement::class)->findOneBy(['dossier' => $dossier]);
            if (!$creation && !$suivi && (!$dossier->getTcs()->isEmpty() || ($dossier->getTonnage() ?? 0) > 0)) throw new \InvalidArgumentException('Dossier historique sans detail des lots charges : rapprochez les donnees avant toute edition des quantites.');
            if ($suivi) $this->em->refresh($suivi, LockMode::PESSIMISTIC_WRITE);
            $suivi ??= (new SuiviEmbarquement())->setDossier($dossier);
            if(isset($donnees['_rapports_avant']) && $donnees['_rapports_avant']!==$suivi->getRapportsFichiers())throw new \InvalidArgumentException('Rapports modifiés par une autre session : rechargez.');
            if(isset($donnees['_photos_avant']) && $donnees['_photos_avant']!==$suivi->getPhotosEmpotage())throw new \InvalidArgumentException('Photos modifiées par une autre session : rechargez.');
            ValeursTaxesV115::appliquer($suivi,$donnees,$proprietaire,$produit);
            $anciensSacs = []; $ancienneReservation = []; $demandes = []; $lots = []; $numeros = [];
            // Les reservations de ce dossier sont restituees avant recalcul.
            // Un lot peut etre reparti entre plusieurs conteneurs.
            foreach ($suivi->getConteneurs() as $tc) foreach ($tc['lots'] as $l) {
                $id = $l['id']; $ancienneReservation[$id] = ($ancienneReservation[$id] ?? 0) + ReglesCvs::grammes(($l['qteExporter'] ?? '') === '' ? 0 : $l['qteExporter']);
                $anciensSacs[$id] = ($anciensSacs[$id] ?? 0) + (int) ($l['nbCartons'] ?? 0);
            }
            foreach ($conteneurs as $tc) {
                if (!is_array($tc) || !is_array($tc['lots'] ?? null)) throw new \InvalidArgumentException('Liste des lots du conteneur invalide.');
                $numeroTc = strtoupper(trim((string) ($tc['tc'] ?? '')));
                if (mb_strlen($numeroTc) > 50 || ($numeroTc !== '' && isset($numeros[$numeroTc]))) throw new \InvalidArgumentException('Numero de conteneur trop long ou en doublon.');
                if ($numeroTc !== '') $numeros[$numeroTc] = true;
                if (!in_array($tc['typeTc'] ?? '', ['Tc20', 'Tc40'], true)) throw new \InvalidArgumentException('Type de conteneur invalide.');
                if (count($tc['lots']) > 200) throw new \InvalidArgumentException('Au maximum 200 lots par conteneur.');
                $doublons = [];
                foreach ($tc['lots'] as $l) {
                    if (!is_array($l)) throw new \InvalidArgumentException('Ligne de lot invalide.');
                    $id = (string) ($l['id'] ?? '');
                    if (!Uuid::isValid($id) || isset($doublons[$id])) throw new \InvalidArgumentException('Lot invalide ou duplique dans un conteneur.');
                    $doublons[$id] = true;
                    $kg = ReglesCvs::grammes(($l['qteExporter'] ?? '') === '' ? 0 : $l['qteExporter']);
                    $colis = filter_var(($l['nbCartons'] ?? '') === '' ? 0 : $l['nbCartons'], FILTER_VALIDATE_INT);
                    if ($colis === false || $colis < 0 || $colis > 10000000) throw new \InvalidArgumentException('Nombre de sacs invalide.');
                    if ($kg <= 0) throw new \InvalidArgumentException('Le poids net charge doit etre superieur a zero.');
                    $demandes[$id] = ($demandes[$id] ?? 0) + $kg;
                }
            }
            $idsLots = array_unique(array_merge(array_keys($ancienneReservation), array_keys($demandes)));
            sort($idsLots);
            foreach ($idsLots as $id) {
                $lot = $this->reference(Lot::class, $id);
                $this->em->refresh($lot, LockMode::PESSIMISTIC_WRITE);
                $base = ReglesCvs::grammes($lot->getPoidsNetDispo() ?? $lot->getPnTh() ?? 0);
                $disponible = $base + ($ancienneReservation[$id] ?? 0);
                if (isset($demandes[$id]) && (string) $lot->getCodeProduit()?->getId() !== (string) $produit->getId()) throw new \InvalidArgumentException('Un lot ne correspond pas au produit du dossier.');
                if(isset($demandes[$id]) && (string)$lot->getCodeProprio()?->getId() !== (string)$proprietaire->getId())throw new \InvalidArgumentException('Un lot ne correspond pas au propriétaire du dossier.');
                if (($demandes[$id] ?? 0) > $disponible) throw new \InvalidArgumentException('Lot ' . $lot->getNumeroLot() . ' : seulement ' . ReglesCvs::kilos($disponible) . ' kg disponibles.');
                $unitaire = CalculEmballages::poidsUnitaire($lot);
                $refNet = ReglesCvs::grammes($lot->getPnTh() ?? 0);
                $refSacs = $lot->getNbSacs() > 0 ? (int) round($lot->getNbSacs()) : ($unitaire > 0 ? (int) round(($lot->getPnTh() ?? 0) / $unitaire) : 0);
                $sacs = max(0, ($lot->getSacsRestants() ?? ($unitaire > 0 ? (int) round($base / 1000 / $unitaire) : 0)) + ($anciensSacs[$id] ?? 0));
                $restePoids = $disponible;
                $resteSacs = $sacs;
                // Recalcul serveur : ne jamais faire confiance au nombre envoye
                // par le navigateur. Ordre identique a celui du formulaire.
                foreach ($conteneurs as &$conteneur) {
                    foreach ($conteneur['lots'] as &$ligne) {
                        if ($ligne['id'] !== $id) continue;
                        $charge = ReglesCvs::grammes($ligne['qteExporter']);
                        $nombre = !empty($conteneur['vrac']) ? 0 : CalculEmballages::nombre(
                            $charge, $refNet, $refSacs, $restePoids, $resteSacs, $unitaire
                        );
                        $ligne['nbCartons'] = $nombre;
                        $resteSacs -= $nombre;
                        $restePoids -= $charge;
                    }
                    unset($ligne);
                }
                unset($conteneur);
                $lot->setSacsRestants($resteSacs);
                $lot->setPoidsNetDispo(($disponible - ($demandes[$id] ?? 0)) / 1000);
                $lots[$id] = $lot;
            }
            $snapshot = []; $total = 0;
            foreach ($dossier->getLots()->toArray() as $l) $dossier->removeLot($l);
            foreach ($dossier->getTcs()->toArray() as $tc) { $dossier->removeTc($tc); if ($tc->getCodeDossier()->isEmpty()) $this->em->remove($tc); }
            foreach ($conteneurs as $tc) {
                $lignes = []; $net = 0;
                foreach ($tc['lots'] as $l) {
                    $lot = $lots[$l['id']]; $kg = ReglesCvs::grammes(($l['qteExporter'] ?? '') === '' ? 0 : $l['qteExporter']);
                    $refNet = ReglesCvs::grammes($lot->getPnTh() ?? 0);
                    $brut = $refNet > 0 ? ($lot->getPbTht() ?? 0) * $kg / $refNet : 0;
                    $lignes[] = ['id' => (string) $lot->getId(), 'numero' => $lot->getNumeroLot(), 'nbCartons' => (int) ($l['nbCartons'] ?? 0), 'qteExporter' => ReglesCvs::kilos($kg), 'pbExporter' => round($brut, 3)];
                    $dossier->addLot($lot); $net += $kg;
                }
                $numeroTc = strtoupper(trim((string) ($tc['tc'] ?? '')));
                if ($numeroTc !== '') {
                $projection = (new Tc())->setNumeroTc($numeroTc)->setTypeTc($tc['typeTc'])->setPnTh($net / 1000)->setPnReel($net / 1000);
                $this->em->persist($projection); $dossier->addTc($projection);
                }
                $snapshot[] = ['tc' => $numeroTc, 'typeTc' => $tc['typeTc'], 'plomb' => mb_substr(trim((string) ($tc['plomb'] ?? '')), 0, 100), 'vrac' => (bool) ($tc['vrac'] ?? false), 'lots' => $lignes];
                $total += $net;
            }
            $formules = ReglesCvs::repartirPoids($formules, $total);
            $this->cvs->affecter($dossier, $formules, $total);
            $tonnage = $total / 1000;
            $nbTc = count($snapshot);
            // Création mobile simplifiée : aucun conteneur/lot détaillé n'est
            // saisi, mais l'agent déclare un tonnage (kg) et un nombre de TC.
            // Le calcul par conteneurs reste prioritaire dès qu'il y en a.
            if ($conteneurs === [] && isset($donnees['tonnage_kg']) && is_numeric($donnees['tonnage_kg'])) {
                $tonnage = max(0, (float) $donnees['tonnage_kg']) / 1000;
                $nbTc = isset($donnees['nb_tc']) && is_numeric($donnees['nb_tc'])
                    ? max(0, (int) $donnees['nb_tc'])
                    : 0;
            }
            $dossier->setTonnage($tonnage)->setNbTc($nbTc);
            foreach (['date_ot'=>'setDateOt', 'date_bl'=>'setDateBl', 'date_empotage' => 'setDateEmpotage', 'date_relevage' => 'setDateRelevage', 'date_embarquement' => 'setDateEmbarquement', 'eta' => 'setEta', 'date_remise' => 'setRemiseDoc'] as $cle => $methode) {
                $v = (string) ($donnees[$cle] ?? '');
                $d = $v !== '' ? \DateTime::createFromFormat('!Y-m-d', $v) : null;
                if ($v !== '' && (!$d || $d->format('Y-m-d') !== $v)) throw new \InvalidArgumentException('Date invalide : ' . $cle);
                $dossier->$methode($d ?: null);
            }
            if ($dossier->getRemiseDoc() && (!$dossier->getDateEmbarquement() || $dossier->getRemiseDoc() < $dossier->getDateEmbarquement())) throw new \InvalidArgumentException('La remise documentaire doit être postérieure ou égale à la date d’embarquement.');
            $traitements = [];
            foreach (['formule','cheque','fumigue','etiquette'] as $cle) {
                $v = (string) ($donnees['options-' . $cle] ?? ($cle === 'formule' && $formules !== [] ? 'oui' : 'non'));
                if (!in_array($v, ['oui', 'non'], true)) throw new \InvalidArgumentException('Choisissez Oui ou Non pour ' . $cle . '.');
                $traitements[$cle] = $v;
            }
            if ($formules !== []) $traitements['formule'] = 'oui';
            $dossier->setFormule($traitements['formule'] === 'oui');
            $dossier->setCheque($traitements['cheque'] === 'oui')->setTcFumigue($traitements['fumigue'] === 'oui')->setEtiquette($traitements['etiquette'] === 'oui');
            $certificats = [];
            foreach (['draft','pl','cert_poids','coa','phyto','co','conformite','hygiene','fumigation','halal'] as $cle) {
                $s = (string) ($donnees['cert_' . $cle] ?? 'POUR_APPROBATION');
                if (!isset(DocumentsExport::STATUTS[$s])) throw new \InvalidArgumentException('Statut documentaire invalide.');
                $certificats[$cle] = $s;
            }
            foreach (['draft' => 'setDraft', 'pl' => 'setPackingList', 'cert_poids' => 'setCertificatPoids', 'coa' => 'setCoa', 'phyto' => 'setCertificatPhyto', 'co' => 'setCo', 'conformite' => 'setCertificatConformite', 'hygiene' => 'setCertificatHygienne', 'fumigation' => 'setCertificatFumigation', 'halal' => 'setCertificatHalah'] as $cle => $methode) $dossier->$methode($certificats[$cle]);
            $montant = ValeursTaxesV115::monnaie($donnees['montant'] ?? '', 'Montant');
            $type = (string) ($donnees['type_montant'] ?? 'Reversement');
            if (!in_array($type, ['Reversement','Soutien'], true)) throw new \InvalidArgumentException('Type de montant invalide.');
            $suivi->setConteneurs($snapshot)->setFormulesPreparees($formules)->setCertificats($certificats)->setTraitements($traitements)
                ->setRapportEmpotage(mb_substr((string) ($donnees['rapport_empotage'] ?? ''), 0, 20000))
                ->setContratAfricao(mb_substr((string) ($donnees['contrat_africao'] ?? ''), 0, 100))
                ->setPortDestination(mb_substr((string) ($donnees['port_destination'] ?? ''), 0, 150))->setTypeMontant($type)->setMontant($montant);
            if(isset($donnees['_rapports_fichiers']))$suivi->setRapportsFichiers($donnees['_rapports_fichiers']);
            if (isset($donnees['_photos_empotage'])) { $historiques=$creation?0:$this->em->getRepository(\App\Entity\Logistique\PhotosDocs::class)->count(['code_dossier'=>$dossier]); if(count($donnees['_photos_empotage'])+$historiques>200)throw new \InvalidArgumentException('200 photos maximum par dossier, historiques comprises.');$suivi->setPhotosEmpotage($donnees['_photos_empotage']); }
            if (isset($donnees['_rapport_fichier'])) $suivi->setFichierRapport($donnees['_rapport_fichier'])->setNomRapport($donnees['_rapport_nom']);
            $this->em->persist($dossier); $this->em->persist($suivi);
            $this->em->flush();
            // Une modification ne doit pas recréer les exigences retirées, même si la liste est vide.
            if ($creation) $this->documents->initialiser($dossier);
            $this->em->flush();
            return $dossier;
        });
    }

    private function reference(string $classe, mixed $id): object
    {
        if (!is_string($id) || !Uuid::isValid($id)) throw new \InvalidArgumentException('Reference obligatoire ou invalide.');
        $objet = $this->em->find($classe, Uuid::fromString($id));
        if (!$objet) throw new \InvalidArgumentException('Reference introuvable.');
        return $objet;
    }
}
