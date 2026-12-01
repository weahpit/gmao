<?php
// src/Service/PdfTableService.php

namespace App\Services;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use FPDF;

/**
 * Sous-classe FPDF : l'en-tête société et le pied de page
 * sont dessinés automatiquement à chaque page.
 */
class CitracPdf extends Fpdf
{
    public string $logoPath = '';
    public string $titreDocument = '';
    public string $sousTitre = '';

    // Coordonnées de l'entreprise — À COMPLÉTER avec tes vraies infos
    private array $societe = [
        'nom'       => 'CITRAC',
        'activite'  => 'Compagnie Ivoirienne de Transformation du Cacao', // exemple à adapter
        'adresse'   => '6, Route de l’Aéroport, Zone Industrielle Sud –San Pedro - République de Côte d\'Ivoire',
        'bp'   => '01 BP 1643 San Pedro 01',
        'telephone' => '+225 27 34 71 06 74',
        'email'     => 'infos@citrac.ci',
        'site'      => 'www.citrac.ci',
    ];

    public function Header(): void
    {
        // Logo à gauche
        if ($this->logoPath && is_file($this->logoPath)) {
            // (fichier, x, y, largeur en mm) — hauteur auto
            $this->Image($this->logoPath, 10, 8, 28);
        }

        // Bloc d'informations société à droite du logo
        /*$this->SetXY(45, 10);
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(90, 55, 30); // marron, cohérent avec le logo
        $this->Cell(0, 6, $this->txt($this->societe['nom']), 0, 1, 'L');*/

        $this->SetXY(45, 10);
        $this->SetFont('Arial', '', 6);
        $this->SetTextColor(70, 70, 70);
        $this->Cell(0, 3, $this->txt($this->societe['activite']), 0, 1, 'L');

        $this->SetX(45);
        $this->Cell(0, 3, $this->txt($this->societe['bp']), 0, 1, 'L');

        $this->SetX(45);
        $this->Cell(0, 3, $this->txt($this->societe['adresse']), 0, 1, 'L');

        $this->SetX(45);
        $this->Cell(0, 3, $this->txt(
            'Tél : ' . $this->societe['telephone'] . '   -   ' . $this->societe['email']
        ), 0, 1, 'L');

        $this->SetX(45);
        $this->Cell(0, 3, $this->txt($this->societe['site']), 0, 1, 'L');

        // Ligne de séparation
        $this->SetDrawColor(90, 55, 30);
        $this->SetLineWidth(0.4);
        $this->Line(10, 32, $this->GetPageWidth() - 10, 32);

        // Titre du document, centré sous la ligne
        $this->SetY(36);
        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 9, $this->txt($this->titreDocument), 0, 1, 'C');

        // Sous-titre (nom de l'équipement) sous le titre
        if ($this->sousTitre !== '') {
            $this->SetFont('Arial', 'B', 11);
            $this->SetTextColor(90, 55, 30); // marron
            $this->Cell(0, 6, $this->txt($this->sousTitre), 0, 1, 'C');
        }


        $this->SetFont('Arial', '', 6);
        $this->SetTextColor(120, 120, 120);
        $this->Cell(0, 5, $this->txt('Généré le ' . date('d/m/Y à H:i')), 0, 1, 'C');
        $this->Ln(3);
    }

    public function Footer(): void
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 6);
        $this->SetTextColor(120, 120, 120);
        // Numéro de page : « Page X/Y »
        $this->Cell(0, 10, $this->txt('Page ' . $this->PageNo() . '/{nb}'), 0, 0, 'C');
    }

    public function txt(?string $texte): string
    {
        $texte = (string) $texte;

        // 1. Retirer les balises HTML éventuelles (<br>, <b>, etc.)
        $texte = strip_tags($texte);

        // 2. Décoder les entités HTML (&eacute; &amp; ...)
        $texte = html_entity_decode($texte, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // 3. Supprimer les caractères de contrôle invisibles
        $texte = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $texte);

        // 4. UTF-8 -> ISO-8859-1 : translière ce qui peut l'être,
        //    ignore (supprime) ce qui n'est pas convertible.
        $converti = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $texte);

        return $converti !== false ? $converti : $texte;
    }

    /**
     * Calcule le nombre de lignes qu'occupera une chaine dans une cellule
     * de largeur $w (en mm), avec la police courante. Permet de dessiner
     * des lignes de tableau a hauteur variable (retour a la ligne auto).
     */
    public function NbLines(float $w, ?string $txt): int
    {
        $cw = $this->CurrentFont['cw'] ?? [];
        if ($w == 0) {
            $w = $this->w - $this->rMargin - $this->x;
        }
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', (string) $txt);
        $nb = strlen($s);
        if ($nb > 0 && $s[$nb - 1] === "\n") {
            $nb--;
        }
        $sep = -1; $i = 0; $j = 0; $l = 0; $nl = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c === "\n") { $i++; $sep = -1; $j = $i; $l = 0; $nl++; continue; }
            if ($c === ' ') { $sep = $i; }
            $l += $cw[$c] ?? 0;
            if ($l > $wmax) {
                if ($sep === -1) {
                    if ($i == $j) { $i++; }
                } else {
                    $i = $sep + 1;
                }
                $sep = -1; $j = $i; $l = 0; $nl++;
            } else {
                $i++;
            }
        }
        return max(1, $nl);
    }
}

