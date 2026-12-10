<?php
namespace App\Service\Informatique;
final class ErreursSaisieV99
{
 public static function messages(\Throwable $e): array {
  if($e instanceof \DomainException || $e instanceof \InvalidArgumentException)return [$e->getMessage()];
  for($cause=$e;$cause;$cause=$cause->getPrevious()){
   if($cause instanceof \Doctrine\DBAL\Exception\UniqueConstraintViolationException){
    $s=strtolower($cause->getMessage());
    if(str_contains($s,'numero_serie')||str_contains($s,'numeroserie'))return ['Doublon : ce numéro de série est déjà utilisé par un matériel. Modifiez-le ou ouvrez la fiche existante.'];
    if(str_contains($s,'numero_inventaire')||str_contains($s,'numeroinventaire'))return ['Doublon : ce numéro d’inventaire existe déjà. Choisissez la numérotation automatique ou un autre numéro.'];
    if(str_contains($s,'it_zone_plan'))return ['Doublon : l’identifiant du local existe déjà. Choisissez LCL automatique ou un autre code.'];
    if(str_contains($s,'it_plan_localisation'))return ['Doublon : le code du plan existe déjà. Choisissez un autre code.'];
    return ['Doublon : un numéro d’inventaire, numéro de série, code de local ou rattachement GMAO existe déjà. Vérifiez ces champs.'];
   }
   if($cause instanceof \Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException)return ['Le service, le local ou l’équipement sélectionné n’existe plus ou est encore utilisé. Rechargez les listes et vérifiez le rattachement.'];
   if($cause instanceof \Doctrine\DBAL\Exception\NotNullConstraintViolationException)return ['Un champ obligatoire n’est pas renseigné. Vérifiez la désignation, la catégorie, l’inventaire et les champs marqués *.'];
   if($cause instanceof \Doctrine\DBAL\Exception\TableNotFoundException || $cause instanceof \Doctrine\DBAL\Exception\InvalidFieldNameException)return ['Le schéma du parc informatique n’est pas à jour. Demandez à l’administrateur d’appliquer les migrations puis rechargez la page.'];
  }
  return ['L’enregistrement n’a pas pu aboutir. Aucune écriture partielle n’est conservée. Réessayez ; si le problème persiste, transmettez la référence technique à l’administrateur.'];
 }
}
