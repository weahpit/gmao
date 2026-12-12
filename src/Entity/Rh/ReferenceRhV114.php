<?php
namespace App\Entity\Rh;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'rh_reference_v114')]
class ReferenceRhV114 {
 #[ORM\Id] #[ORM\Column(length:40)] private string $code;
 #[ORM\Column(length:20)] private string $famille;
 #[ORM\Column(length:120)] private string $libelle;
 public function __construct(string $code,string $famille,string $libelle){$this->code=$code;$this->famille=$famille;$this->libelle=$libelle;}
 public function getCode():string{return $this->code;}
 public function getFamille():string{return $this->famille;}
 public function getLibelle():string{return $this->libelle;}
}
