<?php
declare(strict_types=1);
namespace App\Tests\Unit;
use App\Service\Administration\PolitiqueMotDePasse;
use App\Service\Notifications\EmailHtmlNotifications;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
final class NotificationsHtmlEtMotDePasseTest extends TestCase
{
    public function testPhraseDePasseValide(): void
    {
        PolitiqueMotDePasse::verifier('Une phrase longue 2026 !','Une phrase longue 2026 !');self::assertTrue(true);
    }
    public function testConfirmationInvalide(): void
    {
        $this->expectException(\InvalidArgumentException::class);PolitiqueMotDePasse::verifier('Une phrase longue 2026 !','Une autre phrase 2026 !');
    }
    public function testMotDePasseTropCourt(): void
    {
        $this->expectException(\InvalidArgumentException::class);PolitiqueMotDePasse::verifier('court','court');
    }
    public function testLimiteBcryptOctets(): void
    {
        $this->expectException(\InvalidArgumentException::class);PolitiqueMotDePasse::verifier(str_repeat('é',37),str_repeat('é',37));
    }
    public function testAucunTrimDuSecret(): void
    {
        $this->expectException(\InvalidArgumentException::class);PolitiqueMotDePasse::verifier(' Une phrase longue 2026 ! ','Une phrase longue 2026 !');
    }
    public function testHtmlEchappeLeContenuMetier(): void
    {
        $twig=new Environment(new FilesystemLoader(dirname(__DIR__,2).'/templates'),['autoescape'=>'html']);
        $service=new EmailHtmlNotifications($twig);
        $html=$service->rendre('REU_INVITATION','Réunion <b>test</b>',"Bonjour,\n\nTexte <b>non interprété</b>");
        self::assertStringNotContainsString('<b>non interprété</b>',$html);self::assertStringContainsString('&lt;b&gt;non interprété&lt;/b&gt;',$html);self::assertStringContainsString('<html lang="fr">',$html);
    }
}