/**
 * Service appelé depuis tes contrôleurs.
 */
class pdfService
{
    /** Marge laterale (mm) utilisee par les rapports. */
    private const MARGE_LATERALE = 10.0;

    /** Marge basse (mm) : seuil de saut de page des rapports. */
    private const MARGE_BASSE = 20.0;

    /*
     * TAILLES DE POLICE DES TABLEAUX.
     *
     * Regle : le texte des LIGNES est toujours PLUS PETIT que celui des
     * EN-TETES de colonnes, pour que la colonne (le titre) ressorte et que
     * les donnees restent compactes a l'impression.
     *   - en-tete : gras, taille E
     *   - lignes  : normal, taille L  (L < E, garanti par les valeurs ci-dessous)
     */
    private const TAILLE_ENTETE_TABLEAU = 9.5;   // tableau simple (genererTableau)
    private const TAILLE_LIGNE_TABLEAU  = 8.2;
    private const TAILLE_ENTETE_RAPPORT = 8.6;   // rapports multi-tableaux
    private const TAILLE_LIGNE_RAPPORT  = 7.6;
    private const TAILLE_LIGNE_TOTAL    = 7.8;   // ligne « TOTAL » : gras, mais < en-tete
    private const TAILLE_ENTETE_BON     = 9.0;   // bon de sortie : en-tete
    private const TAILLE_LIGNE_BON      = 7.9;   // bon de sortie : lignes d'articles

    private CitracPdf $pdf;

    public function __construct(
        // Symfony injecte le chemin absolu du dossier public
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir
    ) {}

    public function genererTableau(
        string $titre,
        array $entetes,
        array $largeurs,
        array $lignes,
        string $orientation = 'P',
        string $sousTitre = ''
    ): string {
        $this->pdf = new CitracPdf($orientation, 'mm', 'A4');
        $this->pdf->logoPath      = $this->projectDir . '/public/images/CITRAC.png';
        $this->pdf->titreDocument = $titre;
        $this->pdf->sousTitre     = $sousTitre;

        $this->pdf->AliasNbPages();     // active {nb} = nombre total de pages
        $this->pdf->SetTitle($titre);
        // Marge haute suffisante pour laisser la place à l'en-tête
        $this->pdf->SetMargins(10, 48, 10);
        $this->pdf->SetAutoPageBreak(true, 20);
        $this->pdf->AddPage();

        $this->ecrireEntete($entetes, $largeurs);
        $this->ecrireLignes($entetes, $largeurs, $lignes);

        return $this->pdf->Output('S');
    }

    private function ecrireEntete(array $entetes, array $largeurs): void
    {
        $this->pdf->SetFont('Arial', 'B', self::TAILLE_ENTETE_TABLEAU);
        $this->pdf->SetFillColor(90, 55, 30);   // marron
        $this->pdf->SetTextColor(255, 255, 255);
        $this->pdf->SetDrawColor(200, 200, 200);

        foreach ($entetes as $i => $libelle) {
            $this->pdf->Cell($largeurs[$i], 8, $this->pdf->txt($libelle), 1, 0, 'C', true);
        }
        $this->pdf->Ln();
    }

