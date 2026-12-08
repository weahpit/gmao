<?php
declare(strict_types=1);
namespace App\Entity\Notification;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name:'notification_evenement')]
class EvenementNotification
{
    #[ORM\Id] #[ORM\Column(length:120)] private string $cle;
    #[ORM\Column(name:'cree_le',type:'datetime_immutable')] private \DateTimeImmutable $creeLe;
    public function __construct(string $cle) { $this->cle=$cle;$this->creeLe=new \DateTimeImmutable(); }
}
