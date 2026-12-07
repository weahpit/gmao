<?php
namespace App\Entity\Reclamation;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity]
#[ORM\Table(name:'reclamation_message',schema:'public')]
class Message
{
    #[ORM\Id] #[ORM\Column(type:'uuid',unique:true)] private Uuid $id;
    #[ORM\ManyToOne(targetEntity:Ticket::class)] #[ORM\JoinColumn(name:'ticket_id',nullable:false,onDelete:'RESTRICT')] private Ticket $ticket;
    #[ORM\Column(type:'text')] private string $contenu;
    #[ORM\Column(length:150)] private string $auteur;
    #[ORM\Column] private bool $interne=false;
    #[ORM\Column(length:20)] private string $nature;
    #[ORM\Column(name:'cree_le',type:'datetime_immutable')] private \DateTimeImmutable $creeLe;
    #[ORM\Column(name:'fichier',length:255,nullable:true)] private ?string $fichier=null;
    #[ORM\Column(name:'nom_fichier',length:255,nullable:true)] private ?string $nomFichier=null;
    public function __construct(Ticket $ticket,string $contenu,string $auteur,bool $interne=false,string $nature='MESSAGE',?array $fichier=null,string $format='TEXTE') {
        $this->id=Uuid::v4();$this->ticket=$ticket;$this->contenu=$contenu;$this->auteur=mb_substr($auteur,0,150);$this->interne=$interne;$this->nature=$nature;$this->creeLe=new \DateTimeImmutable();
        $this->formatContenu=in_array($format,['TEXTE','MARKDOWN'],true)?$format:'TEXTE';
        if($fichier)$this->setPiecesJointes(isset($fichier['fichier'])?[$fichier]:$fichier);
    }
    #[ORM\Column(name:'pieces_jointes',type:'json',options:['default'=>'[]'])] private array $piecesJointes=[];
    public function getPiecesJointes(): array { return $this->piecesJointes ?: ($this->fichier ? [['fichier'=>$this->fichier,'nom'=>$this->nomFichier ?? $this->fichier]] : []); }
    public function setPiecesJointes(array $v): void { $this->piecesJointes=array_values($v);$this->fichier=$v[0]['fichier']??null;$this->nomFichier=$v[0]['nom']??null; }
    #[ORM\Column(name:'format_contenu',length:12,options:['default'=>'TEXTE'])] private string $formatContenu='TEXTE';
    public function getFormatContenu(): string {return $this->formatContenu;}
    public function getId(): Uuid { return $this->id; }
    public function getTicket(): Ticket { return $this->ticket; }
    public function getContenu(): string { return $this->contenu; }
    public function getAuteur(): string { return $this->auteur; }
    public function isInterne(): bool { return $this->interne; }
    public function getNature(): string { return $this->nature; }
    public function getCreeLe(): \DateTimeImmutable { return $this->creeLe; }
    public function getFichier(): ?string { return $this->fichier; }
    public function getNomFichier(): ?string { return $this->nomFichier; }
}
