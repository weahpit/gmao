<?php
namespace App\Twig;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
final class ParticipantRubriquesV119Extension extends AbstractExtension {
 public function __construct(private EntityManagerInterface $em,private Security $security){}
 public function getFunctions():array{return [new TwigFunction('participant_rubriques_v119',[$this,'participant'])];}
 public function participant():bool {$u=$this->security->getUser();if(!$u instanceof \App\Entity\User)return false;$db=$this->em->getConnection();if(!$db->fetchOne("SELECT to_regclass('public.reunion_invitation_rubriques')::text"))return false;return (bool)$db->fetchOne('SELECT 1 FROM public.reunion_invitation_rubriques WHERE email=?',[mb_strtolower(trim((string)$u->getEmail()))]);}
}
