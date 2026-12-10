<?php
namespace App\Service\Notifications;
use App\Entity\User;
use App\Entity\Notification\{MailNotification,EvenementNotification};
use App\Services\pdfService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;
final class RapportDgV95
{
 public function __construct(private EntityManagerInterface $em,private pdfService $pdf,private RoleHierarchyInterface $hierarchy){}
 public function destinataires(): array {
  $out=[];foreach($this->em->getRepository(User::class)->findAll() as $u)
   if($u->isActive()&&!$u->isBloque()&&in_array('ROLE_DG',$this->hierarchy->getReachableRoleNames($u->getRoles()),true)&&filter_var($u->getEmail(),FILTER_VALIDATE_EMAIL))$out[]=strtolower(trim($u->getEmail()));
  return array_values(array_unique($out));
 }
 public function window(\DateTimeImmutable $now): array {
  $now=$now->setTimezone(new \DateTimeZone('Africa/Abidjan'));$end=$now->setTime(20,0);if($now<$end)$end=$end->modify('-1 day');return [$end->modify('-1 day'),$end];
 }
 public function rows(\DateTimeImmutable $start,\DateTimeImmutable $end): array {
  return $this->em->getConnection()->fetchAllAssociative('SELECT cree_le,module,entite,reference_id,action,acteur,details FROM public.citrac_activite WHERE cree_le>=? AND cree_le<? ORDER BY module,cree_le,id',[$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s')]);
 }
 public function programmer(\DateTimeImmutable $now): int {
  [$start,$end]=$this->window($now);return $this->em->wrapInTransaction(function()use($start,$end):int{
   $db=$this->em->getConnection();$db->fetchOne('SELECT pg_advisory_xact_lock(912026,95)');$key='DG_JOURNAL|'.$end->format('Y-m-d');
   if($db->fetchOne('SELECT cle FROM public.notification_evenement WHERE cle=?',[$key]))return 0;
   $dest=$this->destinataires();if(!$dest)throw new \RuntimeException('Aucun DG actif avec un e-mail valide.');
   $rows=$this->rows($start,$end);$counts=[];$pdfRows=[];
   foreach($rows as $row){
    $counts[$row['module']]=($counts[$row['module']]??0)+1;
    $details=is_array($row['details'])?$row['details']:(json_decode($row['details'],true)??[]);
    $parts=[];foreach($details as $field=>$pair){
     $text=$field.': '.json_encode($pair,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
     // Une longue modification est découpée sans perte, pas une cellule plus haute que la page.
     for($offset=0;$offset<mb_strlen($text);$offset+=300)$parts[]=mb_substr($text,$offset,300);
    }
    if(!$parts)$parts[]='Aucun champ non sensible détaillé pour cette écriture.';
    foreach($parts as $part)$pdfRows[]=[$row['cree_le'],$row['module'],$row['entite'].' '.$row['reference_id'],$row['action'],$row['acteur'],$part];
   }
   if(!$pdfRows)$pdfRows[]=['—','CITRAC','—','—','—','Aucune activité journalisée dans cette période.'];
   $period=$start->format('d/m/Y H:i').' au '.$end->format('d/m/Y H:i').' — Africa/Abidjan';
   $pdf=$this->pdf->genererRapport('Rapport journalier des activités CITRAC',$period,[['Période','24 heures, coupure à 20 h'],['Couverture','Historique V95 puis écritures des tables métier couvertes par les déclencheurs V99, y compris SQL direct après installation V99.'],['Confidentialité','Secrets, messages privés, données médicales et salaires non exportés.']],
    [['titre'=>'Détail des activités','entetes'=>['Heure','Module','Objet / référence','Action','Auteur','Détail des changements'],'poids'=>[12,15,19,10,15,29],'lignes'=>$pdfRows,'align'=>[]]],'L');
   $body="Bonjour,\n\nRapport des activités CITRAC du ".$period.".\nNombre d’événements : ".count($rows).".\n";foreach($counts as $module=>$n)$body.=$module.' : '.$n."\n";
   $body.="\nLe PDF joint contient le détail de chaque écriture instrumentée. Les opérations après 20 h figurent dans l’édition du lendemain. Ce rapport couvre les écritures des tables métier instrumentées ; il ne constitue pas un audit des accès, lectures ou tables techniques exclues.\n\nCITRAC";
   foreach($dest as $email){$mail=new MailNotification('DG_JOURNAL',$end->format('Y-m-d'),$email,'CITRAC — Rapport journalier DG — '.$end->format('d/m/Y'),$body);$mail->setPiecesJointes([['nom'=>'CITRAC-activites-'.$end->format('Y-m-d').'.pdf','base64'=>base64_encode($pdf)]]);$this->em->persist($mail);}
   $this->em->persist(new EvenementNotification($key));return count($dest);
  });
 }
}
