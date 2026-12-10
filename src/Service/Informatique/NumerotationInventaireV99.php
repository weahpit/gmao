<?php
namespace App\Service\Informatique;
use Doctrine\ORM\EntityManagerInterface;
final class NumerotationInventaireV99
{
 public const PREFIXES=['ORDINATEUR'=>'ORD','PORTABLE'=>'ORD','SERVEUR'=>'ORD','RESEAU'=>'RES','ROUTEUR'=>'RES','SWITCH'=>'RES','PERIPHERIQUE'=>'PRP','ONDULEUR'=>'PRP','IMPRIMANTE'=>'PRP','COMPOSANT'=>'CMP','AUTRE'=>'CMP','TELEPHONE'=>'TEL','TABLETTE'=>'TEL'];
 public function __construct(private EntityManagerInterface $em) {}
 public static function prefixe(string $categorie): string { return self::PREFIXES[$categorie]??throw new \DomainException('Catégorie inconnue pour la numérotation.'); }
 public static function suivant(string $prefixe,array $codes): string {
  if(!in_array($prefixe,['ORD','RES','PRP','CMP','TEL','LCL'],true))throw new \DomainException('Préfixe inconnu.');
  $max=0;foreach($codes as $code)if(preg_match('/^'.preg_quote($prefixe,'/').'-(\d{3,12})$/D',strtoupper(trim((string)$code)),$m))$max=max($max,(int)$m[1]);
  if($max>=999999999999)throw new \DomainException('La séquence d’inventaire est épuisée.');
  return $prefixe.'-'.str_pad((string)($max+1),3,'0',STR_PAD_LEFT);
 }
 public function proposer(string $prefixe,bool $verrouiller=false): string {
  $db=$this->em->getConnection();
  if($verrouiller){if(!$db->isTransactionActive())throw new \LogicException('Numérotation à réserver dans la transaction.');$db->fetchOne('SELECT pg_advisory_xact_lock(992026,?)',[array_search($prefixe,['ORD','RES','PRP','CMP','TEL','LCL'],true)]);}
  $codes=$prefixe==='LCL'?$db->fetchFirstColumn('SELECT code FROM maintenance.it_zone_plan WHERE UPPER(code) LIKE ?',['LCL-%']):array_merge($db->fetchFirstColumn('SELECT numero_inventaire FROM maintenance.it_materiel WHERE UPPER(numero_inventaire) LIKE ?',[$prefixe.'-%']),$db->fetchFirstColumn('SELECT code FROM public.equipement WHERE UPPER(code) LIKE ?',[$prefixe.'-%']));
  return self::suivant($prefixe,$codes);
 }
}
