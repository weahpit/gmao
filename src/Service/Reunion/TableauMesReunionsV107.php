<?php
namespace App\Service\Reunion;
use App\Entity\User;
use App\Repository\Reunion\ParticipantReunionRepository;
final class TableauMesReunionsV107 {
 public function __construct(private ParticipantReunionRepository $participants){}
 public function donnees(User $user): array {
  if(!$user->isActive()||$user->isBloque())return ['valeur'=>0,'reunions'=>[],'detail'=>'Compte indisponible.'];
  $total=$this->participants->compterMonCompte($user);$reunions=[];$vus=[];
  foreach($this->participants->pourMonCompte($user,1) as $presence){$r=$presence->getReunion();$id=(string)$r->getId();if(isset($vus[$id]))continue;$vus[$id]=true;
   $reunions[]=['id'=>$id,'titre'=>$r->getTitre(),'date'=>$r->getDateDebut(),'lieu'=>$r->getLieu(),'statut'=>\App\Entity\Reunion\Reunion::STATUTS[$r->getStatut()]??$r->getStatut()];if(count($reunions)>=10)break;
  }
  return ['valeur'=>$total,'unite'=>'participations','reunions'=>$reunions,'detail'=>'Ouvrez une réunion pour consulter toutes ses informations et ses comptes rendus publiés.','limite'=>10];
 }
}
