<?php
namespace App\EventListener;
use App\Entity\BonSortie;
use App\Service\Stock\StockEmballagesService;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
#[AsDoctrineListener(event: Events::postUpdate)]
final class StockEmballagesBonListener
{
    public function __construct(private StockEmballagesService $stocks){}
    public function postUpdate(PostUpdateEventArgs $event): void {
        $bon=$event->getObject();
        if(!$bon instanceof BonSortie)return;
        $change=$event->getObjectManager()->getUnitOfWork()->getEntityChangeSet($bon);
        if(isset($change['statut']))$this->stocks->synchroniserBon($bon,(string)$change['statut'][0]);
    }
}