    private function ecrireLignes(array $entetes, array $largeurs, array $lignes): void
    {
        $this->pdf->SetFont('Arial', '', self::TAILLE_LIGNE_TABLEAU);
        $this->pdf->SetTextColor(0, 0, 0);
        $this->pdf->SetDrawColor(200, 200, 200);

        $hauteurLigne = 4.8; // hauteur d'UNE ligne de texte (mm)
        $alterne = false;

        foreach ($lignes as $ligne) {
            $cellules = array_values($ligne);

            // 1) Nombre de lignes max necessaire sur toute la rangee
            $nbLignesMax = 1;
            foreach ($cellules as $i => $valeur) {
                $largeur = $largeurs[$i] ?? 20;
                $n = $this->pdf->NbLines($largeur, $this->pdf->txt((string) $valeur));
                if ($n > $nbLignesMax) {
                    $nbLignesMax = $n;
                }
            }
            $hauteur = $nbLignesMax * $hauteurLigne;

            // 2) Saut de page si la rangee ne tient pas
            if ($this->pdf->GetY() + $hauteur > ($this->pdf->GetPageHeight() - 20)) {
                $this->pdf->AddPage();
                $this->ecrireEntete($entetes, $largeurs);
                $this->pdf->SetFont('Arial', '', self::TAILLE_LIGNE_TABLEAU);
                $this->pdf->SetTextColor(0, 0, 0);
                $this->pdf->SetDrawColor(200, 200, 200);
            }

            // 3) Dessin de la rangee : cadre + fond a hauteur fixe, texte en MultiCell
            $this->pdf->SetFillColor(245, 240, 235);
            $x0 = $this->pdf->GetX();
            $y0 = $this->pdf->GetY();
            $x  = $x0;

            foreach ($cellules as $i => $valeur) {
                $largeur = $largeurs[$i] ?? 20;
                // 'DF' = cadre + remplissage (lignes paires), 'D' = cadre seul
                $this->pdf->Rect($x, $y0, $largeur, $hauteur, $alterne ? 'DF' : 'D');
                $this->pdf->SetXY($x, $y0);
                $this->pdf->MultiCell($largeur, $hauteurLigne, $this->pdf->txt((string) $valeur), 0, 'L', false);
                $x += $largeur;
            }

            // 4) Repositionnement pour la rangee suivante
            $this->pdf->SetXY($x0, $y0 + $hauteur);
            $alterne = !$alterne;
        }
    }

    /**
     * RAPPORT MULTI-TABLEAUX (consultation des stocks) :
     * criteres de filtre en clair, puis plusieurs tableaux (recapitulatif,
     * detail). Les en-tetes sont en gris tres clair, les lignes restent
     * blanches et chaque tableau occupe 100 % de la largeur utile.
     *
     * @param array<int, array{0: string, 1: string}> $criteres  couples [libelle, valeur]
     * @param array<int, array{titre: string, entetes: array<int, string>, poids: array<int, float>,
     *                        lignes: array<int, array<int, string>>, align: array<int, string>}> $tableaux
     */
    public function genererRapport(
        string $titre,
        string $sousTitre,
        array $criteres,
        array $tableaux,
        string $orientation = 'P',
        array $images = [],
        int $photosParPage = 1
    ): string {
        $this->pdf = new CitracPdf($orientation, 'mm', 'A4');
        $this->pdf->logoPath      = $this->projectDir . '/public/images/CITRAC.png';
        $this->pdf->titreDocument = $titre;
        $this->pdf->sousTitre     = $sousTitre;

        $this->pdf->AliasNbPages();
        $this->pdf->SetTitle($titre);
        $this->pdf->SetMargins(10, 48, 10);
        $this->pdf->SetAutoPageBreak(true, 20);
        $this->pdf->AddPage();

        $this->ecrireCriteres($criteres);

        foreach ($tableaux as $tableau) {
            $this->ecrireTableauRapport(
                (string) ($tableau['titre'] ?? ''),
                (array) ($tableau['entetes'] ?? []),
                (array) ($tableau['poids'] ?? []),
                (array) ($tableau['lignes'] ?? []),
                (array) ($tableau['align'] ?? [])
            );
        }

        if ($photosParPage === 1) {
        foreach ($images as $image) {
            $chemin = (string) ($image['chemin'] ?? '');
            $taille = is_file($chemin) ? getimagesize($chemin) : false;
            if (!$taille || $taille[0] <= 0 || $taille[1] <= 0) throw new \RuntimeException('Photo du rapport PDF manquante ou illisible.');
            $this->pdf->AddPage();
            $this->pdf->SetFont('Arial', 'B', 10);
            $this->pdf->MultiCell(0, 6, $this->pdf->txt((string) ($image['titre'] ?? 'Photo')));
            $y = $this->pdf->GetY() + 4;
            $largeur = $this->pdf->GetPageWidth() - 20;
            $hauteur = $this->pdf->GetPageHeight() - 20 - $y;
            $echelle = min($largeur / $taille[0], $hauteur / $taille[1]);
            $w = $taille[0] * $echelle; $h = $taille[1] * $echelle;
            $this->pdf->Image($chemin, 10 + ($largeur - $w) / 2, $y, $w, $h);
        }
        } else {
            $this->ecrireGaleriePhotos($images, $photosParPage);
        }
        return $this->pdf->Output('S');
    }

