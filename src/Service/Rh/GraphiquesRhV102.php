<?php
namespace App\Service\Rh;
final class GraphiquesRhV102 {
 public static function preparer(array $data): array {
  $palette=['#2563eb','#16a34a','#f97316','#dc2626','#64748b','#0ea5e9'];$charts=[];
  $groups=['sexe'=>'Répartition par sexe · actifs','services'=>'Effectif actif par service','typesContrat'=>'Types de contrats actuels','recrutement'=>'Candidatures par étape · année sélectionnée'];
  foreach($groups as $key=>$title){$source=$data[$key]??null;$rows=[];$max=0;$total=0;
   if(is_array($source))foreach($source as $i=>$row){$n=max(0,(int)$row['total']);$max=max($max,$n);$total+=$n;$rows[]=['libelle'=>(string)$row['libelle'],'total'=>$n,'couleur'=>$palette[count($rows)%count($palette)]];}
   foreach($rows as &$row)$row['largeur']=$max>0?round(300*$row['total']/$max,2):0;unset($row);
   $charts[]=['cle'=>$key,'titre'=>$title,'disponible'=>$source!==null,'lignes'=>$rows,'total'=>$source===null?null:$total,'maximum'=>$max];
  }return $charts;
 }
}
