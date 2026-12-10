<?php
namespace App\EventSubscriber;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Psr\Log\LoggerInterface;
final class DescriptionErreurV100Subscriber implements EventSubscriberInterface
{
 public function __construct(private LoggerInterface $logger) {}
 public static function getSubscribedEvents(): array {return ['kernel.exception'=>['decrire',1000]];}
 public function decrire(ExceptionEvent $event): void {
  if(!$event->isMainRequest())return;
  $e=$event->getThrowable();$r=$event->getRequest();$ref='ERR-'.strtoupper(bin2hex(random_bytes(6)));
  $r->attributes->set('_citrac_erreur_reference',$ref);
  $r->attributes->set('_citrac_erreur_heure',gmdate('Y-m-d H:i:s').' UTC');
  // Ne jamais publier le message brut d’exception, une requête SQL ou une trace.
  $description=null;
  for($cause=$e;$cause;$cause=$cause->getPrevious()){
   if($cause instanceof \Doctrine\DBAL\Exception\UniqueConstraintViolationException){$description='Une valeur unique existe déjà. Vérifiez le numéro, le code ou la référence et réessayez avec une valeur différente.';break;}
   if($cause instanceof \Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException){$description='Un élément lié est manquant ou encore utilisé. Vérifiez les rattachements avant de recommencer.';break;}
   if($cause instanceof \Doctrine\DBAL\Exception\TableNotFoundException || $cause instanceof \Doctrine\DBAL\Exception\InvalidFieldNameException){$description='Le schéma de données requis n’est pas disponible. Un administrateur doit vérifier les migrations et la configuration de la base.';break;}
  }
  if($description!==null)$r->attributes->set('_citrac_erreur_description',$description);
  // Référence corrélée aux journaux serveur ; pas de corps de formulaire ni de paramètres URL.
  $this->logger->error('Erreur CITRAC '.$ref,['exception'=>$e,'reference'=>$ref,'status'=>$e instanceof HttpExceptionInterface?$e->getStatusCode():($e instanceof \Symfony\Component\Security\Core\Exception\AccessDeniedException?403:500),'route'=>$r->attributes->get('_route'),'method'=>$r->getMethod()]);
 }
}
