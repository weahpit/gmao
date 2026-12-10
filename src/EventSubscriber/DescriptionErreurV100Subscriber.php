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
  $diagnostic=self::diagnostic($e);$r->attributes->set('_citrac_erreur_type_systeme',$diagnostic['type']);
  $status=$e instanceof HttpExceptionInterface?$e->getStatusCode():($e instanceof \Symfony\Component\Security\Core\Exception\AccessDeniedException?403:500);
  if($status>=500&&!$r->attributes->has('_citrac_erreur_message_systeme'))$r->attributes->set('_citrac_erreur_message_systeme',$diagnostic['message']);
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
 public static function diagnostic(\Throwable $e): array {
  $type=(new \ReflectionClass($e))->getShortName();$message='Symfony a intercepté une erreur interne pendant le traitement de la demande. Le détail technique est enregistré dans le journal serveur avec la référence support.';
  for($cause=$e;$cause;$cause=$cause->getPrevious()){
   $name=get_class($cause);$text=$cause->getMessage();
   if(str_starts_with($name,'Twig\\')||str_contains($text,'importmap')){$type=(new \ReflectionClass($cause))->getShortName();$message=str_contains($text,'importmap')||str_contains($text,'entrypoint')?'Symfony / rendu Twig : un module de page ne peut pas être chargé. Vérifiez le point d’entrée JavaScript et les fichiers associés.':'Symfony / rendu Twig : la page ne peut pas être affichée. Vérifiez le template, ses variables et les ressources de la page.';break;}
   if(str_starts_with($name,'Doctrine\\')){$type=(new \ReflectionClass($cause))->getShortName();$message='Symfony / Doctrine : une opération sur la base a échoué. Vérifiez les migrations, les colonnes attendues et la disponibilité de la base ; aucun SQL ni donnée privée n’est affiché ici.';break;}
   if($cause instanceof \TypeError || $cause instanceof \ArgumentCountError){$type=(new \ReflectionClass($cause))->getShortName();$message='Symfony / application : un paramètre ou un type de donnée n’est pas compatible avec le traitement demandé. Un administrateur doit consulter le journal de cette référence.';break;}
   if(str_contains($text,'ZipArchive')||str_contains($text,'PowerPoint')||str_contains($text,'diaporama')){$message='Symfony / export : le diaporama n’a pas pu être construit. Vérifiez le thème cacao, le logo et les droits du stockage temporaire.';break;}
  }
  return ['type'=>$type,'message'=>$message];
 }

}
