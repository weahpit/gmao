<?php
namespace App\Entity\Reclamation;
use App\Entity\Logistique\Client;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name: 'reclamation_compte_client',schema:'public')]
class CompteClient
{
    #[ORM\Id] #[ORM\Column(type:'uuid',unique:true)]
    private Uuid $id;
    #[ORM\ManyToOne(targetEntity:Client::class)] #[ORM\JoinColumn(name:'client_id',nullable:false,onDelete:'RESTRICT')]
    private Client $client;
    #[ORM\Column(length:180,unique:true)] private string $email;
    #[ORM\Column(length:150)] private string $nom;
    #[ORM\Column(length:255)] private string $password;
    #[ORM\Column(options:['default'=>true])] private bool $actif=true;
    #[ORM\Column(name:'version_acces',options:['default'=>1])] private int $versionAcces=1;
    #[ORM\Column(name:'cree_le',type:'datetime_immutable')] private \DateTimeImmutable $creeLe;
    public function __construct(Client $client,string $email,string $nom,string $hash) { $this->id=Uuid::v4();$this->client=$client;$this->email=$email;$this->nom=$nom;$this->password=$hash;$this->creeLe=new \DateTimeImmutable(); }
    public function getId(): Uuid { return $this->id; }
    public function getClient(): Client { return $this->client; }
    public function getEmail(): string { return $this->email; }
    public function getNom(): string { return $this->nom; }
    public function getPassword(): string { return $this->password; }
    public function isActif(): bool { return $this->actif; }
    public function getVersionAcces(): int { return $this->versionAcces; }
    public function getCreeLe(): \DateTimeImmutable { return $this->creeLe; }
    public function changerPassword(string $hash): void { $this->password=$hash;++$this->versionAcces; }
    public function changerActif(bool $actif): void { $this->actif=$actif;++$this->versionAcces; }
}
