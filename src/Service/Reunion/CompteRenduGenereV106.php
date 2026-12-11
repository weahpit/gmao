<?php
namespace App\Service\Reunion;
use App\Entity\Reunion\Reunion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
final class CompteRenduGenereV106 {
 public function __construct(private EntityManagerInterface $em,private RubriquesReunionV101 $rubriques,private ConsultationParticipantsV104 $presences,private DocumentsReunionV101 $documents,private PdfCompteRenduV106 $pdf,private Security $security){}
 public function installe(): bool {return (bool)$this->em->getConnection()->fetchOne("SELECT to_regclass('public.reunion_cr_genere_v106')::text");}
 public function informations(Reunion $r): ?array {if(!$this->installe())return null;$row=$this->em->getConnection()->fetchAssociative('SELECT genere_le,genere_par,publie,revision,sha256 FROM public.reunion_cr_genere_v106 WHERE reunion_id=?',[(string)$r->getId()]);if(!$row)return null;$row['publie']=in_array($row['publie'],[true,1,'1','t','true'],true);return $row;}
 private function verrouiller(Reunion $r): void {
  $this->rubriques->autoriser($r,true,true);if(!$this->installe())throw new \DomainException('Appliquez la migration V106 pour le compte rendu généré.');
  $state=$this->em->getConnection()->fetchAssociative('SELECT statut FROM public.reunion WHERE id=? FOR UPDATE',[(string)$r->getId()]);if(!$state)throw new \DomainException('Réunion supprimée.');$this->rubriques->autoriser((clone $r)->setStatut($state['statut']),true,true);
 }
 public function generer(Reunion $r): void {
  $this->rubriques->autoriser($r,true,true);$db=$this->em->getConnection();$db->beginTransaction();try{
   $this->verrouiller($r);if(!$this->rubriques->installe())throw new \DomainException('Appliquez la migration Réunions V101 avant de générer le CR.');$info=$this->informations($r);$revision=(int)($info['revision']??0)+1;$auteur=mb_substr($this->security->getUser()?->getUserIdentifier()??'AQ/Admin',0,180);
   $content=$this->pdf->produire($r,ContributionsCrV108::preparer($this->rubriques->invitations($r)),$this->presences->liste($r),$this->documents->logo($r),$auteur,$revision);
   $db->executeStatement("INSERT INTO public.reunion_cr_genere_v106(reunion_id,pdf_base64,genere_par,revision,sha256) VALUES (?,?,?,?,?) ON CONFLICT (reunion_id) DO UPDATE SET pdf_base64=EXCLUDED.pdf_base64,genere_le=timezone('UTC',now()),genere_par=EXCLUDED.genere_par,revision=EXCLUDED.revision,sha256=EXCLUDED.sha256,publie=false",[(string)$r->getId(),base64_encode($content),$auteur,$revision,hash('sha256',$content)]);$db->commit();
  }catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();throw $e;}
 }
 public function publier(Reunion $r,bool $publie,int $revision): void {
  $this->rubriques->autoriser($r,true,true);$db=$this->em->getConnection();$db->beginTransaction();try{$this->verrouiller($r);$info=$this->informations($r);if(!$info)throw new \DomainException('Générez le compte rendu avant de le publier.');if($revision!==(int)$info['revision'])throw new \DomainException('Le compte rendu a changé : rechargez la page et relisez la nouvelle version.');$db->executeStatement('UPDATE public.reunion_cr_genere_v106 SET publie=? WHERE reunion_id=?',[$publie,(string)$r->getId()],[\Doctrine\DBAL\ParameterType::BOOLEAN,\Doctrine\DBAL\ParameterType::STRING]);$db->commit();}catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();throw $e;}
 }
 /** L’appartenance à la réunion est contrôlée par le contrôleur de Mon espace avant cet appel. */
 public function contenu(Reunion $r,bool $participant=false): string {
  if(!$participant)$this->rubriques->autoriser($r);if(!$this->installe())throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
  $row=$this->em->getConnection()->fetchAssociative('SELECT pdf_base64,publie,sha256 FROM public.reunion_cr_genere_v106 WHERE reunion_id=?',[(string)$r->getId()]);if(!$row||($participant&&!in_array($row['publie'],[true,1,'1','t','true'],true)))throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Compte rendu généré non publié.');
  $content=base64_decode($row['pdf_base64'],true);if($content===false||!str_starts_with($content,'%PDF-')||!hash_equals($row['sha256'],hash('sha256',$content)))throw new \RuntimeException('Compte rendu généré corrompu.');return $content;
 }
}
