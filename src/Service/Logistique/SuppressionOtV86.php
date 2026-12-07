<?php
namespace App\Service\Logistique;
use App\Entity\Logistique\{Dossier,SuiviEmbarquement,DocsDossier,Documentation,PhotosDocs,FormuleExport};
use App\Entity\Reclamation\{Ticket,Message};
use App\Entity\Production\Lot;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Uid\Uuid;
use Psr\Log\LoggerInterface;
final class SuppressionOtV86 {
 public function __construct(private EntityManagerInterface $em,private Security $security,private ReglesCvs $cvs,private StockageDocumentsExport $stockage,private PhotosEmpotage $photos,private ParameterBagInterface $parametres,private LoggerInterface $logger) {}
 private function autoriser(): void {if(!$this->security->isGranted('IS_AUTHENTICATED_FULLY')||!$this->security->isGranted('ROLE_ADMIN'))throw new \Symfony\Component\Security\Core\Exception\AccessDeniedException('Suppression OT réservée à un administrateur.');}
 public function impacts(Dossier $d): array {
  $this->autoriser();$s=$this->em->getRepository(SuiviEmbarquement::class)->findOneBy(['dossier'=>$d]);$lots=[];
  foreach($s?->getConteneurs()??[] as $tc)foreach($tc['lots']??[] as $l){
   $id=$l['id']??'';if(!Uuid::isValid($id))throw new \InvalidArgumentException('Historique lot invalide : rapprocher les stocks avant suppression.');
   $poids=ReglesCvs::grammes($l['qteExporter']??0);$sacs=filter_var($l['nbCartons']??0,FILTER_VALIDATE_INT);
   if($poids<0 || $sacs===false || $sacs<0)throw new \InvalidArgumentException('Historique stock invalide.');
   $lots[$id]??=['grammes'=>0,'sacs'=>0];$lots[$id]['grammes']+=$poids;$lots[$id]['sacs']+=$sacs;
  }
  ksort($lots);$total=array_sum(array_column($lots,'grammes'));
  $erreurs=[];
  $db=$this->em->getConnection();
  $connues=['public.lg_suivi_embarquement','public.lg_formule_export','public.reclamation_ticket','logistique.doc_dossier','logistique.documentation','logistique.photos_docs'];
  // Unknown relations, composite keys and historical stock movements are never cascaded away.
  $relations=$db->fetchAllAssociative("SELECT ns.nspname AS schema_nom,cl.relname AS table_nom,at.attname AS colonne,cardinality(c.conkey) AS nombre FROM pg_constraint c JOIN pg_class cl ON cl.oid=c.conrelid JOIN pg_namespace ns ON ns.oid=cl.relnamespace JOIN pg_attribute at ON at.attrelid=c.conrelid AND at.attnum=c.conkey[1] WHERE c.contype='f' AND c.confrelid=to_regclass('logistique.dossier')");
  foreach($relations as $relation){
   $table=$relation['schema_nom'].'.'.$relation['table_nom'];
   if(in_array($table,$connues,true))continue;
   // The only additional allowed relationships are the two ORM-owned join tables.
   $joins=[];foreach([Lot::class,\App\Entity\Logistique\Tc::class] as $classe){$mapping=$this->em->getClassMetadata($classe)->getAssociationMapping('code_dossier');$jointure=$mapping->joinTable;$joins[]=str_contains($jointure->name,'.')?$jointure->name:(($jointure->schema??'public').'.'.$jointure->name);}
   if(in_array($table,$joins,true))continue;
   $sql='SELECT COUNT(*) FROM '.$db->quoteIdentifier($relation['schema_nom']).'.'.$db->quoteIdentifier($relation['table_nom']).' WHERE '.$db->quoteIdentifier($relation['colonne']).'=?';
   if((int)$relation['nombre']!==1 || (int)$db->fetchOne($sql,[(string)$d->getId()])>0)$erreurs[]='Dépendance non prise en charge : '.$table.'. Suppression bloquée ; rapprocher avant de continuer.';
  }

  if(($d->getTonnage()??0)>0 && (!$s || abs($total-ReglesCvs::grammes($d->getTonnage()))>1))$erreurs[]='Poids du dossier et historique des lots incohérents : suppression bloquée.';
  $lies=[];foreach($d->getLots() as $lot)$lies[]=(string)$lot->getId();sort($lies);$ventiles=array_keys($lots);sort($ventiles);if($s && $lies!==$ventiles)$erreurs[]='Lots liés et ventilation stock différents : rapprocher avant suppression.';
  if(!$s && !$d->getLots()->isEmpty())$erreurs[]='Dossier historique sans ventilation stock : rapprocher les lots avant suppression.';
  if($d->getDateEmbarquement() || $d->getRemiseDoc())$erreurs[]='Dossier embarqué ou remis : annuler/rapprocher les opérations réelles avant suppression.';
  return ['lots'=>$lots,'poids_grammes'=>$total,'formules'=>$this->em->getRepository(FormuleExport::class)->count(['dossier'=>$d]),'documents'=>$this->em->getRepository(DocsDossier::class)->count(['code_dossier'=>$d]),'tickets'=>$this->em->getRepository(Ticket::class)->count(['dossier'=>$d]),'erreurs'=>$erreurs,'version'=>$d->getUpdatedAt()?->format('c')];
 }
 public function supprimer(Dossier $d,string $confirmation,string $empreinte): array {
  $this->autoriser();$db=$this->em->getConnection();$db->beginTransaction();
  try {
   $this->em->refresh($d,LockMode::PESSIMISTIC_WRITE);$impacts=$this->impacts($d);
   if($confirmation!=='SUPPRIMER '.$d->getNumeroOt())throw new \InvalidArgumentException('Confirmation exacte attendue : SUPPRIMER '.$d->getNumeroOt());
   if(!hash_equals(hash('sha256',json_encode($impacts,JSON_THROW_ON_ERROR)),$empreinte))throw new \InvalidArgumentException('Impacts modifiés depuis la confirmation : rechargez.');
   if($impacts['erreurs'])throw new \InvalidArgumentException(implode(' ',$impacts['erreurs']));
   foreach($impacts['lots'] as $id=>$quantites){
    $lot=$this->em->find(Lot::class,Uuid::fromString($id));if(!$lot)throw new \InvalidArgumentException('Lot manquant : suppression bloquée.');
    $this->em->refresh($lot,LockMode::PESSIMISTIC_WRITE);
    $base=ReglesCvs::grammes($lot->getPoidsNetDispo()??$lot->getPnTh()??0);
    if($base<0 || $lot->getSacsRestants()===null)throw new \InvalidArgumentException('Stock non rapproché : poids disponible et sacs restants requis.');
    $nouveau=$base+$quantites['grammes'];$sacs=$lot->getSacsRestants()+$quantites['sacs'];
    if($nouveau>ReglesCvs::grammes($lot->getPnTh()??0)+1 || ($lot->getNbSacs()>0 && $sacs>(int)round($lot->getNbSacs())))throw new \InvalidArgumentException('Restitution supérieure au stock initial : suppression bloquée.');
    $lot->setPoidsNetDispo($nouveau/1000)->setSacsRestants($sacs);
   }
   $this->cvs->affecter($d,[],0); // release formula imputations; preserve shared CVs and their documents
   $fichiers=[];$ajouter=static function(string $type,?string $nom)use(&$fichiers){if($nom)$fichiers[]=['type'=>$type,'nom'=>$nom];};
   $ajouter('export',$d->getInstructionsFichier());$ajouter('docs',$d->getFilename());
   $suivi=$this->em->getRepository(SuiviEmbarquement::class)->findOneBy(['dossier'=>$d]);
   if($suivi){foreach($suivi->getRapportsFichiers() as $f)$ajouter('export',$f['fichier']);foreach($suivi->getPhotosEmpotage() as $f)$ajouter('photos',$f['fichier']);$this->em->remove($suivi);}
   foreach([DocsDossier::class,Documentation::class,PhotosDocs::class] as $classe)foreach($this->em->getRepository($classe)->findBy(['code_dossier'=>$d]) as $doc){$ajouter($classe===PhotosDocs::class?'legacy_photos':'docs',$doc->getFilename());$this->em->remove($doc);}
   foreach($this->em->getRepository(Ticket::class)->findBy(['dossier'=>$d]) as $ticket){
    foreach($this->em->getRepository(Message::class)->findBy(['ticket'=>$ticket]) as $m){foreach($m->getPiecesJointes() as $f)$ajouter('export',$f['fichier']);$db->executeStatement('DELETE FROM public.reclamation_mail_v86 WHERE message_id=?',[(string)$m->getId()]);$this->em->remove($m);}
    $this->em->flush();$this->em->remove($ticket);
   }
   foreach($d->getLots()->toArray() as $lot)$d->removeLot($lot);
   foreach($d->getTcs()->toArray() as $tc){$d->removeTc($tc);if($tc->getCodeDossier()->isEmpty())$this->em->remove($tc);}
   $id=(string)$d->getId();$ot=$d->getNumeroOt();$auteur=$this->security->getUser()?->getUserIdentifier()??'administrateur';
   $fichiers=array_values(array_map('unserialize',array_unique(array_map('serialize',$fichiers))));
   $journal=$db->fetchOne('INSERT INTO public.ot_suppression_v86(dossier_id,numero_ot,auteur,impacts,nettoyage) VALUES (?,?,?,?,?) RETURNING id',[$id,$ot,$auteur,json_encode($impacts,JSON_THROW_ON_ERROR),json_encode($fichiers,JSON_THROW_ON_ERROR)]);
   $this->em->flush();$this->em->remove($d);$this->em->flush();$db->commit();
  }catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();$this->em->clear();throw $e;}
  // Only after commit: on failure retain a durable cleanup journal, never roll stock back after file deletion.
  try {$restants=$this->nettoyer((int)$journal);}catch(\Throwable $e){$this->logger->warning('OT supprimé : nettoyage différé',['journal'=>$journal]);$restants=count($fichiers);}
  return ['journal'=>$journal,'fichiers_restants'=>$restants];
 }
 private function encoreReference(string $nom): bool {
  foreach([DocsDossier::class=>'filename',Documentation::class=>'filename',PhotosDocs::class=>'filename',FormuleExport::class=>'fichier',Dossier::class=>'filename'] as $classe=>$champ)if($this->em->getRepository($classe)->count([$champ=>$nom]))return true;
  if($this->em->getRepository(Dossier::class)->count(['instructionsFichier'=>$nom]))return true;
  // JSON collections and old single fields must both be checked, including other clients' messages.
  foreach($this->em->getRepository(SuiviEmbarquement::class)->findAll() as $s){foreach(array_merge($s->getRapportsFichiers(),$s->getPhotosEmpotage()) as $f)if(($f['fichier']??null)===$nom)return true;}
  foreach($this->em->getRepository(Message::class)->findAll() as $m)foreach($m->getPiecesJointes() as $f)if(($f['fichier']??null)===$nom)return true;
  return false;
 }
 private function chemin(array $f): ?string {
  $nom=$f['nom'];if(basename($nom)!==$nom || str_contains($nom,chr(0)))throw new \RuntimeException('Nom de fichier non sûr : nettoyage manuel requis.');
  if($f['type']==='photos')return $this->photos->chemin($nom);
  if($p=$this->stockage->chemin($nom))return $p;
  if($f['type']==='export')return null;
  $param=$f['type']==='legacy_photos'?'dossier_photos_directory':'dossier_docs_directory';
  if(!$this->parametres->has($param))throw new \RuntimeException('Répertoire historique non configuré.');
  $racine=realpath((string)$this->parametres->get($param));if(!$racine)throw new \RuntimeException('Répertoire historique indisponible.');
  $p=realpath($racine.'/'.$nom);if(!$p)return null;if(!str_starts_with($p,$racine.DIRECTORY_SEPARATOR)||!is_file($p))throw new \RuntimeException('Chemin de fichier non sûr.');return $p;
 }
 public function nettoyer(int $id): int {
  $db=$this->em->getConnection();$db->beginTransaction();
  try {
   $r=$db->fetchAssociative('SELECT * FROM public.ot_suppression_v86 WHERE id=? FOR UPDATE',[$id]);if(!$r){$db->commit();return 0;}
   $restants=[];
   foreach(json_decode($r['nettoyage'],true,512,JSON_THROW_ON_ERROR) as $f){try {if($this->encoreReference($f['nom'])){$restants[]=$f;continue;}if(($p=$this->chemin($f)) && !unlink($p))$restants[]=$f;}catch(\Throwable $e){$restants[]=$f;}}
   $db->executeStatement('UPDATE public.ot_suppression_v86 SET nettoyage=?,nettoye_le=CASE WHEN ?=0 THEN NOW() ELSE NULL END WHERE id=?',[json_encode($restants,JSON_THROW_ON_ERROR),count($restants),$id]);$db->commit();return count($restants);
  }catch(\Throwable $e){if($db->isTransactionActive())$db->rollBack();throw $e;}
 }
}
