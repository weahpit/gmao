<?php

declare(strict_types=1);

namespace App\Service\Logistique;

use App\Entity\Logistique\Dossier;
use App\Services\pdfService;
use Symfony\Component\HttpFoundation\Response;

/** Même moteur FPDF / genererRapport que Consultation des stocks. */
final class FicheDossierPdf
{
    public function __construct(private pdfService $pdf, private PhotosEmpotage $photos) {}

    private function texte(mixed $valeur): string
    {
        return match (true) {
            $valeur === null => '—',
            $valeur instanceof \DateTimeInterface => $valeur->format('d/m/Y H:i'),
            is_bool($valeur) => $valeur ? 'OUI' : 'NON',
            is_scalar($valeur) => (string) $valeur,
            $valeur instanceof \Stringable => (string) $valeur,
            is_array($valeur) => (string) json_encode($valeur, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => '',
        };
    }

    private function tableau(string $titre, array $entetes, array $lignes, ?array $poids = null): array
    {
        if (!$lignes) $lignes = [array_pad(['Aucune donnée enregistrée'], count($entetes), '')];
        return ['titre'=>$titre, 'entetes'=>$entetes, 'poids'=>$poids ?? array_fill(0, count($entetes), 1), 'lignes'=>$lignes, 'align'=>array_fill(0, count($entetes), 'L')];
    }

    public function exporter(Dossier $dossier, array $data): Response
    {
        $tableaux = [];
        $lignes = [];
        $i = $data['indicateur'];
        $tableaux[] = $this->tableau('Avancement et délai documentaire', ['Indicateur','Valeur'], [
            ['Avancement', $i['pourcentage'].' % — '.$i['realise'].' / '.$i['total'].' étapes'],
            ['Délai documentaire', $i['jours'] !== null ? $i['jours'].' jour(s)' : 'Non calculé — date d’embarquement ou de remise absente'],
            ['Délai dépassé', $i['depasse'] ? 'OUI' : 'NON'],
            ['Dates incohérentes', $i['incoherent'] ? 'OUI' : 'NON'],
        ], [30,70]);
        $suivi = $data['suivi']; $lignes = []; $images = [];
        if ($suivi) {
            $tableaux[] = $this->tableau('Planning, rapport et observations', ['Rubrique','Valeur'], [
                ['Rapport / observations', $this->texte($suivi->getRapportEmpotage())],
                ['Rapports joints', $this->texte(implode("\n",array_column($suivi->getRapportsFichiers(),'nom')))],
                ['Contrat AFRICAO', $this->texte($suivi->getContratAfricao())],
                ['Port de destination', $this->texte($suivi->getPortDestination())],
                ...($data['bvApplicable'] ? [['Date d’obtention BV',$this->texte($suivi->getDateObtentionBv())],['Date de péremption BV',$this->texte($suivi->getDatePeremptionBv())]] : []),
            ], [30,70]);
            $tableaux[]=$this->tableau('Valeurs et Taxes',['Rubrique','Valeur'],[['Type de montant',$this->texte($suivi->getTypeMontant())],['Montant',$this->texte($suivi->getMontant())],['DUS',$this->texte($suivi->getDus())],['Parafiscalité',$this->texte($suivi->getAutresTaxes())]],[30,70]);
            foreach ($suivi->getConteneurs() as $index=>$tc) {
                if (empty($tc['lots'])) $lignes[] = [(string) ($index+1), $tc['tc']??'', ($tc['typeTc']??'').' / '.($tc['plomb']??''), 'Aucun lot', '', '', ''];
                foreach ($tc['lots']??[] as $lot) $lignes[] = [(string) ($index+1), $tc['tc']??'', ($tc['typeTc']??'').' / '.($tc['plomb']??'').(!empty($tc['vrac'])?' / Vrac':''), $lot['numero']??'', $this->texte($lot['nbCartons']??0), $this->texte($lot['qteExporter']??0), $this->texte($lot['pbExporter']??null)];
            }
            $details = [];
            foreach ($suivi->getTraitements() as $cle=>$valeur) $details[] = ['Traitement', $cle, $this->texte($valeur)];
            foreach ($suivi->getCertificats() as $cle=>$valeur) $details[] = ['Certificat', $cle, is_scalar($valeur) ? ($data['statuts'][$valeur]??$this->texte($valeur)) : $this->texte($valeur)];
            $tableaux[] = $this->tableau('Traitements et certificats', ['Type','Rubrique','Valeur'], $details, [20,30,50]);
            foreach ($suivi->getPhotosEmpotage()??[] as $photo) {
                $chemin = $this->photos->chemin((string) ($photo['fichier']??''));
                if (!$chemin) throw new \RuntimeException('Photo d’empotage manquante : '.($photo['nom']??''));
                $images[] = ['chemin'=>$chemin, 'titre'=>'Photo d’empotage — '.($photo['nom']??'')];
            }
        }
        $tableaux[] = $this->tableau('Conteneurs et lots chargés', ['N°','Conteneur','Type / plomb','Lot','Emballages','Net (kg)','Brut (kg)'], $lignes, [5,18,21,20,10,13,13]);
        $lignes = [];
        foreach ($data['formules'] as $f) {
            $e = $f->getExecution(); $cv = $e?->getCodeCvDeblocage();
            $lignes[] = [$f->getNumero(), $this->texte($e?->getNumeroCvExecution()).' / '.$this->texte($e?->getPeriode()), $this->texte($cv?->getNumeroCv()).' / '.$this->texte($cv?->getPeriode()), $this->texte($f->getVolume()), $this->texte($f->getUtilise()), $this->texte($f->getNomOriginal()?:$f->getFichier())];
        }
        $tableaux[] = $this->tableau('Formules et CV', ['Formule','Exécution / période','Déblocage / période','Volume (kg)','Utilisé (kg)','Pièce'], $lignes, [15,25,25,10,10,15]);
        $lignes = [];
        foreach ($data['origines'] as $o) {
            if (!$o['camions']) $lignes[] = [$o['lot'], 'Origine non renseignée', $this->texte($o['origineLibre']), ''];
            foreach ($o['camions'] as $c) $lignes[] = [$o['lot'], $c['numero'], $c['immatriculation'], $c['lotSource']];
        }
        $tableaux[] = $this->tableau('Origine des lots', ['Lot embarqué','Camion','Immatriculation / origine','Lot source'], $lignes);
        $lignes = [];
        foreach ($data['documents'] as $doc) $lignes[] = [$doc->getLibelle(), $data['statuts'][$doc->getStatut()]??$doc->getStatut(), $this->texte($doc->getNomOriginal()?:$doc->getFilename()), $this->texte($doc->getTransmisLe()).' / '.$this->texte($doc->getTransmisPar())];
        foreach ($data['historiques'] as $doc) $lignes[] = [$doc->getCodeTypeDoc()?->getLibelle()??'Document historique', 'Historique', $this->texte($doc->getFilename()), $this->texte($doc->getCreatedAt())];
        $tableaux[] = $this->tableau('Suivi documentaire et documents historiques', ['Document','Statut','Fichier','Transmission'], $lignes, [25,15,35,25]);
        $lignes = [];
        foreach ($data['photosHistoriques'] as $photo) $lignes[] = [$this->texte($photo->getFilename()), $this->texte($photo->getFichier())];
        $tableaux[] = $this->tableau('Pièces photographiques historiques (références)', ['Nom','Fichier'], $lignes);
        if (!$images) $tableaux[] = $this->tableau('Photos d’empotage', ['Information'], [['Aucune photo d’empotage enregistrée.']]);
        $bytes = $this->pdf->genererRapport('Fiche dossier d’embarquement', 'OT : '.$dossier->getNumeroOt(), [], $tableaux, 'P', $images, 4);
        $nom = 'CITRAC-dossier-'.preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $dossier->getNumeroOt()).'.pdf';
        return new Response($bytes, 200, ['Content-Type'=>'application/pdf', 'Content-Disposition'=>'inline; filename="'.$nom.'"', 'Cache-Control'=>'private, no-store', 'X-Content-Type-Options'=>'nosniff']);
    }
}