    /** Galerie opt-in : aucun autre rapport n'est modifié par défaut. */
    private function ecrireGaleriePhotos(array $images, int $maximum): void
    {
        if (!in_array($maximum, [2, 4], true)) {
            throw new \InvalidArgumentException('Choisir 1, 2 ou 4 photos par page.');
        }
        $photos = [];
        foreach ($images as $image) {
            $chemin = (string) ($image['chemin'] ?? '');
            $taille = is_file($chemin) ? getimagesize($chemin) : false;
            if (!$taille || $taille[0] <= 0 || $taille[1] <= 0) {
                throw new \RuntimeException('Photo du rapport PDF manquante ou illisible : '.basename($chemin));
            }
            $photos[] = ['chemin'=>$chemin, 'titre'=>(string) ($image['titre'] ?? 'Photo'), 'w'=>$taille[0], 'h'=>$taille[1]];
        }
        $pdf = $this->pdf;
        $i = 0;
        while ($i < count($photos)) {
            $reste = count($photos) - $i;
            $nombre = min(2, $reste);
            // Quatre images paysage/carrées restent lisibles dans une grille 2 x 2.
            if ($maximum === 4 && $reste >= 4) {
                $paysages = true;
                for ($j = 0; $j < 4; ++$j) {
                    if ($photos[$i+$j]['w'] < $photos[$i+$j]['h']) $paysages = false;
                }
                if ($paysages) $nombre = 4;
            }
            $colonnes = $nombre === 4 ? 2 : 1;
            if ($nombre === 2 && $photos[$i]['w'] < $photos[$i]['h'] && $photos[$i+1]['w'] < $photos[$i+1]['h']) $colonnes = 2;
            $lignes = (int) ceil($nombre / $colonnes);
            $pdf->AddPage();
            $pdf->SetXY(10, 48);
            $pdf->SetFont('Arial', 'B', 10);
            $pdf->SetTextColor(60, 45, 30);
            $pdf->Cell(0, 7, $pdf->txt('Photos d’empotage — '.($i+1).' à '.($i+$nombre)), 0, 1);
            $haut = $pdf->GetY() + 4;
            $espace = 8.0;
            $largeur = ($pdf->GetPageWidth() - 20 - ($colonnes-1)*$espace) / $colonnes;
            $hauteur = ($pdf->GetPageHeight() - 20 - $haut - ($lignes-1)*$espace) / $lignes;
            for ($j = 0; $j < $nombre; ++$j) {
                $photo = $photos[$i+$j];
                $x = 10 + ($j % $colonnes)*($largeur+$espace);
                $y = $haut + (int) floor($j/$colonnes)*($hauteur+$espace);
                $pdf->SetFont('Arial', '', 8.5);
                $titre = $pdf->txt($photo['titre']);
                $hTitre = max(1, $pdf->NbLines($largeur, $titre))*4.4;
                $zonePhoto = $hauteur - $hTitre - 5;
                if ($zonePhoto <= 10) throw new \RuntimeException('Légende de photo trop longue pour la grille : '.basename($photo['chemin']));
                $pdf->SetTextColor(40, 40, 40);
                $pdf->SetXY($x, $y);
                $pdf->MultiCell($largeur, 4.4, $titre, 0, 'L');
                $echelle = min($largeur / $photo['w'], $zonePhoto / $photo['h']);
                $w = $photo['w']*$echelle;
                $h = $photo['h']*$echelle;
                $pdf->Image($photo['chemin'], $x+($largeur-$w)/2, $y+$hTitre+5+($zonePhoto-$h)/2, $w, $h);
            }
            $i += $nombre;
        }
    }

    /** Bloc « criteres de filtre » : un libelle a gauche, la valeur a droite. */
    private function ecrireCriteres(array $criteres): void
    {
        if ($criteres === []) {
            return;
        }

        $this->pdf->SetFont('Arial', 'B', 8);
        $this->pdf->SetTextColor(120, 100, 80);
        $this->pdf->Cell(0, 5, $this->pdf->txt('CRITERES DE FILTRE'), 0, 1, 'L');
        $this->pdf->Ln(1);

        foreach ($criteres as $critere) {
            $libelle = (string) ($critere[0] ?? '');
            $valeur  = (string) ($critere[1] ?? '');

            $this->pdf->SetFont('Arial', 'B', 8.5);
            $this->pdf->SetTextColor(80, 65, 50);
            $this->pdf->Cell(42, 5, $this->pdf->txt($libelle), 0, 0, 'L');

            $this->pdf->SetFont('Arial', '', 8.5);
            $this->pdf->SetTextColor(40, 40, 40);
            $this->pdf->MultiCell(0, 5, $this->pdf->txt($valeur), 0, 'L');
        }

        $this->pdf->Ln(4);
    }

