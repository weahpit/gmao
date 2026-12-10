<?php
namespace App\Service\Reunion;
use App\Entity\Reunion\Reunion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;
use Symfony\Bundle\SecurityBundle\Security;
final class DocumentsReunionV101 {
 public function __construct(private EntityManagerInterface $em,private RubriquesReunionV101 $rubriques,private Security $security,#[Autowire('%kernel.project_dir%')]private string $racine) {}
 public function liste(Reunion $r): array {return $this->em->getConnection()->fetchAllAssociative('SELECT id,nom,mime,est_logo,ajoute_le FROM public.reunion_document_v101 WHERE reunion_id=? ORDER BY ajoute_le',[(string)$r->getId()]);}
 public function dossier(): string {$d=$this->racine.'/data/reunions/v101/';if(!is_dir($d)&&!mkdir($d,0770,true)&&!is_dir($d))throw new \RuntimeException('Stockage indisponible.');return $d;}
 public function charger(Reunion $r,UploadedFile $f,bool $logo=false): void {
  $this->rubriques->autoriser($r,true);if(!$f->isValid()||$f->getSize()>15*1024*1024)throw new \DomainException('Fichier invalide ou supérieur à 15 Mo.');
  $ext=strtolower($f->getClientOriginalExtension());$mime=$f->getMimeType();$allowed=['pdf'=>'application/pdf','png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg'];
  if(!isset($allowed[$ext])||$mime!==$allowed[$ext])throw new \DomainException('Formats autorisés : PDF, PNG ou JPEG.');
  if($logo&&(!in_array($ext,['png','jpg','jpeg'],true)||!getimagesize($f->getPathname())))throw new \DomainException('Logo : image PNG ou JPEG valide.');
  $db=$this->em->getConnection();$db->beginTransaction();$path=null;
  try{
   $state=$db->fetchAssociative('SELECT statut FROM public.reunion WHERE id=? FOR UPDATE',[(string)$r->getId()]);
   if($state['statut']==='cloturee'&&!$this->security->isGranted('ROLE_ADMIN'))throw new \Symfony\Component\Security\Core\Exception\AccessDeniedException('Après clôture, seul l’Admin peut charger des documents.');
   $name=bin2hex(random_bytes(20)).'.'.$ext;$path=$this->dossier().$name;$f->move($this->dossier(),$name);
   if($logo)$db->executeStatement('UPDATE public.reunion_document_v101 SET est_logo=false WHERE reunion_id=?',[(string)$r->getId()]);
   $db->executeStatement('INSERT INTO public.reunion_document_v101(id,reunion_id,nom,fichier,mime,est_logo,ajoute_par) VALUES (?,?,?,?,?,?,?)',[(string)Uuid::v4(),(string)$r->getId(),mb_substr($f->getClientOriginalName(),0,180),$name,$mime,$logo,mb_substr($this->security->getUser()?->getUserIdentifier()??'AQ/Admin',0,180)]);$db->commit();
  }catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();if($path&&is_file($path))unlink($path);throw $e;}
 }
 public function fichier(Reunion $r,string $id): array {$row=$this->em->getConnection()->fetchAssociative('SELECT * FROM public.reunion_document_v101 WHERE id=? AND reunion_id=?',[$id,(string)$r->getId()]);if(!$row||!preg_match('/^[a-f0-9]{40}\.(pdf|png|jpe?g)$/D',$row['fichier']))throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();$path=$this->racine.'/data/reunions/v101/'.$row['fichier'];if(!is_file($path))throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();return [$path,$row];}
 public function logo(Reunion $r): ?string {$row=$this->em->getConnection()->fetchAssociative('SELECT id FROM public.reunion_document_v101 WHERE reunion_id=? AND est_logo=true ORDER BY ajoute_le DESC LIMIT 1',[(string)$r->getId()]);if($row){try{return $this->fichier($r,$row['id'])[0];}catch(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException){/* Logo référencé mais absent : demander un nouveau chargement. */}}foreach(['public/images/CITRAC.png','public/images/logo.png'] as $candidate)if(is_file($this->racine.'/'.$candidate))return $this->racine.'/'.$candidate;return null;}
}
