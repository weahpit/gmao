<?php

declare(strict_types=1);

namespace App\Service\Logistique;

use App\Entity\Logistique\{Dossier, DocsDossier};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Uid\Uuid;

/** Validation groupée et transaction tout-ou-rien ; les fichiers privés ne sont pas des envois e-mail. */
final class SuiviDocumentaireGroupe
{
    public function __construct(private EntityManagerInterface $em, private StockageDocumentsExport $stockage, private LoggerInterface $logger, private \Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface $parametres) {}

    public function enregistrer(Dossier $dossier, array $selection, array $lignes, array $fichiers, string $auteur): int
    {
        $ids=[];
        foreach ($selection as $id) {
            if (!is_string($id) || !Uuid::isValid($id)) throw new \InvalidArgumentException('Sélection documentaire invalide.');
            $ids[strtolower($id)]=true;
        }
        if (!$ids || count($ids)>100) throw new \InvalidArgumentException('Sélectionner entre 1 et 100 lignes par envoi.');
        ksort($ids);
        $volume=0;
        foreach ($fichiers as $id=>$fichier) {
            if ($fichier===null) continue;
            if (!$fichier instanceof UploadedFile) throw new \InvalidArgumentException('Chargement documentaire invalide.');
            if (!isset($ids[strtolower((string)$id)])) throw new \InvalidArgumentException('Cocher chaque ligne dont vous avez choisi un fichier.');
            if (!$fichier->isValid()) throw new \InvalidArgumentException('Échec de chargement : vérifier les limites PHP/LWS.');
            $volume+=(int)$fichier->getSize();
        }
        if ($volume>100*1024*1024) throw new \InvalidArgumentException('Envoi supérieur à 100 Mo : répartir les fichiers en plusieurs lots.');
        $nouveaux=[]; $anciens=[];
        try {
            $nombre=$this->em->wrapInTransaction(function () use ($dossier,$ids,$lignes,$fichiers,$auteur,&$nouveaux,&$anciens): int {
                $this->em->refresh($dossier,LockMode::PESSIMISTIC_WRITE);
                if ($dossier->isCloture()) throw new \InvalidArgumentException('Dossier clôturé : seul l’administrateur peut le réouvrir avant de modifier le suivi.');
                $plans=[];
                foreach (array_keys($ids) as $id) {
                    $doc=$this->em->find(DocsDossier::class,Uuid::fromString($id));
                    if (!$doc) throw new \InvalidArgumentException('Document introuvable : actualiser la liste.');
                    $this->em->refresh($doc,LockMode::PESSIMISTIC_WRITE);
                    if ((string)$doc->getCodeDossier()?->getId() !== (string)$dossier->getId()) throw new \InvalidArgumentException('Document retiré ou appartenant à un autre dossier.');
                    $ligne=$lignes[$id]??[];
                    if (!is_array($ligne)) throw new \InvalidArgumentException('Ligne documentaire invalide.');
                    $statut=$ligne['statut']??'CONSERVER';
                    if (!is_string($statut) || ($statut!=='CONSERVER' && !isset(DocumentsExport::STATUTS[$statut]))) throw new \InvalidArgumentException('Approbation invalide.');
                    $transmission=$ligne['transmettre']??'0';
                    if (!in_array($transmission,['0','1'],true)) throw new \InvalidArgumentException('Transmission invalide.');
                    $fichier=$fichiers[$id]??null;
                    if (($ligne['fichier_attendu']??'0')==='1' && !$fichier) throw new \InvalidArgumentException($doc->getLibelle().' : fichier absent de l’envoi ; vérifier max_file_uploads et post_max_size sur LWS.');
                    $final=$statut==='CONSERVER' ? ($fichier ? 'POUR_APPROBATION' : $doc->getStatut()) : $statut;
                    if ($doc->getTransmisLe() && !$fichier && $final!==$doc->getStatut()) throw new \InvalidArgumentException($doc->getLibelle().' : charger une nouvelle version avant de modifier un document déjà transmis.');
                    if ($final==='APPROUVE' && !$fichier && !$doc->getFilename()) throw new \InvalidArgumentException($doc->getLibelle().' : charger un fichier avant l’approbation.');
                    if ($transmission==='1') {
                        if ($final!=='APPROUVE' || (!$fichier && !$doc->getFilename())) throw new \InvalidArgumentException($doc->getLibelle().' : fichier chargé et approuvé requis pour transmettre.');
                        if (!$fichier && !$this->fichierDisponible($doc)) throw new \InvalidArgumentException($doc->getLibelle().' : le fichier n’est plus disponible, charger une nouvelle version.');
                    }
                    $plans[]=[$doc,$fichier,$final,$transmission];
                }
                $nombre=0; $maintenant=new \DateTimeImmutable();
                foreach ($plans as [$doc,$fichier,$final,$transmission]) {
                    $change=false;
                    if ($fichier) {
                        $nouveau=$this->stockage->enregistrer($fichier); $nouveaux[]=$nouveau['fichier'];
                        if ($doc->getFilename()) $anciens[]=$doc->getFilename();
                        $doc->setFilename($nouveau['fichier'])->setNomOriginal($nouveau['nom'])->setTransmisLe(null)->setTransmisPar(null);
                        $change=true;
                    }
                    if ($doc->getStatut()!==$final) { $doc->setStatut($final); $change=true; }
                    if ($transmission==='1' && !$doc->getTransmisLe()) {
                        $doc->setTransmisLe($maintenant)->setTransmisPar(mb_substr($auteur,0,180)); $change=true;
                    }
                    if ($change) ++$nombre;
                }
                if ($nombre) $dossier->setUpdatedAt($maintenant)->setUpdatedBy(mb_substr($auteur,0,180));
                $this->em->flush();
                return $nombre;
            });
        } catch (\Throwable $e) {
            foreach ($nouveaux as $nom) $this->stockage->supprimer($nom);
            throw $e;
        }
        // Nettoyage après validation : ne pas supprimer un fichier encore référencé.
        foreach (array_unique($anciens) as $nom) {
            try {
                if (!$this->em->getRepository(DocsDossier::class)->count(['filename'=>$nom])) $this->stockage->supprimer($nom);
            } catch (\Throwable $e) { $this->logger->warning('Ancienne version à nettoyer',['fichier'=>$nom,'exception'=>$e]); }
        }
        $this->logger->info('Suivi documentaire enregistré en masse',['dossier'=>(string)$dossier->getId(),'documents'=>array_keys($ids),'modifies'=>$nombre,'utilisateur'=>$auteur]);
        return $nombre;
    }

