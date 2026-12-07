<?php
namespace App\Entity\Reclamation;
use App\Entity\Logistique\{Dossier,Client};
use App\Entity\User;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name:'reclamation_ticket',schema:'public')]
class Ticket
{
    public const STATUTS=['OUVERT'=>'Ouvert','EN_COURS'=>'En cours','ATTENTE_CLIENT'=>'En attente du client','RESOLU'=>'Résolu','CLOTURE'=>'Clôturé'];
    public const PRIORITES=['NORMALE'=>'Normale','HAUTE'=>'Haute','URGENTE'=>'Urgente'];
    public const CATEGORIES=['QUALITE'=>'Qualité produit','QUANTITE'=>'Quantité / poids','DOCUMENTS'=>'Documents','TRANSPORT'=>'Transport / livraison','AUTRE'=>'Autre'];
    #[ORM\Id] #[ORM\Column(type:'uuid',unique:true)] private Uuid $id;
    #[ORM\Column(length:32,unique:true)] private string $numero;
    #[ORM\ManyToOne(targetEntity:Dossier::class)] #[ORM\JoinColumn(name:'dossier_id',nullable:false,onDelete:'RESTRICT')] private Dossier $dossier;
    #[ORM\ManyToOne(targetEntity:Client::class)] #[ORM\JoinColumn(name:'client_id',nullable:false,onDelete:'RESTRICT')] private Client $client;
    #[ORM\ManyToOne(targetEntity:CompteClient::class)] #[ORM\JoinColumn(name:'cree_par_compte_id',nullable:true,onDelete:'RESTRICT')] private ?CompteClient $creeParCompte=null;
    #[ORM\ManyToOne(targetEntity:User::class)] #[ORM\JoinColumn(name:'assigne_id',nullable:true,onDelete:'SET NULL')] private ?User $assigne=null;
    #[ORM\Column(length:200)] private string $objet;
    #[ORM\Column(length:20)] private string $categorie;
    #[ORM\Column(length:20)] private string $priorite='NORMALE';
    #[ORM\Column(length:20)] private string $statut='OUVERT';
    #[ORM\Column(name:'cree_le',type:'datetime_immutable')] private \DateTimeImmutable $creeLe;
    #[ORM\Column(name:'modifie_le',type:'datetime_immutable')] private \DateTimeImmutable $modifieLe;
    #[ORM\Column(name:'resolu_le',type:'datetime_immutable',nullable:true)] private ?\DateTimeImmutable $resoluLe=null;
    #[ORM\Column(name:'cloture_le',type:'datetime_immutable',nullable:true)] private ?\DateTimeImmutable $clotureLe=null;
    public function __construct(Dossier $dossier,string $objet,string $categorie,string $priorite,?CompteClient $compte=null) {
        $this->id=Uuid::v4();$this->numero='RC-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(6)));$this->dossier=$dossier;
        $this->client=$dossier->getClient()??throw new \InvalidArgumentException('Dossier sans client.');
        $this->objet=$objet;$this->categorie=$categorie;$this->priorite=$priorite;$this->creeParCompte=$compte;$this->creeLe=$this->modifieLe=new \DateTimeImmutable();
    }
    public function getId(): Uuid { return $this->id; }
    public function getNumero(): string { return $this->numero; }
    public function getDossier(): Dossier { return $this->dossier; }
    public function getClient(): Client { return $this->client; }
    public function getObjet(): string { return $this->objet; }
    public function getCategorie(): string { return $this->categorie; }
    public function getPriorite(): string { return $this->priorite; }
    public function getStatut(): string { return $this->statut; }
    public function getCreeLe(): \DateTimeImmutable { return $this->creeLe; }
    public function getModifieLe(): \DateTimeImmutable { return $this->modifieLe; }
    public function getResoluLe(): ?\DateTimeImmutable { return $this->resoluLe; }
    public function getClotureLe(): ?\DateTimeImmutable { return $this->clotureLe; }
    public function getAssigne(): ?User { return $this->assigne; }
    public function getCreeParCompte(): ?CompteClient { return $this->creeParCompte; }
    public function toucher(): void { $this->modifieLe=new \DateTimeImmutable(); }
    public function changerStatut(string $s): void { if(!isset(self::STATUTS[$s]))throw new \InvalidArgumentException('Statut invalide.');$this->statut=$s;$this->toucher();$this->resoluLe=$s==='RESOLU'?$this->modifieLe:($s==='CLOTURE'?$this->resoluLe:null);$this->clotureLe=$s==='CLOTURE'?$this->modifieLe:null; }
    public function attribuer(?User $u,string $priorite): void { if(!isset(self::PRIORITES[$priorite]))throw new \InvalidArgumentException('Priorité invalide.');$this->assigne=$u;$this->priorite=$priorite;$this->toucher(); }
}
