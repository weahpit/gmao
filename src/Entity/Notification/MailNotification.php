<?php

declare(strict_types=1);
namespace App\Entity\Notification;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/** Outbox ORM enregistrée dans la même transaction que l'opération métier. */
#[ORM\Entity]
#[ORM\Table(name:'notification_mail')]
#[ORM\UniqueConstraint(name:'UNIQ_NOTIFICATION_MAIL_EVENT',fields:['cleEvenement','destinataire'])]
class MailNotification
{
    #[ORM\Id] #[ORM\Column(type:'uuid',unique:true)] private Uuid $id;
    #[ORM\Column(name:'cle_evenement',length:120)] private string $cleEvenement;
    #[ORM\Column(length:40)] private string $rubrique;
    #[ORM\Column(length:180)] private string $destinataire;
    #[ORM\Column(length:255)] private string $sujet;
    #[ORM\Column(type:'text')] private string $contenu;
    #[ORM\Column(name:'cree_le',type:'datetime_immutable')] private \DateTimeImmutable $creeLe;
    #[ORM\Column(name:'envoye_le',type:'datetime_immutable',nullable:true)] private ?\DateTimeImmutable $envoyeLe=null;
    #[ORM\Column] private int $tentatives=0;
    #[ORM\Column(name:'prochain_essai',type:'datetime_immutable')] private \DateTimeImmutable $prochainEssai;
    #[ORM\Column(length:255,nullable:true)] private ?string $erreur=null;
    #[ORM\Column(type:'json')] private array $piecesJointes=[];
    public function setPiecesJointes(array $v): static { $this->piecesJointes=$v; return $this; }
    public function __construct(string $code,string $evenement,string $email,string $sujet,string $contenu)
    {
        $this->id=Uuid::v4();$this->rubrique=$code;$this->cleEvenement=$code.'|'.hash('sha256',$evenement);
        $this->destinataire=$email;$this->sujet=mb_substr($sujet,0,255);$this->contenu=$contenu;
        $this->creeLe=new \DateTimeImmutable();$this->prochainEssai=$this->creeLe;
    }
}
