<?php
namespace App\Service\Reunion;
final class CreationReunionV106 {
 public static function date(string $value): \DateTimeImmutable {
  $format=preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}$/D',$value)?'Y-m-d\TH:i:s':'Y-m-d\TH:i';
  $date=\DateTimeImmutable::createFromFormat('!'.$format,$value,new \DateTimeZone('Africa/Abidjan'));
  if(!$date||$date->format($format)!==$value)throw new \DomainException('Date/heure invalide : utilisez une date réelle dans le formulaire de réunion.');return $date;
 }
}
