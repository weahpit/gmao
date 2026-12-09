<?php
namespace App\Service\Notifications;
use Symfony\Component\Mime\Address;
final class IdentiteExpediteurV96
{
 public static function adresse(string $source): Address {
  $address=Address::create($source);
  return strcasecmp($address->getAddress(),'support.citrac@ndiasoft.com')===0
   ? new Address($address->getAddress(),'Support CITRAC') : $address;
 }
}
