<?php
namespace App\Service\Recherche;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Psr\Log\LoggerInterface;
/** Catalogue fermé : aucune table, colonne ou route ne vient de la requête utilisateur. */
final class RechercheGlobaleV109 {
 public function __construct(private EntityManagerInterface $em,private Security $security,private UrlGeneratorInterface $urls,private LoggerInterface $logger){}
 public static function catalogue(): array {
  $prod=['ROLE_ADMIN','ROLE_DG','ROLE_DL','ROLE_PRODUCTION','ROLE_LOGISTIQUE','ROLE_SHIPPING','AGENT_SHIPPING','ROLE_COORD_USINE'];
  $log=['ROLE_ADMIN','ROLE_DG','ROLE_DL','ROLE_SHIPPING','ROLE_AGENT_SHIPPING','AGENT_SHIPPING','ROLE_LOGISTIQUE','ROLE_LOGISTIQU'];
  return [
   'lots'=>['module'=>'Production','table'=>'production.lot','roles'=>$prod,'titre'=>'numero_lot','champs'=>['numero_lot','date_prod','qualite','origine','nb_sacs','pb_th','pn_th','poids_net_dispo','sacs_restants','sous_campagne','scission']],
   'ordres'=>['module'=>'Production','table'=>'production.ordre_production','roles'=>$prod,'titre'=>'numero','champs'=>['numero','date_creation','observation']],
   'produits'=>['module'=>'Production','table'=>'production.produit','roles'=>$prod,'titre'=>'libelle','champs'=>['libelle','nb_default','poids_net_default','tare_unite_default','poids_brut_default']],
   'reunions'=>['module'=>'Réunions','table'=>'public.reunion','roles'=>['ROLE_USER'],'titre'=>'titre','champs'=>['titre','objet','lieu','date_debut','date_fin','statut','cloturee_le']],
   'courriers'=>['module'=>'Courriers','table'=>'public.courrier','roles'=>['ROLE_ADMIN','ROLE_COURRIER'],'titre'=>'numero','route'=>'app_courrier_detail','champs'=>['numero','objet','reference','correspondant','organisme','sens','statut','priorite','service','responsable','observation','suite_donnee','date_courrier','date_accuse']],
   'maintenance'=>['module'=>'Maintenance','table'=>'maintenance.gmao_dossier','roles'=>['ROLE_USER'],'titre'=>'reference','route'=>'gmao_detail','champs'=>['reference','sujet','description','statut','priorite','type','service','debut_prevu','fin_prevue','debut_reel','fin_reelle','arret_minutes','cause','compte_rendu']],
   'logistique'=>['module'=>'Dossiers d’embarquement','table'=>'logistique.dossier','roles'=>$log,'titre'=>'numero_ot','champs'=>['numero_ot','tonnage','nb_tc','date_ot','date_embarquement','date_empotage','date_relevage','eta','poids_sigam','poids_vgm','adresse','remarques','booking','port_embarquement','numero_bl','date_bl','cloture','sous_campagne']],
   'stocks'=>['module'=>'Déchets et refonte','table'=>'public.saisie_stock','roles'=>['ROLE_ADMIN','ROLE_DG','ROLE_SAISIE_STOCK','ROLE_MAGASIN','ROLE_PDR','ROLE_LOGISTIQUE'],'titre'=>'rubrique','champs'=>['rubrique','quantite','unite','nature','source','emplacement_libelle','service_libelle','motif','date_saisie']],
   'equipements'=>['module'=>'PDR','table'=>'public.equipement','roles'=>['ROLE_ADMIN','ROLE_DG','ROLE_DL','ROLE_PDR','ROLE_AQ','ROLE_RESP_AQ'],'titre'=>'nom','champs'=>['nom','code','modele','numero_serie','date_entree','stock_initial','stock_actuel','stock_final','qte','seuil']],
   'achats'=>['module'=>'Demandes d’achat (DA)','table'=>'public.demande_achat','roles'=>['ROLE_USER'],'titre'=>'numero','champs'=>['numero','statut','service','demandeur','lignes','motif','type_traitement','fournisseur_nom','created_at','soumise_at','valide_at','commande_at','bon_sortie_ref']],
   'employes'=>['module'=>'Ressources humaines','table'=>'public.rh_employe','roles'=>['ROLE_ADMIN','ROLE_DRH','ROLE_RH'],'direct'=>true,'titre'=>'nom','route'=>'rh_employes_fiche','champs'=>['matricule','nom','prenoms','nationalite','statut','date_embauche','date_sortie','motif_sortie']],
   'formations'=>['route'=>'rh_formations_detail','module'=>'Ressources humaines','table'=>'public.rh_formation','roles'=>['ROLE_ADMIN','ROLE_DRH','ROLE_RH'],'direct'=>true,'titre'=>'intitule','champs'=>['intitule','organisme','cout','date_debut','date_fin','lieu','description']],
   'visites'=>['module'=>'Visites','table'=>'public.visite','roles'=>['VISITES_CONSULTER'],'titre'=>'reference','route'=>'app_visites_sortie','champs'=>['reference','visiteur_nom','visiteur_prenoms','visiteur_societe','personne_visitee','motif','heure_entree','heure_sortie','statut','observations']],
   'visiteurs'=>['module'=>'Visites','table'=>'public.visite_visiteur','roles'=>['VISITES_CONSULTER'],'titre'=>'nom','route'=>'app_visites_visiteur','champs'=>['nom','prenoms','societe','fonction']],
   'palettes'=>['module'=>'Palettes et sacherie','table'=>'public.stock_emballage','roles'=>['ROLE_ADMIN','ROLE_DG','ROLE_DL','ROLE_SAISIE_STOCK','ROLE_PDR'],'titre'=>'proprietaire','champs'=>['proprietaire','famille','categorie','quantite','observation']],
   'informatique'=>['module'=>'Parc informatique','table'=>'maintenance.it_materiel','roles'=>['PARC_LECTURE'],'titre'=>'designation','route'=>'parc_it_detail','champs'=>['designation','numero_inventaire','modele','numero_serie','categorie','etat','localisation','specifications','cpu','ram','os','domaine','disque_dur']],
   'stocks_sorties'=>['module'=>'Déchets et refonte','table'=>'public.sortie_stock','roles'=>['ROLE_ADMIN','ROLE_DG','ROLE_SAISIE_STOCK','ROLE_MAGASIN','ROLE_PDR','ROLE_LOGISTIQUE'],'titre'=>'rubrique','champs'=>['rubrique','quantite','unite','nature','emplacement_libelle','service_libelle','motif','date_sortie','bon_reference','bon_statut']],
   'reclamations'=>['module'=>'Réclamations','table'=>'public.reclamation_ticket','roles'=>\App\Service\Reclamation\GestionReclamations::ROLES,'titre'=>'numero','route'=>'reclamations_detail','champs'=>['numero','objet','categorie','priorite','statut','cree_le','modifie_le','resolu_le','cloture_le']]
  ];
 }
 private function user(): ?User {$u=$this->security->getUser();return $u instanceof User&&$u->isActive()&&!$u->isBloque()&&$this->security->isGranted('IS_AUTHENTICATED_REMEMBERED')?$u:null;}
 private function autorise(array $c): bool {if(in_array('PARC_LECTURE',$c['roles'],true))return (new \App\Service\Informatique\AccesParc($this->security))->lecture();foreach($c['roles'] as $r)if(!empty($c['direct'])?in_array($r,$this->user()?->getRoles()??[],true):$this->security->isGranted($r))return true;return false;}
 private array $tables=[];
 private function table(string $table): bool {return $this->tables[$table]??= (bool)$this->em->getConnection()->fetchOne('SELECT to_regclass(?)::text',[$table]);}
 public static function normaliser(string $texte): string {return strtr(mb_strtolower($texte),array_combine(preg_split('//u','àáâäãåçèéêëìíîïñòóôöõùúûüýÿ',-1,PREG_SPLIT_NO_EMPTY),str_split('aaaaaaceeeeiiiinooooouuuuyy')));}
 private function normaliseSql(string $expression): string {return "translate(lower($expression),'àáâäãåçèéêëìíîïñòóôöõùúûüýÿ','aaaaaaceeeeiiiinooooouuuuyy')";}
 /** Portée identique à la consultation : aucune donnée d'une réunion sans lien au compte. */
 private function portee(string $key,array &$params): string {
  $u=$this->user();if(!$u)return 'FALSE';$email=mb_strtolower(trim((string)$u->getEmail()));$uid=(string)$u->getId();
  if($key==='reunions'&&!$this->security->isGranted('ROLE_ADMIN')&&!$this->security->isGranted('ROLE_RESP_AQ')){
   $parts=[];$params['email']=$email;$params['uid']=$uid;
   if($email!==''&&$this->table('public.participant_reunion'))$parts[]="EXISTS (SELECT 1 FROM public.participant_reunion p WHERE p.reunion_id=t.id AND lower(trim(p.email))=:email)";
   if($email!==''&&$this->table('public.reunion_invitation_rubriques'))$parts[]="EXISTS (SELECT 1 FROM public.reunion_invitation_rubriques i WHERE i.reunion_id=t.id AND lower(trim(i.email))=:email)";
   if($this->table('public.citrac_alerte_interne'))$parts[]="EXISTS (SELECT 1 FROM public.citrac_alerte_interne a WHERE a.reference_id::text=t.id::text AND a.user_id=:uid AND a.code LIKE 'REU_%')";
   return $parts?'('.implode(' OR ',$parts).')':'FALSE';
  }
  if($key==='maintenance'){$a=new \App\Service\Gmao\AccesGmao($this->security);if(!$a->equipe()){$params['auteur']=$a->auteur();return 't.demandeur=:auteur';}}
  if($key==='achats'&&!$this->security->isGranted('ROLE_ADMIN')&&!$this->security->isGranted('ROLE_PDR')&&!$this->security->isGranted('ROLE_DG')){$params['auteur']=$u->getUserIdentifier();return 't.created_by=:auteur';}
  if($key==='equipements'){
   $a=new \App\Service\Stock\AccesStockPdr($this->security);if(!$a->peutVoir())return 'FALSE';
   if(!$a->voitTout()){
    foreach(['public.equipement_type','public.type_equipement','public.famille'] as $table)if(!$this->table($table))return 'FALSE';
    $params['famille_pdr']=mb_strtolower($a->familleImposee());
    return "EXISTS (SELECT 1 FROM public.equipement_type et JOIN public.type_equipement ct ON ct.id::text=to_jsonb(et)->>'categorie_id' JOIN public.famille f ON f.id::text=to_jsonb(ct)->>'code_famille_id' WHERE et.id::text=to_jsonb(t)->>'code_equipement_type_id' AND ".$this->normaliseSql("trim(f.libelle)")."=:famille_pdr)";
   }
  }
  return 'TRUE';
 }
 /** Expressions fixes : les relations de visite et de famille PDR deviennent lisibles. */
 private function valeur(array $c,string $f): string {
  if($c['table']==='public.visite'&&str_starts_with($f,'visiteur_'))return "(SELECT to_jsonb(v)->>'".substr($f,9)."' FROM public.visite_visiteur v WHERE v.id::text=to_jsonb(t)->>'visiteur_id')";
  return "to_jsonb(t)->>'$f'";
 }
 private function projection(array $c): string {return 'jsonb_build_object('.implode(',',array_map(fn($f)=>"'$f',".$this->valeur($c,$f),$c['champs'])).')';}
 private function texte(array $c): string {return "concat_ws(' ',".implode(',',array_map(fn($f)=>$this->valeur($c,$f),$c['champs'])).')';}
 private function parametres(string $sql,array $params): array {preg_match_all('/(?<!:):([a-zA-Z][a-zA-Z0-9_]*)/',$sql,$matches);return array_intersect_key($params,array_flip($matches[1]));}
 public function modules(): array {if(!$this->user())return []; $out=[];foreach(self::catalogue() as $c)if($this->autorise($c))$out[$c['module']]=$c['module'];return array_values($out);}
 private function cible(string $key,array $c,string $id,array $v=[]): string {
  if($key==='reunions'){
   if($this->security->isGranted('ROLE_ADMIN')||$this->security->isGranted('ROLE_RESP_AQ'))return $this->urls->generate('app_admin_reunions_detail',['id'=>$id]);
   $email=mb_strtolower(trim((string)$this->user()?->getEmail()));
   if($this->table('public.participant_reunion')&&$this->em->getConnection()->fetchOne('SELECT id FROM public.participant_reunion WHERE reunion_id=? AND lower(trim(email))=? LIMIT 1',[$id,$email]))return $this->urls->generate('app_mes_reunions_detail_v104',['id'=>$id]);
   if($this->table('public.citrac_alerte_interne')){$a=$this->em->getConnection()->fetchOne("SELECT id FROM public.citrac_alerte_interne WHERE reference_id::text=? AND user_id=? AND code LIKE 'REU_%' ORDER BY cree_le DESC LIMIT 1",[$id,(string)$this->user()?->getId()]);if($a)return $this->urls->generate('citrac_alerte_reunion',['id'=>$a]);}
  }
  if($key==='equipements')return $this->urls->generate('app_mouvements_operations_jour');
  if($key==='logistique')return $this->urls->generate('logistique_dossier_gestion',['id'=>$id]);
  if($key==='achats')return $this->urls->generate('da_detail_recherche_v110',['id'=>$id]);
  if($key==='palettes')return $this->urls->generate('app_stocks_emballages_consultation',['ligne'=>$id]);
  if($key==='stocks'||$key==='stocks_sorties')return $this->urls->generate('app_saisies_stock',['rubrique'=>$v['rubrique']??'','nature'=>$v['nature']??'','q'=>$v['bon_reference']??'']);
  if($key==='lots')return $this->urls->generate('production_lot',['q'=>$v['numero_lot']??'']);
  if($key==='ordres'||$key==='produits')return $this->urls->generate('stock_tracabilite_produits',['q'=>$v[$c['titre']]??'']);
  return $this->urls->generate($c['route']??'app_recherche_fiche_v109',isset($c['route'])?['id'=>$id]:['module'=>$key,'id'=>$id]);
 }
 public function rechercher(string $q,string $module=''): array {
  $q=mb_substr(trim($q),0,100);$out=['resultats'=>[],'modules'=>$this->modules(),'indisponibles'=>[],'limite'=>false];if(!$this->user()||mb_strlen($q)<2)return $out;
  $mots=array_slice(preg_split('/\s+/u',self::normaliser($q),-1,PREG_SPLIT_NO_EMPTY),0,5);
  foreach(self::catalogue() as $key=>$c){if(!$this->autorise($c)||($module!==''&&$module!==$c['module']))continue;
   try{if(!$this->table($c['table']))continue;$params=[];$where=[$this->portee($key,$params)];$texte=$this->texte($c);
    if($key==='reunions'&&$this->table('public.reunion_invitation_rubriques')){
     $all=$this->security->isGranted('ROLE_ADMIN')||$this->security->isGranted('ROLE_RESP_AQ');$params['contribution_email']=mb_strtolower(trim((string)$this->user()?->getEmail()));
     $texte="concat_ws(' ',$texte,(SELECT string_agg(i.lignes::text,' ') FROM public.reunion_invitation_rubriques i WHERE i.reunion_id=t.id AND ".($all?'TRUE':"lower(trim(i.email))=:contribution_email").'))';if($all)unset($params['contribution_email']);
    }
    foreach($mots as $n=>$mot){$where[]=$this->normaliseSql($texte)." LIKE :q$n ESCAPE '!'";$params['q'.$n]='%'.strtr($mot,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';}
    $sql='SELECT t.id::text AS id,'.$this->projection($c).' AS valeurs FROM '.$c['table'].' t WHERE '.implode(' AND ',$where).' ORDER BY lower(COALESCE(to_jsonb(t)->>\''.$c['titre'].'\',\'\')),t.id LIMIT 6';$rows=$this->em->getConnection()->fetchAllAssociative($sql,$this->parametres($sql,$params));
    if(count($rows)>5)$out['limite']=true;
    foreach(array_slice($rows,0,5) as $r){$v=is_array($r['valeurs'])?$r['valeurs']:json_decode($r['valeurs'],true,512,JSON_THROW_ON_ERROR);$titre=(string)($v[$c['titre']]??'');if($titre==='')$titre=$c['module'].' · '.substr($r['id'],0,8);$detail=[];foreach($v as $champ=>$val){if($champ===$c['titre']||$val===null||$val==='')continue;$val=is_scalar($val)?(string)$val:json_encode($val,JSON_UNESCAPED_UNICODE);$detail[]=str_replace('_',' ',$champ).' : '.mb_substr($val,0,100);if(count($detail)===3)break;}$out['resultats'][]=['module'=>$c['module'],'titre'=>$titre,'detail'=>implode(' · ',$detail),'url'=>$this->cible($key,$c,$r['id'],$v)];}
   }catch(\Throwable $e){$out['indisponibles'][]=$c['module'];$this->logger->warning('Recherche V109 : source indisponible',['source'=>$key,'exception'=>$e]);}
  }
  $out['indisponibles']=array_values(array_unique($out['indisponibles']));return $out;
 }
 public function fiche(string $key,string $id): ?array {
  $c=self::catalogue()[$key]??null;if(!$this->user()||!$c||!$this->autorise($c)||!\Symfony\Component\Uid\Uuid::isValid($id)||!$this->table($c['table']))return null;
  $params=['id'=>$id];$scope=$this->portee($key,$params);$sql='SELECT '.$this->projection($c).' AS valeurs FROM '.$c['table'].' t WHERE t.id=:id AND '.$scope;$r=$this->em->getConnection()->fetchAssociative($sql,$this->parametres($sql,$params));if(!$r)return null;
  $v=is_array($r['valeurs'])?$r['valeurs']:json_decode($r['valeurs'],true,512,JSON_THROW_ON_ERROR);foreach($v as &$val)if(is_array($val))$val=json_encode($val,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);unset($val);return ['module'=>$c['module'],'titre'=>(string)($v[$c['titre']]??$c['module']),'valeurs'=>$v,'gestion_url'=>$key==='equipements'?$this->urls->generate('app_mouvements_operations_jour'):$this->cible($key,$c,$id,$v)];
 }
}
