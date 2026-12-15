<?php
namespace App\EventSubscriber;
use App\Service\Administration\ActivitePresenceV117;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\Security\Http\Event\{LoginSuccessEvent,LoginFailureEvent,LogoutEvent};
final class ActivitePresenceV117Subscriber implements EventSubscriberInterface {
 public function __construct(private ActivitePresenceV117 $suivi,private Security $security){}
 public static function getSubscribedEvents():array{return ['kernel.response'=>['reponse',-10],LoginSuccessEvent::class=>'connexion',LoginFailureEvent::class=>'echec',LogoutEvent::class=>['deconnexion',100]];}
 public function connexion(LoginSuccessEvent $e):void {$u=$e->getUser();$r=$e->getRequest();$this->suivi->signal($r,$u,0,true);$this->suivi->journal('CONNEXION',$u,$r);$this->suivi->notification('CONNEXION',$u);}
 public function echec(LoginFailureEvent $e):void {$this->suivi->journal('ECHEC_CONNEXION',null,$e->getRequest());}
 public function deconnexion(LogoutEvent $e):void {$u=$e->getToken()?->getUser();if(is_object($u)){$r=$e->getRequest();$r->attributes->set('_presence_logout_user',$u);$r->attributes->set('_presence_logout_key',$this->suivi->cleDeconnexion($r,$u));}}
 public function reponse(ResponseEvent $e):void {
  if(!$e->isMainRequest())return;$r=$e->getRequest();$route=(string)$r->attributes->get('_route','');
  if($route==='app_logout'){if($e->getResponse()->getStatusCode()<400&&$r->attributes->has('_presence_logout_user')){$u=$r->attributes->get('_presence_logout_user');$this->suivi->deconnexion($r->attributes->get('_presence_logout_key'));$this->suivi->journal('DECONNEXION',$u,$r);$this->suivi->notification('DECONNEXION',$u);}return;}
  if(str_starts_with($route,'_')||in_array($route,['citrac_presence_signal','citrac_presence_battement','citrac_presence_notifications','citrac_presence_donnees','app_login','app_logout','api_login'],true))return;
  $u=$this->security->getUser();$code=$e->getResponse()->getStatusCode();
  // Les GET AJAX de badges et autres rafraîchissements ne sont ni de l'activité humaine ni des lectures à empiler.
  if($code<400&&$r->isXmlHttpRequest()&&in_array($r->getMethod(),['GET','HEAD','OPTIONS'],true))return;
  if($r->getMethod()==='OPTIONS')return;
  if($u)$this->suivi->signal($r,$u,0);
  $action=$code>=500?'ERREUR':($code===401||$code===403?'ACCES_REFUSE':($r->isMethodSafe()?'LECTURE':'OPERATION'));
  $this->suivi->journal($action,$u,$r,$code);
 }
}
