<?php
namespace App\Service\Production;
/** Références d'un lot entier en kilogrammes ; les lots historiques et scindés ne sont pas recalculés. */
final class PoidsTheoriquesV115 {
 public static function pour(?string $libelle): ?array {
  $n=strtr(mb_strtoupper((string)$libelle),['È'=>'E','É'=>'E','Ê'=>'E','Ë'=>'E','À'=>'A','Â'=>'A','Ô'=>'O','Œ'=>'OE']);
  if(str_contains($n,'FEVE'))return ['pn'=>25025.0,'pb'=>25283.0];
  if(str_contains($n,'MASSE')||str_contains($n,'BEURRE'))return ['pn'=>20000.0,'pb'=>20360.0];
  if(str_contains($n,'TOURTEAU'))return ['pn'=>20000.0,'pb'=>20040.0];
  return null;
 }
}
