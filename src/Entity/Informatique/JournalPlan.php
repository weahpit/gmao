<?php
namespace App\Entity\Informatique;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity] #[ORM\Table(name:'it_journal_plan',schema:'maintenance')]
class JournalPlan {
    #[ORM\Id] #[ORM\Column(type:'uuid',unique:true)] private Uuid $id;
    #[ORM\Column(length:40)] private string $action;
    #[ORM\Column(length:80)] private string $reference;
    #[ORM\Column(type:'json')] private array $donnees;
    #[ORM\Column(length:255)] private string $auteur;
    #[ORM\Column(name:'cree_le',type:'datetime_immutable')] private \DateTimeImmutable $creeLe;
    public function __construct(string $action,string $ref,array $data,string $auteur){$this->id=Uuid::v4();$this->action=$action;$this->reference=$ref;$this->donnees=$data;$this->auteur=$auteur;$this->creeLe=new \DateTimeImmutable();}
    public function getAction(): string { return $this->action; }
    public function getReference(): string { return $this->reference; }
    public function getDonnees(): array { return $this->donnees; }
    public function getAuteur(): string { return $this->auteur; }
    public function getCreeLe(): \DateTimeImmutable { return $this->creeLe; }
}
