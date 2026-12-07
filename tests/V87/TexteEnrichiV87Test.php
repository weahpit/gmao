<?php
namespace App\Tests\V87;
use App\Service\Reclamation\TexteEnrichiV87;
use PHPUnit\Framework\TestCase;
final class TexteEnrichiV87Test extends TestCase {
 public function testAncienTexteNonInterprete(): void {$this->assertStringContainsString('**historique**',(new TexteEnrichiV87())->rendu('**historique**','TEXTE'));}
 public function testGrasEtSoulignement(): void {$html=(new TexteEnrichiV87())->rendu('**important** ++contrôle++','MARKDOWN');$this->assertStringContainsString('<strong>important</strong>',$html);$this->assertStringContainsString('<u>contrôle</u>',$html);}
 public function testListeEtTitre(): void {$html=(new TexteEnrichiV87())->rendu("## Résultat\n- Première pièce\n- Deuxième pièce",'MARKDOWN');$this->assertStringContainsString('<h3>Résultat</h3>',$html);$this->assertSame(2,substr_count($html,'<li>'));}
 public function testHtmlResteDuTexte(): void {$html=(new TexteEnrichiV87())->rendu('<b>Texte brut</b>','MARKDOWN');$this->assertStringNotContainsString('<b>',$html);$this->assertStringContainsString('&lt;b&gt;',$html);}
 public function testAucunLienHtmlAccepte(): void {$html=(new TexteEnrichiV87())->rendu('<a href="https://example.test">Lien</a>','MARKDOWN');$this->assertStringNotContainsString('<a ',$html);$this->assertStringContainsString('&lt;a ',$html);}
}
