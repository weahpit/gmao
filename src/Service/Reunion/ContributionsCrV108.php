<?php
namespace App\Service\Reunion;
/** Conserve les deux versions sans confondre la saisie participant avec les corrections AQ. */
final class ContributionsCrV108 {
 public static function preparer(array $invitations): array {
  foreach($invitations as &$i){$corrige=!empty($i['corrige_le']);foreach($i['lignes'] as &$row){$row['corrige']=$corrige;
   $row['origine_disponible']=array_key_exists('valeur_participant',$row)&&array_key_exists('observation_participant',$row);
   if(!$row['origine_disponible']&&!$corrige){$row['valeur_participant']=(string)($row['valeur']??'');$row['observation_participant']=(string)($row['observation']??'');$row['origine_disponible']=true;}
  }unset($row);}unset($i);return $invitations;
 }
}
