<?php
namespace App\Service\Reunion;
use App\Entity\Reunion\Reunion;
use Doctrine\ORM\EntityManagerInterface;
final class OrdrePassageV105 {
 public function __construct(private EntityManagerInterface $em,private RubriquesReunionV101 $rubriques){}
 public function installe(): bool {return (bool)$this->em->getConnection()->fetchOne("SELECT 1 FROM information_schema.columns WHERE table_schema='public' AND table_name='reunion_profil_rubriques' AND column_name='ordre_passage' LIMIT 1");}
 public static function classement(array $invitations,array $rangs): array {
  foreach($invitations as &$i){$key=mb_strtolower(trim((string)($i['email']??'')));$i['ordre_passage']=$rangs[$key]??null;}unset($i);
  usort($invitations,static function($a,$b){$r=($a['ordre_passage']??PHP_INT_MAX)<=>($b['ordre_passage']??PHP_INT_MAX);if($r)return $r;$r=strnatcasecmp((string)$a['nom'],(string)$b['nom']);return $r?:strcmp((string)($a['email']??$a['id']??''),(string)($b['email']??$b['id']??''));});return $invitations;
 }
 public function trier(array $invitations): array {
  $rangs=[];if($this->installe())foreach($this->em->getConnection()->fetchAllAssociative('SELECT email,ordre_passage FROM public.reunion_profil_rubriques WHERE ordre_passage IS NOT NULL') as $p)$rangs[mb_strtolower(trim($p['email']))]=(int)$p['ordre_passage'];return self::classement($invitations,$rangs);
 }
 public function enregistrer(Reunion $reunion,array $rangs): void {
  $this->rubriques->autoriser($reunion,true,true);if(!$this->installe())throw new \DomainException('Appliquez la migration V105 avant de définir l’ordre par défaut.');
  $invitations=$this->rubriques->invitations($reunion);$attendus=array_column($invitations,'email','id');if(!$attendus)throw new \DomainException('Aucun invité à classer.');
  if(count($rangs)!==count($attendus)||array_diff_key($rangs,$attendus)||array_diff_key($attendus,$rangs))throw new \DomainException('La liste des invités a changé : rechargez la page.');
  $normalises=[];foreach($rangs as $id=>$rang){if(!is_string($rang)||($rang!==''&&!preg_match('/^[1-9][0-9]{0,3}$/D',$rang)))throw new \DomainException('Ordre de passage : entier de 1 à 9999, ou vide pour le tri alphabétique.');$normalises[$id]=$rang===''?null:(int)$rang;}
  $db=$this->em->getConnection();$db->beginTransaction();try{
   $state=$db->fetchAssociative('SELECT statut FROM public.reunion WHERE id=? FOR UPDATE',[(string)$reunion->getId()]);if(!$state)throw new \DomainException('Réunion supprimée.');
   if($state['statut']==='cloturee')$this->rubriques->autoriser((clone $reunion)->setStatut('cloturee'),true,true);
   foreach($normalises as $id=>$rang){
    $email=mb_strtolower(trim((string)$attendus[$id]));if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new \DomainException('E-mail participant invalide : rechargez les invitations.');
    $db->executeStatement('INSERT INTO public.reunion_profil_rubriques(email,ordre_passage) VALUES (?,?) ON CONFLICT (email) DO UPDATE SET ordre_passage=EXCLUDED.ordre_passage',[$email,$rang]);
   }$db->commit();
  }catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();throw $e;}
 }
}
