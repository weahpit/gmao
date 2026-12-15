<?php
namespace App\Service\Administration;
final class GeoLocalisationV118 {
 public static function ipPublique(?string $ip):?string {
  if(!$ip||!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))return null;
  if(filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)){$n=(int)sprintf('%u',ip2long($ip));if(($n>=1681915904&&$n<=1686110207)||$n>=3758096384)return null;}
  if(filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV6)){ $binary=inet_pton($ip);if(!$binary||(ord($binary[0])&224)!==32)return null;}
  return $ip;
 }
 public static function normaliser(?string $code,?string $nom,string $source):array {
  $code=strtoupper(trim((string)$code));if(!preg_match('/^[A-Z]{2}$/D',$code)||in_array($code,['ZZ','XX'],true))return ['code'=>null,'nom'=>null,'source'=>'indisponible'];
  if(!$nom && class_exists(\Locale::class))$nom=\Locale::getDisplayRegion('und_'.$code,'fr');
  return ['code'=>$code,'nom'=>mb_substr(trim((string)($nom?:$code)),0,100),'source'=>$source];
 }
 public static function pays(string $ip):array {
  $absent=['code'=>null,'nom'=>null,'source'=>'indisponible'];if(!self::ipPublique($ip))return $absent;
  // Pas d'envoi d'IP à un tiers par défaut. Base locale facultative.
  try {
   $f=getenv('CITRAC_GEOIP_DATABASE');
   if($f && class_exists(\GeoIp2\Database\Reader::class)){$reader=new \GeoIp2\Database\Reader($f);try{$country=$reader->country($ip)->country;return self::normaliser($country->isoCode,$country->names['fr']??$country->name,'base_locale');}finally{$reader->close();}}
   // Activation explicite par l'administrateur. HTTPS et destination fixe, pas d'URL utilisateur.
   if(getenv('CITRAC_GEOIP_REMOTE')==='1' && class_exists(\Symfony\Component\HttpClient\HttpClient::class)){
    $r=\Symfony\Component\HttpClient\HttpClient::create()->request('GET','https://ipwho.is/'.rawurlencode($ip),['timeout'=>2,'max_duration'=>2,'max_redirects'=>0]);
    $d=$r->toArray(false);if($r->getStatusCode()===200&&($d['success']??false)&&is_string($d['country_code']??null))return self::normaliser($d['country_code'],is_string($d['country']??null)?$d['country']:null,'ipwho.is');
   }
  }catch(\Throwable){/* Un échec de géolocalisation ne bloque ni connexion ni signal. */}
  return $absent;
 }
}
