<?php
namespace App\EventSubscriber;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\FinishRequestEvent;
use Psr\Log\LoggerInterface;
final class ContexteAuditV99Subscriber implements EventSubscriberInterface
{
 public function __construct(private EntityManagerInterface $em,private Security $security,private LoggerInterface $logger) {}
 public static function getSubscribedEvents(): array { return ['kernel.controller'=>['contexte',100], 'kernel.finish_request'=>['terminer',-100]]; }
 public function contexte(ControllerEvent $event): void {
  if(!$event->isMainRequest())return;
  // Identifiant interne, pas l’adresse e-mail ou les données privées du compte.
  $u=$this->security->getUser();$acteur=$u&&method_exists($u,'getId')?'Utilisateur '.(string)$u->getId():($u?'Utilisateur authentifié':'Visiteur / API');
  try{$this->em->getConnection()->fetchOne("SELECT set_config('citrac.acteur',?,false)",[$acteur]);}
  catch(\Throwable $e){$this->logger->warning('Contexte audit non initialisé',['exception'=>$e]);}
 }
 public function terminer(FinishRequestEvent $event): void {
  if(!$event->isMainRequest())return;
  try{$db=$this->em->getConnection();if($db->isConnected()&&!$db->isTransactionActive())$db->fetchOne("SELECT set_config('citrac.acteur','',false)");}
  catch(\Throwable $e){$this->logger->warning('Contexte audit non réinitialisé',['exception'=>$e]);}
 }
}