    /**
     * Dessine un tableau du rapport.
     *
     * @param float[]  $poids    poids relatifs des colonnes (normalises sur 100 % de la largeur)
     * @param array<int, array<int, string>> $lignes
     * @param string[] $align    'L', 'C' ou 'R' par colonne
     */
    private function ecrireTableauRapport(
        string $titre,
        array $entetes,
        array $poids,
        array $lignes,
        array $align
    ): void {
        if ($entetes === []) {
            return;
        }

        $pdf     = $this->pdf;
        $nbCols  = count($entetes);
        // Marges laterales fixees a 10 mm dans genererRapport() (lMargin et
        // rMargin sont proteges dans FPDF : on ne les lit pas directement).
        $usable  = $pdf->GetPageWidth() - self::MARGE_LATERALE * 2;
        $poids   = array_slice(array_values($poids), 0, $nbCols);
        if (count($poids) !== $nbCols || array_sum($poids) <= 0) {
            $poids = array_fill(0, $nbCols, 1.0);
        }
        $largeurs = $this->largeursMm($poids, $usable);
        $align    = array_slice(array_values($align), 0, $nbCols);
        if (count($align) !== $nbCols) {
            $align = array_fill(0, $nbCols, 'L');
        }

        if ($pdf->GetY() + 18 > $pdf->GetPageHeight() - self::MARGE_BASSE) {
            $pdf->AddPage();
        }

        if ($titre !== '') {
            $pdf->SetFont('Arial', 'B', 9.5);
            $pdf->SetTextColor(60, 45, 30);
            $pdf->Cell($usable, 6, $pdf->txt(mb_strtoupper($titre)), 0, 1, 'L');
            $pdf->Ln(1);
        }

        $this->ecrireEnteteRapport($entetes, $largeurs);

        if ($lignes === []) {
            $lignes = [array_fill(0, $nbCols, '')];
            $lignes[0][0] = 'Aucune donnee sur la periode';
        }

        $pdf->SetFont('Arial', '', self::TAILLE_LIGNE_RAPPORT);

        foreach ($lignes as $ligne) {
            $cellules = array_pad(array_values($ligne), $nbCols, '');
            $fort     = mb_strtoupper(trim((string) ($cellules[0] ?? ''))) === 'TOTAL';

            $nbMax = 1;
            foreach ($cellules as $i => $valeur) {
                $n = $pdf->NbLines($largeurs[$i], $pdf->txt((string) $valeur));
                if ($n > $nbMax) {
                    $nbMax = $n;
                }
            }
            $hauteur = $nbMax * 4.4;

            if ($pdf->GetY() + $hauteur > $pdf->GetPageHeight() - self::MARGE_BASSE) {
                $pdf->AddPage();
                $this->ecrireEnteteRapport($entetes, $largeurs);
            }

            $pdf->SetFont('Arial', $fort ? 'B' : '', $fort ? self::TAILLE_LIGNE_TOTAL : self::TAILLE_LIGNE_RAPPORT);
            $pdf->SetTextColor(25, 25, 25);
            $pdf->SetDrawColor(224, 224, 224);
            $pdf->SetFillColor(255, 255, 255); // ligne toujours blanche

            $x0 = $pdf->GetX();
            $y0 = $pdf->GetY();
            $x  = $x0;

            foreach ($cellules as $i => $valeur) {
                $largeur = $largeurs[$i];
                $pdf->Rect($x, $y0, $largeur, $hauteur, 'DF');
                $pdf->SetXY($x, $y0 + 0.4);
                $pdf->MultiCell($largeur, 4.4, $pdf->txt((string) $valeur), 0, $align[$i], false);
                $x += $largeur;
            }

            $pdf->SetXY($x0, $y0 + $hauteur);
        }

        $pdf->Ln(6);
    }

    /** En-tete de tableau : gris tres clair, texte noir, filet fin. */
    private function ecrireEnteteRapport(array $entetes, array $largeurs): void
    {
        $this->pdf->SetFont('Arial', 'B', self::TAILLE_ENTETE_RAPPORT);
        $this->pdf->SetFillColor(241, 241, 241);
        $this->pdf->SetTextColor(20, 20, 20);
        $this->pdf->SetDrawColor(210, 210, 210);

        foreach ($entetes as $i => $libelle) {
            $this->pdf->Cell($largeurs[$i] ?? 20, 7, $this->pdf->txt($libelle), 1, 0, 'C', true);
        }
        $this->pdf->Ln();
    }

