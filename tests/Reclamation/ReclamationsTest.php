<?php
namespace App\Tests\Reclamation;
use App\Entity\Logistique\{Client,Dossier};
use App\Entity\Reclamation\{CompteClient,Ticket,Message};
use App\Service\Reclamation\{GestionReclamations,SessionPortail};
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
final class ReclamationsTest extends TestCase {
    private function client(): Client { $c=new Client();$p=new \ReflectionProperty(Client::class,'id');$p->setValue($c,Uuid::v4());return $c; }
    private function compte(Client $c): CompteClient { return new CompteClient($c,'contact@example.test','Contact','hash-test'); }
    private function ticket(Client $c): Ticket { $d=new Dossier();$d->setClient($c);return new Ticket($d,'Objet de recette','DOCUMENTS','NORMALE'); }
    private function gestion(): GestionReclamations { return (new \ReflectionClass(GestionReclamations::class))->newInstanceWithoutConstructor(); }
    public function testClientDeLaSocieteAutorise(): void { $c=$this->client();$this->gestion()->exigerClient($this->ticket($c),$this->compte($c));$this->addToAssertionCount(1); }
    public function testAutreSocieteRefusee(): void { $this->expectException(AccessDeniedException::class);$this->gestion()->exigerClient($this->ticket($this->client()),$this->compte($this->client())); }
    public function testCompteDesactiveRefuse(): void { $c=$this->client();$a=$this->compte($c);$a->changerActif(false);$this->expectException(AccessDeniedException::class);$this->gestion()->exigerClient($this->ticket($c),$a); }
    public function testModificationAccesIncrementeVersion(): void { $a=$this->compte($this->client());$v=$a->getVersionAcces();$a->changerPassword('nouveau-hash');self::assertSame($v+1,$a->getVersionAcces());$a->changerActif(false);self::assertSame($v+2,$a->getVersionAcces()); }
    public function testTicketEtMessageConserventSocieteEtVisibilite(): void { $c=$this->client();$t=$this->ticket($c);self::assertSame($c,$t->getClient());self::assertSame('OUVERT',$t->getStatut());self::assertMatchesRegularExpression('/^RC-[0-9]{4}-[A-F0-9]{12}$/',$t->getNumero());$m=new Message($t,'Note privée','CITRAC',true);self::assertTrue($m->isInterne());self::assertSame($t,$m->getTicket()); }
    public function testMotDePasseHacheEtVerification(): void { $s=(new \ReflectionClass(SessionPortail::class))->newInstanceWithoutConstructor();$h=$s->motDePasse('MotDePasseDeRecette123');self::assertTrue(password_verify('MotDePasseDeRecette123',$h));self::assertFalse(password_verify('autre-mot-de-passe',$h)); }
    public function testMotDePasseTropCourtRefuse(): void { $s=(new \ReflectionClass(SessionPortail::class))->newInstanceWithoutConstructor();$this->expectException(\InvalidArgumentException::class);$s->motDePasse('court'); }
    public function testTexteMalformeRefuse(): void { $this->expectException(\InvalidArgumentException::class);$this->gestion()->texte(['injection'],100,'Objet'); }
}
