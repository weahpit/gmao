<?php
namespace App\Service\Production;
/** Bornes de production inclusives, indépendantes de la création/modification du lot. */
final class PeriodeProductionV105 {
 public static function valider(mixed $debut,mixed $fin): array {
  $dates=[];foreach(['production_debut'=>$debut,'production_fin'=>$fin] as $key=>$v){
   if($v===null||$v===''){$dates[$key]='';continue;}
   if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))throw new \DomainException('Période de production : utilisez une date valide au format AAAA-MM-JJ.');
   $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$d||$d->format('Y-m-d')!==$v)throw new \DomainException('Période de production : date inexistante.');$dates[$key]=$v;
  }
  if($dates['production_debut']!==''&&$dates['production_fin']!==''&&$dates['production_debut']>$dates['production_fin'])throw new \DomainException('La fin de production doit être égale ou postérieure au début.');return $dates;
 }
 public static function appliquer(\Doctrine\ORM\QueryBuilder $qb,string $alias,array $filtres): void {
  if(!preg_match('/^[a-z][a-z0-9_]*$/iD',$alias))throw new \InvalidArgumentException('Alias invalide.');
  $p=self::valider($filtres['production_debut']??'',$filtres['production_fin']??'');
  foreach(['production_debut'=>'>=','production_fin'=>'<='] as $key=>$op)if($p[$key]!=='')$qb->andWhere($alias.'.date_prod '.$op.' :'.$key)->setParameter($key,new \DateTimeImmutable($p[$key]),\Doctrine\DBAL\Types\Types::DATE_IMMUTABLE);
 }
}