    /**
     * Convertit des poids relatifs en millimetres : le total fait exactement
     * la largeur utile de la page (tableau a 100 %).
     *
     * @param float[] $poids
     *
     * @return float[]
     */
    private function largeursMm(array $poids, float $usable): array
    {
        $total = array_sum($poids);
        if ($total <= 0) {
            $total = count($poids) ?: 1;
        }

        $largeurs = [];
        $cumul    = 0.0;
        foreach ($poids as $p) {
            $largeur    = round($usable * ((float) $p / $total), 2);
            $largeurs[] = $largeur;
            $cumul     += $largeur;
        }

        $dernier = count($largeurs) - 1;
        if ($dernier >= 0) {
            $largeurs[$dernier] = round($largeurs[$dernier] + ($usable - $cumul), 2);
        }

        return $largeurs;
    }

    /**
     * Génère un BON DE SORTIE PDF (une page) avec QR code unique,
     * les informations de la sortie, le tableau des articles et
     * les blocs d'affiliation (Service Magasinage / Direction Générale).
     *
     * @param array $infos  reference, date, service, demandeur, etabli_par
     * @param array $lignes chaque ligne = [code, designation, qte, stock_avant, stock_apres, mention]
     * @param string $qrData contenu (unique) encodé dans le QR code
     */
    public function genererBonSortie(array $infos, array $lignes, string $qrData): string
    {
        $this->pdf = new CitracPdf('P', 'mm', 'A4');
        $this->pdf->logoPath      = $this->projectDir . '/public/images/CITRAC.png';
        $this->pdf->titreDocument = 'BON DE SORTIE';
        $this->pdf->sousTitre     = 'N° ' . ($infos['reference'] ?? '');

        $this->pdf->AliasNbPages();
        $this->pdf->SetTitle('Bon de sortie ' . ($infos['reference'] ?? ''));
        $this->pdf->SetMargins(10, 48, 10);
        $this->pdf->SetAutoPageBreak(true, 35);
        $this->pdf->AddPage();

        $pdf = $this->pdf;

        // --- QR code (en haut à droite) ---
        $qrFile = $this->genererQrImage($qrData);
        if ($qrFile) {
            // Cadre blanc autour du QR (quiet zone) : indispensable pour que le
            // lecteur accroche meme si le bon est photocopie ou scanne.
            $qrTaille = 38;
            $qrX = $pdf->GetPageWidth() - 10 - $qrTaille;
            $qrY = 48;
            $pdf->SetFillColor(255, 255, 255);
            $pdf->Rect($qrX - 2, $qrY - 2, $qrTaille + 4, $qrTaille + 4, 'F');
            $pdf->Image($qrFile, $qrX, $qrY, $qrTaille, $qrTaille, 'PNG');
            @unlink($qrFile);
            $pdf->SetFont('Arial', '', 6);
            $pdf->SetTextColor(120, 120, 120);
            $pdf->SetXY($qrX - 2, $qrY + $qrTaille + 2);
            $pdf->Cell($qrTaille + 4, 4, $pdf->txt('Scanner à la guérite pour valider'), 0, 0, 'C');
        }

        // --- Bloc : informations de la sortie ---
        $pdf->SetXY(10, 52);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(90, 55, 30);
        $pdf->Cell(0, 6, $pdf->txt('Informations de la sortie'), 0, 1, 'L');
        $pdf->SetDrawColor(90, 55, 30);
        $pdf->SetLineWidth(0.3);
        $pdf->Line(10, $pdf->GetY(), 120, $pdf->GetY());
        $pdf->Ln(2);

        $infoLines = [
            ['Référence du bon', $infos['reference'] ?? ''],
            ['Date de sortie',   $infos['date'] ?? ''],
            ['Service demandeur',$infos['service'] ?? ''],
            ['Demandeur',        $infos['demandeur'] ?? ''],
            ['Établi par',       $infos['etabli_par'] ?? ''],
        ];
        foreach ($infoLines as $il) {
            $pdf->SetX(10);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->SetTextColor(70, 70, 70);
            $pdf->Cell(45, 5, $pdf->txt($il[0] . ' :'), 0, 0, 'L');
            $pdf->SetFont('Arial', '', 9);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Cell(70, 5, $pdf->txt((string) $il[1]), 0, 1, 'L');
        }
        $pdf->Ln(2);

        // --- Badge de statut (circuit en 3 étapes) ---
        //   EN_ATTENTE -> en attente de la signature du DG
        //   VALIDE     -> signé (validé) par la Direction Générale
        //   CLOTURE    -> clôturé (sortie autorisée) par le vigil
        $statut = strtoupper((string) ($infos['statut'] ?? 'EN_ATTENTE'));
        if ($statut === 'VALIDE') {
            $libelleStatut = 'VALIDÉ';
            $rgb = [34, 139, 34];   // vert
        } elseif ($statut === 'CLOTURE') {
            $libelleStatut = 'VALIDÉ — SORTIE CLÔTURÉE';
            $rgb = [55, 71, 79];    // bleu-gris
        } elseif ($statut === 'ANNULE') {
            $libelleStatut = 'BON ANNULÉ';
            $rgb = [176, 32, 32];   // rouge
        } else {
            $libelleStatut = 'EN ATTENTE DE SIGNATURE';
            $rgb = [200, 120, 0];   // orange
        }
        $pdf->SetX(10);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell(70, 6, $pdf->txt('Statut : ' . $libelleStatut), 0, 1, 'C', true);
        if ($statut === 'VALIDE' || $statut === 'CLOTURE') {
            $pdf->SetFont('Arial', '', 8);
            $pdf->SetTextColor(70, 70, 70);
            $pdf->SetX(10);
            // Qui a signé (validé) le bon : la Direction Générale.
            $signePar = (string) ($infos['signe_par'] ?? '');
            if ($signePar === '') { $signePar = (string) ($infos['valide_par'] ?? ''); }
            $signeAt  = (string) ($infos['signe_at'] ?? ($infos['valide_at'] ?? ''));
            $detailValidation = 'Validé par la Direction Générale';
            if ($signePar !== '') { $detailValidation .= ' : ' . $signePar; }
            if ($signeAt !== '')  { $detailValidation .= ' le ' . $signeAt; }
            $pdf->Cell(0, 5, $pdf->txt($detailValidation), 0, 1, 'L');
        }
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Ln(4);

        // --- Tableau des articles ---
        $entetes  = ['Code', 'Désignation', 'Qté', 'Stock avant', 'Stock après', 'Mention'];
        $largeurs = [25, 55, 15, 25, 25, 45]; // total = 190 mm

        $this->ecrireEnteteBon($entetes, $largeurs);

        $pdf->SetFont('Arial', '', self::TAILLE_LIGNE_BON);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetDrawColor(200, 200, 200);
        $hauteurLigne = 4.8;
        $alterne = false;

        foreach ($lignes as $ligne) {
            $cellules = array_values($ligne);
            $nbLignesMax = 1;
            foreach ($cellules as $i => $valeur) {
                $largeur = $largeurs[$i] ?? 20;
                $n = $pdf->NbLines($largeur, $pdf->txt((string) $valeur));
                if ($n > $nbLignesMax) { $nbLignesMax = $n; }
            }
            $hauteur = $nbLignesMax * $hauteurLigne;

            if ($pdf->GetY() + $hauteur > ($pdf->GetPageHeight() - 35)) {
                $pdf->AddPage();
                $this->ecrireEnteteBon($entetes, $largeurs);
                $pdf->SetFont('Arial', '', self::TAILLE_LIGNE_BON);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->SetDrawColor(200, 200, 200);
            }

            $pdf->SetFillColor(245, 240, 235);
            $x0 = $pdf->GetX();
            $y0 = $pdf->GetY();
            $x  = $x0;
            foreach ($cellules as $i => $valeur) {
                $largeur = $largeurs[$i] ?? 20;
                $pdf->Rect($x, $y0, $largeur, $hauteur, $alterne ? 'DF' : 'D');
                $pdf->SetXY($x, $y0);
                $pdf->MultiCell($largeur, $hauteurLigne, $pdf->txt((string) $valeur), 0, 'L', false);
                $x += $largeur;
            }
            $pdf->SetXY($x0, $y0 + $hauteur);
            $alterne = !$alterne;
        }

        // --- Blocs d'affiliation / signatures ---
        $pdf->Ln(14);
        if ($pdf->GetY() > $pdf->GetPageHeight() - 55) {
            $pdf->AddPage();
            $pdf->Ln(10);
        }

        $colW = 90;
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(90, 55, 30);
        $pdf->SetX(10);
        $pdf->Cell($colW, 6, $pdf->txt('Service Magasinage'), 0, 0, 'C');
        $pdf->SetX(110);
        $pdf->Cell($colW, 6, $pdf->txt('Direction Générale'), 0, 1, 'C');

        $pdf->Ln(18);
        $yl = $pdf->GetY();
        $pdf->SetDrawColor(120, 120, 120);
        $pdf->SetLineWidth(0.2);
        $pdf->Line(25, $yl, 85, $yl);
        $pdf->Line(125, $yl, 185, $yl);

        $pdf->SetFont('Arial', 'I', 8);
        $pdf->SetTextColor(120, 120, 120);
        $pdf->SetXY(10, $yl + 1);
        $pdf->Cell($colW, 5, $pdf->txt('(Nom, signature et cachet)'), 0, 0, 'C');
        $pdf->SetX(110);
        $pdf->Cell($colW, 5, $pdf->txt('(Nom, signature et cachet)'), 0, 1, 'C');

        // --- Contrôle sortie à la guérite (validation par le vigil via scan QR) ---
        $pdf->Ln(10);
        if ($pdf->GetY() > $pdf->GetPageHeight() - 30) {
            $pdf->AddPage();
            $pdf->Ln(6);
        }
        $statut = strtoupper((string) ($infos['statut'] ?? 'EN_ATTENTE'));
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetTextColor(90, 55, 30);
        $pdf->SetX(10);
        $pdf->Cell(0, 6, $pdf->txt('Contrôle sortie — Guérite'), 0, 1, 'L');
        $pdf->SetDrawColor(90, 55, 30);
        $pdf->SetLineWidth(0.3);
        $pdf->Line(10, $pdf->GetY(), 90, $pdf->GetY());
        $pdf->Ln(2);
        $pdf->SetFont('Arial', '', 8.5);
        $pdf->SetTextColor(70, 70, 70);
        $pdf->SetX(10);
        if ($statut === 'CLOTURE') {
            $clPar = (string) ($infos['cloture_par'] ?? ($infos['valide_par'] ?? ''));
            $ligneVigil = 'Sortie autorisée par le vigil : ' . $clPar;
            if (!empty($infos['cloture_at'])) { $ligneVigil .= ' le ' . $infos['cloture_at']; }
            $pdf->MultiCell(0, 5, $pdf->txt($ligneVigil), 0, 'L');
        } elseif ($statut === 'VALIDE') {
            $pdf->MultiCell(0, 5, $pdf->txt(
                'Bon validé par la Direction Générale. À la guérite, le vigil scanne le QR code '
                . 'ci-dessus avec l\'application mobile pour autoriser (clôturer) la sortie des articles.'
            ), 0, 'L');
        } else {
            $pdf->MultiCell(0, 5, $pdf->txt(
                'Ce bon n\'est pas encore signé par la Direction Générale. '
                . 'Il ne peut pas encore être présenté à la guérite pour la sortie des articles.'
            ), 0, 'L');
        }

        return $pdf->Output('S');
    }

