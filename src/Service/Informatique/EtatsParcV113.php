<?php
namespace App\Service\Informatique;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Informatique\Materiel;
final class EtatsParcV113 {
 public function __construct(private EntityManagerInterface $em){}
 public function installe(): bool {return (bool)$this->em->getConnection()->fetchOne("SELECT to_regclass('maintenance.it_etat_v113')::text");}
 public function liste(): array {$etats=Materiel::ETATS;if($this->installe())foreach($this->em->getConnection()->fetchAllAssociative('SELECT code,libelle FROM maintenance.it_etat_v113 ORDER BY libelle,code') as $r)$etats[$r['code']]=$r['libelle'];return $etats;}
 public static function libelle(mixed $v): string {if(!is_string($v))throw new \DomainException('Libellé invalide.');$v=trim(preg_replace('/\s+/u',' ',$v));if($v===''||mb_strlen($v)>80||preg_match('/[\x00-\x1f\x7f]/u',$v))throw new \DomainException('Libellé obligatoire, limité à 80 caractères.');return $v;}
 public function ajouter(mixed $v): void {if(!$this->installe())throw new \DomainException('Appliquez la migration V113 avant de gérer les états.');$libelle=self::libelle($v);foreach($this->liste() as $label)if(mb_strtolower($label)===mb_strtolower($libelle))throw new \DomainException('Cet état existe déjà.');$db=$this->em->getConnection();$n=$db->executeStatement('INSERT INTO maintenance.it_etat_v113(code,libelle) VALUES (?,?) ON CONFLICT DO NOTHING',['E_'.strtoupper(bin2hex(random_bytes(7))),$libelle]);if(!$n)throw new \DomainException('Cet état existe déjà.');}
}
