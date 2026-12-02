<?php
namespace App\EventSubscriber;
use App\Entity\Reunion\Reunion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
final class AccesReunionSubscriber implements EventSubscriberInterface {
    public function __construct(private EntityManagerInterface $em, private UrlGeneratorInterface $urls) {}
    public static function getSubscribedEvents(): array { return ['kernel.request'=>['verifier',-10], 'kernel.response'=>['sansCache',0]]; }
    public function sansCache(\Symfony\Component\HttpKernel\Event\ResponseEvent $event): void {
        if (str_starts_with((string)$event->getRequest()->attributes->get('_route'),'app_presence_reunion')) $event->getResponse()->headers->set('Cache-Control','no-store, private');
    }
    public function verifier(RequestEvent $event): void {
        $r=$event->getRequest(); $route=(string)$r->attributes->get('_route');
        if (!str_starts_with($route,'app_presence_reunion') || $route==='app_presence_reunion_acces') return;
        $repo=$this->em->getRepository(Reunion::class);
        $reunion=$route==='app_presence_reunion_accueil' ? $repo->findActive() : $repo->findParJeton((string)$r->attributes->get('jeton'));
        if (!$reunion) return;
        $cle='reunion_acces_'.$reunion->getJeton();
        $grant=$r->getSession()->get($cle,[]);
        if (($grant['expire']??0)>time() && hash_equals(hash('sha256',(string)$reunion->getCodeAcces()),(string)($grant['code']??''))) return;
        $event->setResponse(new RedirectResponse($this->urls->generate('app_presence_reunion_acces',['jeton'=>$reunion->getJeton()])));
    }
}