    private function ecrireEnteteBon(array $entetes, array $largeurs): void
    {
        $this->pdf->SetFont('Arial', 'B', self::TAILLE_ENTETE_BON);
        $this->pdf->SetFillColor(90, 55, 30);
        $this->pdf->SetTextColor(255, 255, 255);
        $this->pdf->SetDrawColor(200, 200, 200);
        $this->pdf->SetX(10);
        foreach ($entetes as $i => $libelle) {
            $this->pdf->Cell($largeurs[$i], 7, $this->pdf->txt($libelle), 1, 0, 'C', true);
        }
        $this->pdf->Ln();
    }

    /**
     * Génère l'image PNG du QR code dans un fichier temporaire et retourne son chemin.
     * Utilise endroid/qr-code s'il est installé ; sinon retourne null (le bon
     * reste généré, sans l'image). Installez : composer require endroid/qr-code:^5
     */
    private function genererQrImage(string $data): ?string
    {
        try {
            if (class_exists('Endroid\\QrCode\\QrCode')
                && class_exists('Endroid\\QrCode\\Writer\\PngWriter')) {

                $writerClass = 'Endroid\\QrCode\\Writer\\PngWriter';
                $qrClass     = 'Endroid\\QrCode\\QrCode';

                /** @var object $writer */
                $writer = new $writerClass();
                /** @var object $qr */
                // 600 px pour un QR imprime en 38 mm : les modules restent nets a
                // l'impression et a l'ecran (300 px donnaient un code trop dense).
                $qr = $qrClass::create($data)->setSize(600)->setMargin(24);
                $result = $writer->write($qr);

                $tmp = tempnam(sys_get_temp_dir(), 'qr_');
                if ($tmp === false) { return null; }
                $png = $tmp . '.png';
                file_put_contents($png, $result->getString());
                @unlink($tmp);
                return $png;
            }
        } catch (\Throwable $e) {
            // Librairie absente ou API différente -> pas d'image QR
        }
        return null;
    }
}
