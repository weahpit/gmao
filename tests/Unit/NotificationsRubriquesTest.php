<?php

declare(strict_types=1);
namespace App\Tests\Unit;
use App\Service\Notifications\CatalogueNotifications;
use App\Entity\Notification\{MailNotification,RegleNotification};
use PHPUnit\Framework\TestCase;

final class NotificationsRubriquesTest extends TestCase
{
    public function testDixSeptRubriquesExactes(): void
    {
        self::assertSame(['DA_CREATION','DA_RECEPTION','DA_VALIDATION','PDR_ALERTE','PDR_RUPTURE','BS_CREATION','BS_VALIDATION','BS_CLOTURE','DEC_CREATION','DEC_VALIDATION','DEC_CLOTURE','DEC_INITIALISATION','DEC_RAPPORT_STOCK','EMB_100','EMB_RAPPORT_HEBDO','REU_INVITATION','REU_COMPTE_RENDU'],array_keys(CatalogueNotifications::RUBRIQUES));
        self::assertCount(17,CatalogueNotifications::RUBRIQUES);
    }
    public function testModelesEtDechets(): void
    {
        self::assertSame(array_keys(CatalogueNotifications::RUBRIQUES),array_keys(\App\Service\Notifications\ModelesEmails::MODELES));
        self::assertTrue(CatalogueNotifications::dechets('Déchets de cacao'));
        self::assertTrue(CatalogueNotifications::dechets('Refonte'));
        self::assertFalse(CatalogueNotifications::dechets('Cacao'));
        $m=\App\Service\Notifications\ModelesEmails::rendre('REU_INVITATION',['reference'=>'Comité','objet'=>'Suivi','lieu'=>'Salle A','debut'=>'10/12/2026 09:00','fin'=>'10/12/2026 10:00']);
        self::assertStringContainsString('Comité',$m['sujet']);
        self::assertStringContainsString("Bonjour,\n\n",$m['contenu']);
        self::assertStringNotContainsString('{reference}',$m['contenu']);
    }
    public function testReceptionDeuxMomentsSeulement(): void
    {
        self::assertTrue(CatalogueNotifications::momentValide('DA_RECEPTION','ENREGISTREMENT'));
        self::assertTrue(CatalogueNotifications::momentValide('DA_RECEPTION','VALIDATION_DG'));
        self::assertFalse(CatalogueNotifications::momentValide('DA_RECEPTION','AUTRE'));
        self::assertTrue(CatalogueNotifications::momentValide('BS_CREATION',null));
        self::assertFalse(CatalogueNotifications::momentValide('BS_CREATION','VALIDATION_DG'));
    }
    public function testStockAlerteEtRuptureExclusifs(): void
    {
        self::assertSame('PDR_RUPTURE',CatalogueNotifications::stock(0,5));
        self::assertSame('PDR_RUPTURE',CatalogueNotifications::stock(-1,5));
        self::assertSame('PDR_ALERTE',CatalogueNotifications::stock(1,5));
        self::assertSame('PDR_ALERTE',CatalogueNotifications::stock(5,5));
        self::assertNull(CatalogueNotifications::stock(6,5));
        self::assertNull(CatalogueNotifications::stock(1,null));
        self::assertSame('PDR_RUPTURE',CatalogueNotifications::stock(0,null));
        self::assertNull(CatalogueNotifications::stock(INF,5));
    }
    public function testDestinatairesSansDoublonEtMoment(): void
    {
        $r=new RegleNotification('DA_RECEPTION');$r->setDestinataires(['u1','u1','u2'])->setMoment('VALIDATION_DG');
        self::assertSame(['u1','u2'],$r->getDestinataires());self::assertSame('VALIDATION_DG',$r->getMoment());
    }
    public function testCleOutboxStableEtDistincteParRubrique(): void
    {
        $p=new \ReflectionProperty(MailNotification::class,'cleEvenement');
        $a=new MailNotification('DA_CREATION','evenement','dest@example.test','Sujet','Texte');
        $b=new MailNotification('DA_CREATION','evenement','dest@example.test','Sujet','Texte');
        $c=new MailNotification('DA_RECEPTION','evenement','dest@example.test','Sujet','Texte');
        self::assertSame($p->getValue($a),$p->getValue($b));
        self::assertNotSame($p->getValue($a),$p->getValue($c));
        self::assertLessThanOrEqual(120,strlen($p->getValue($a)));
    }
}
