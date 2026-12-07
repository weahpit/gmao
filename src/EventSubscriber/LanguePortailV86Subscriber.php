<?php
namespace App\EventSubscriber;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\{RequestEvent,ResponseEvent};
use Symfony\Component\HttpFoundation\Cookie;
final class LanguePortailV86Subscriber implements EventSubscriberInterface {
 public static function getSubscribedEvents(): array {return ['kernel.request'=>['requete',15],'kernel.response'=>['reponse',0]];}
 public function requete(RequestEvent $event): void {
  if(!$event->isMainRequest())return;$r=$event->getRequest();if($r->getPathInfo()!=='/portail-tickets'&&!str_starts_with($r->getPathInfo(),'/portail-tickets/'))return;
  $manuel=$r->query->get('lang');$cookie=$r->cookies->get('citrac_portail_lang');
  $lang=in_array($manuel,['fr','en'],true)?$manuel:(in_array($cookie,['fr','en'],true)?$cookie:($r->getPreferredLanguage(['fr','en'])??'fr'));
  $r->setLocale($lang);$r->attributes->set('_portail_v86',true);
  if(in_array($manuel,['fr','en'],true))$r->attributes->set('_portail_lang_cookie',$lang);
 }
 public function reponse(ResponseEvent $event): void {
  if(!$event->isMainRequest())return;$r=$event->getRequest();if(!$r->attributes->get('_portail_v86'))return;$s=$event->getResponse();
  $s->headers->set('Content-Language',$r->getLocale());$s->setVary(['Accept-Language','Cookie'],false);$s->headers->set('Cache-Control','private, no-store');
  if($lang=$r->attributes->get('_portail_lang_cookie'))$s->headers->setCookie(Cookie::create('citrac_portail_lang')->withValue($lang)->withExpires(new \DateTimeImmutable('+1 year'))->withPath('/portail-tickets')->withSecure($r->isSecure())->withHttpOnly(true)->withSameSite('lax'));
 }
}