    private function fichierDisponible(DocsDossier $doc): bool
    {
        if ($this->stockage->chemin($doc->getFilename())) return true;
        // Compatibilité avec les fichiers historiques lus par le contrôleur de téléchargement.
        $nom=$doc->getFilename();
        if (!$nom || basename($nom)!==$nom || !$this->parametres->has('dossier_docs_directory')) return false;
        $racine=realpath((string)$this->parametres->get('dossier_docs_directory'));
        $candidat=$racine ? realpath($racine.'/'.$nom) : false;
        return $racine && $candidat && str_starts_with($candidat,$racine.DIRECTORY_SEPARATOR) && is_file($candidat);
    }

    /** Retrait du périmètre de ce dossier : conserver le fichier privé et ses métadonnées historiques. */
    public function retirer(Dossier $dossier, string $id, string $auteur): void
    {
        if (!Uuid::isValid($id)) throw new \InvalidArgumentException('Document invalide.');
        $info=$this->em->wrapInTransaction(function () use ($dossier,$id,$auteur): array {
            $this->em->refresh($dossier,LockMode::PESSIMISTIC_WRITE);
            if ($dossier->isCloture()) throw new \InvalidArgumentException('Dossier clôturé : seul l’administrateur peut le réouvrir avant le retrait.');
            $doc=$this->em->find(DocsDossier::class,Uuid::fromString($id));
            if (!$doc) throw new \InvalidArgumentException('Document introuvable.');
            $this->em->refresh($doc,LockMode::PESSIMISTIC_WRITE);
            if ((string)$doc->getCodeDossier()?->getId()!==(string)$dossier->getId()) throw new \InvalidArgumentException('Cette ligne ne fait plus partie du dossier.');
            $info=['dossier'=>(string)$dossier->getId(),'ot'=>$dossier->getNumeroOt(),'document'=>$id,'libelle'=>$doc->getLibelle(),'fichier'=>$doc->getFilename(),'utilisateur'=>$auteur];
            $dossier->removeDocsDossier($doc); $doc->setCodeDossier(null);
            $dossier->setUpdatedAt(new \DateTimeImmutable())->setUpdatedBy(mb_substr($auteur,0,180));
            $this->em->flush();
            return $info;
        });
        $this->logger->notice('Ligne documentaire retirée du dossier ; fichier et métadonnées conservés en stockage privé',$info);
    }
}
