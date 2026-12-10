<?php
namespace App\Service\Rh;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
final class StatistiquesDirectionV100
{
 public function __construct(private EntityManagerInterface $em,private LoggerInterface $logger) {}
 public static function requetes(): array {return [
 'effectif'=>['tables'=>['rh_employe'],'sql'=>"SELECT COUNT(*) FILTER (WHERE statut='actif') AS actifs,COUNT(*) FILTER (WHERE statut='suspendu') AS suspendus,COUNT(*) FILTER (WHERE statut='sorti') AS sortis,COUNT(*) FILTER (WHERE date_embauche>=:debut AND date_embauche<:fin) AS entrees,COUNT(*) FILTER (WHERE date_sortie>=:debut AND date_sortie<:fin) AS sorties FROM public.rh_employe"],
 'sexe'=>['tables'=>['rh_employe'],'sql'=>"SELECT COALESCE(NULLIF(sexe,''),'Non renseigné') AS libelle,COUNT(*) AS total FROM public.rh_employe WHERE statut='actif' GROUP BY sexe ORDER BY total DESC"],
 'services'=>['tables'=>['rh_employe','services'],'sql'=>"SELECT COALESCE(s.libelle,'Non affecté') AS libelle,COUNT(e.id) AS total FROM public.rh_employe e LEFT JOIN public.services s ON s.id=e.service_id WHERE e.statut='actif' GROUP BY s.id,s.libelle ORDER BY total DESC,libelle"],
 'contrats'=>['tables'=>['rh_contrat'],'sql'=>"SELECT COUNT(*) FILTER (WHERE statut='en_cours' AND date_debut<=CURRENT_DATE AND (date_fin IS NULL OR date_fin>=CURRENT_DATE)) AS en_cours,COUNT(*) FILTER (WHERE statut='en_cours' AND date_fin BETWEEN CURRENT_DATE AND CURRENT_DATE+60) AS echeances,COUNT(*) FILTER (WHERE statut='en_cours' AND date_fin<CURRENT_DATE) AS expires FROM public.rh_contrat"],
 'typesContrat'=>['tables'=>['rh_contrat'],'sql'=>"SELECT type AS libelle,COUNT(*) AS total FROM public.rh_contrat WHERE statut='en_cours' AND date_debut<=CURRENT_DATE AND (date_fin IS NULL OR date_fin>=CURRENT_DATE) GROUP BY type ORDER BY total DESC"],
 'absences'=>['tables'=>['rh_absence'],'sql'=>"SELECT COUNT(*) FILTER (WHERE statut IN ('soumis','valide_chef')) AS attente,COUNT(*) FILTER (WHERE statut='valide_rh') AS validees FROM public.rh_absence WHERE date_debut<:fin AND date_fin>=:debut"],
 'formations'=>['tables'=>['rh_formation'],'sql'=>"SELECT COUNT(*) FILTER (WHERE statut<>'annulee') AS total,COUNT(*) FILTER (WHERE statut='terminee') AS terminees FROM public.rh_formation WHERE date_debut>=:debut AND date_debut<:fin"],
 'recrutement'=>['tables'=>['rh_candidature'],'sql'=>"SELECT statut AS libelle,COUNT(*) AS total FROM public.rh_candidature WHERE date_soumission>=:debut AND date_soumission<:fin GROUP BY statut ORDER BY total DESC"]
 ];}
 public function calculer(int $annee): array {
  $db=$this->em->getConnection();$result=['annee'=>$annee,'actualise'=>gmdate('Y-m-d H:i:s').' UTC','alertes'=>[]];
  foreach(self::requetes() as $key=>$spec){
   try{
    foreach($spec['tables'] as $table)if(!$db->fetchOne('SELECT to_regclass(?)::text',['public.'.$table]))throw new \RuntimeException('Table RH manquante');
    $params=str_contains($spec['sql'],':debut')?['debut'=>$annee.'-01-01','fin'=>($annee+1).'-01-01']:[];
    $rows=$db->fetchAllAssociative($spec['sql'],$params);
    $result[$key]=in_array($key,['sexe','services','typesContrat','recrutement'],true)?$rows:($rows[0]??[]);
   }catch(\Throwable $e){$ref='RH-'.strtoupper(bin2hex(random_bytes(5)));$this->logger->error('Statistiques RH '.$ref,['exception'=>$e,'bloc'=>$key]);$result[$key]=null;$result['alertes'][]='Le bloc '.$key.' est indisponible. Vérifier les migrations et le journal serveur. Référence : '.$ref.'.';}
  }
  return $result;
 }
}
