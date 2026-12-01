<?php
namespace App\Service\Stock;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;
use App\Entity\BonSortie;
use App\Entity\Services;
use Symfony\Bundle\SecurityBundle\Security;

/** Comptage en unités, indépendant des stocks kg/litres et des lots cacao. */
final class StockEmballagesService
{
    public const CATEGORIES = ['PALETTES'=>['ABIMEE'=>'Palettes abîmées','NEUVE'=>'Palettes neuves','USAGEE'=>'Palettes usagées'], 'SACHERIE'=>['BROUSSE'=>'Sacs brousse','EXPORT'=>'Sacs export','HS'=>'Sacs HS','NAVETTE'=>'Sacs navettes (ancienne catégorie)']];
    public const CATEGORIES_ACTIVES = ['PALETTES'=>['ABIMEE'=>'Palettes abîmées','NEUVE'=>'Palettes neuves','USAGEE'=>'Palettes usagées'], 'SACHERIE'=>['BROUSSE'=>'Sacs brousse','EXPORT'=>'Sacs export','HS'=>'Sacs HS']];
    public const PROPRIETAIRES_DEFAUT = ['CITRAC','IVCAO','SHAZA'];
    public function __construct(private EntityManagerInterface $em, #[Autowire('%kernel.project_dir%')] private string $projectDir, private Security $security) {}
    private function db(): \Doctrine\DBAL\Connection { return $this->em->getConnection(); }
    public function disponible(): bool { return (int)$this->db()->fetchOne("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=current_schema() AND table_name='stock_emballage_mouvement' AND column_name='bon_id'")>0; }
    public static function date(string $v): string {
        $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);
        if (!$d || $d->format('Y-m-d')!==$v || $v>date('Y-m-d')) throw new \InvalidArgumentException('La date doit être valide et ne pas être future.');
        return $v;
    }
    public static function quantite(string $v): int {
        if (!preg_match('/^(0|[1-9][0-9]{0,9})$/D',$v) || (float)$v>2147483647) throw new \InvalidArgumentException('Saisissez un nombre entier compris entre 0 et 2 147 483 647.');
        return (int)$v;
    }
    public function lignes(): array {
        return $this->db()->fetchAllAssociative("SELECT s.*, COALESCE(r.q,0) AS reserve, s.quantite-COALESCE(r.q,0) AS disponible FROM stock_emballage s LEFT JOIN (SELECT stock_id,SUM(quantite) q FROM stock_emballage_mouvement WHERE statut IN ('EN_ATTENTE','VALIDE') AND deduit=FALSE GROUP BY stock_id) r ON r.stock_id=s.id ORDER BY s.famille,s.proprietaire,s.categorie");
    }
    private function conditionsJournal(string $stock='',string $famille=''): array {
        $clauses=[];$args=[];
        if($stock!==''){$clauses[]='(m.stock_id=:stock OR m.cible_id=:stock)';$args['stock']=$stock;}
        if($famille!==''){$clauses[]='s.famille=:famille';$args['famille']=$famille;}
        return [$clauses?' WHERE '.implode(' AND ',$clauses):'',$args];
    }
    private function requeteJournal(): string {
        return 'SELECT m.*,b.reference AS numero_bon,b.statut AS statut_bon,s.famille,s.proprietaire,s.categorie,c.categorie AS cible_categorie FROM stock_emballage_mouvement m JOIN stock_emballage s ON s.id=m.stock_id LEFT JOIN stock_emballage c ON c.id=m.cible_id LEFT JOIN bon_sortie b ON b.id=m.bon_id';
    }
    public function journal(int $page,string $stock='',string $famille=''): array {
        [$where,$args]=$this->conditionsJournal($stock,$famille);
        $total=(int)$this->db()->fetchOne('SELECT COUNT(*) FROM stock_emballage_mouvement m JOIN stock_emballage s ON s.id=m.stock_id'.$where,$args);
        $page=max(1,min($page,max(1,(int)ceil($total/50))));
        $rows=$this->db()->fetchAllAssociative($this->requeteJournal().$where.' ORDER BY m.created_at DESC,m.id LIMIT 50 OFFSET '.(($page-1)*50),$args);
        return ['lignes'=>$rows,'total'=>$total,'page'=>$page,'pages'=>max(1,(int)ceil($total/50))];
    }
    /** Export complet du filtre, sans la limite de pagination écran. */
    public function journalExport(string $stock='',string $famille=''): iterable {
        [$where,$args]=$this->conditionsJournal($stock,$famille);
        yield from $this->db()->iterateAssociative($this->requeteJournal().$where.' ORDER BY m.created_at DESC,m.id',$args);
    }
    public function bon(string $id): array {
        if(!Uuid::isValid($id))throw new \InvalidArgumentException('Bon introuvable.');
        $m=$this->db()->fetchAssociative("SELECT m.*,b.reference AS numero_bon,b.statut AS statut_bon,b.cloture_at,b.cloture_par,b.poste_controle,s.famille,s.proprietaire,s.categorie FROM stock_emballage_mouvement m JOIN stock_emballage s ON s.id=m.stock_id LEFT JOIN bon_sortie b ON b.id=m.bon_id WHERE m.id=? AND m.type='SORTIE'",[$id]);
        if(!$m)throw new \InvalidArgumentException('Bon introuvable.');
        return $m;
    }
    public function attentes(): array {
        return $this->db()->fetchAllAssociative("SELECT m.*,b.reference AS numero_bon,b.statut AS statut_bon,b.cloture_at,b.cloture_par,b.poste_controle,s.famille,s.proprietaire,s.categorie FROM stock_emballage_mouvement m JOIN stock_emballage s ON s.id=m.stock_id LEFT JOIN bon_sortie b ON b.id=m.bon_id WHERE m.statut='EN_ATTENTE' ORDER BY m.created_at");
    }
    public function creer(string $famille,string $proprietaire,string $categorie,string $observation=''): string {
        $proprietaire=mb_strtoupper(trim($proprietaire));
        if(!isset(self::CATEGORIES[$famille][$categorie]) || $proprietaire==='' || mb_strlen($proprietaire)>100 || mb_strlen($observation)>500) throw new \InvalidArgumentException('Propriétaire, catégorie ou observation invalide.');
        $this->db()->executeStatement('INSERT INTO stock_emballage (id,famille,proprietaire,categorie,observation) VALUES (?,?,?,?,?) ON CONFLICT (famille,proprietaire,categorie) DO NOTHING',[(string)Uuid::v4(),$famille,$proprietaire,$categorie,$observation]);
        return (string)$this->db()->fetchOne('SELECT id FROM stock_emballage WHERE famille=? AND proprietaire=? AND categorie=?',[$famille,$proprietaire,$categorie]);
    }
    public static function normaliserProprietaire(string $nom): string {
        $nom=mb_strtoupper(trim(preg_replace('/\s+/u',' ',$nom)??''));
        if($nom===''||mb_strlen($nom)>100||preg_match('/[\x00-\x1F\x7F]/u',$nom))throw new \InvalidArgumentException('Le propriétaire doit contenir entre 1 et 100 caractères, sans caractère de contrôle.');
        return $nom;
    }
    public function proprietaires(): array {
        $noms=self::PROPRIETAIRES_DEFAUT;
        foreach($this->db()->fetchFirstColumn('SELECT DISTINCT proprietaire FROM stock_emballage') as $nom)$noms[]=self::normaliserProprietaire($nom);
        $noms=array_values(array_unique($noms));sort($noms,SORT_NATURAL|SORT_FLAG_CASE);return $noms;
    }
    /** Ajout idempotent des six lignes, sans inventer de quantité de départ. */
    public function ajouterProprietaire(string $nom): string {
        $nom=self::normaliserProprietaire($nom);
        return $this->db()->transactional(function()use($nom){
            $this->db()->executeStatement('SELECT pg_advisory_xact_lock(6767067)');
            foreach(self::CATEGORIES_ACTIVES as $famille=>$categories)foreach($categories as $categorie=>$libelle){
                if($this->chercherLigne($famille,$categorie,$nom)===null)$this->creer($famille,$nom,$categorie);
            }
            return $nom;
        });
    }
    public function initialiserProprietaires(): void {
        foreach($this->proprietaires() as $nom)$this->ajouterProprietaire($nom);
    }
    private function chercherLigne(string $famille,string $categorie,string $nom): ?string {
        $ids=$this->db()->fetchFirstColumn("SELECT id FROM stock_emballage WHERE famille=? AND categorie=? AND UPPER(REGEXP_REPLACE(BTRIM(proprietaire),'[[:space:]]+',' ','g'))=?",[$famille,$categorie,$nom]);
        if(count($ids)>1)throw new \InvalidArgumentException('Plusieurs lignes correspondent à ce propriétaire et cette catégorie. Faites vérifier les doublons avant toute opération.');
        return $ids? (string)$ids[0]:null;
    }
    public function resoudreLigne(string $famille,string $categorie,string $nom,bool $historique=false): string {
        $categories=$historique?self::CATEGORIES:self::CATEGORIES_ACTIVES;
        if(!isset($categories[$famille][$categorie]))throw new \InvalidArgumentException('La catégorie ne correspond pas au type de stock choisi. Choisissez une catégorie dans le groupe Stock Palette ou Stock Sacherie correspondant.');
        $nom=self::normaliserProprietaire($nom);$id=$this->chercherLigne($famille,$categorie,$nom);
        if($id===null)throw new \InvalidArgumentException('Cette ligne de stock n’existe pas encore. Demandez à l’administrateur d’ajouter ce propriétaire, puis de réaliser son inventaire initial.');
        return $id;
    }
    public function referentiel(): void {
        $source=json_decode(file_get_contents($this->projectDir.'/docs/stocks-emballages-source.json'),true,512,JSON_THROW_ON_ERROR);
        foreach($source['lignes'] as $l) $this->creer($l['famille'],$l['proprietaire'],$l['categorie'],$l['observation']);
    }
    public function reprendre(string $date,string $agent,string $agentId=''): array {
        self::date($date);
        return $this->db()->transactional(function()use($date,$agent,$agentId){
            $this->db()->executeStatement("SELECT pg_advisory_xact_lock(6262062)");
            $this->referentiel();$n=0;$skip=0;
            $source=json_decode(file_get_contents($this->projectDir.'/docs/stocks-emballages-source.json'),true,512,JSON_THROW_ON_ERROR);
            foreach($source['lignes'] as $l){
                if($l['quantite']===null)continue;
                $id=$this->creer($l['famille'],$l['proprietaire'],$l['categorie']);
                $row=$this->db()->fetchAssociative('SELECT quantite FROM stock_emballage WHERE id=? FOR UPDATE',[$id]);
                if($row['quantite']!==null){++$skip;continue;}
                $this->mouvement(['stock'=>$id,'type'=>'INITIALISATION','quantite'=>(string)$l['quantite'],'date'=>$date,'motif'=>'Reprise XLSX '.$l['cellule'].'. '.$l['observation'],'reference'=>$source['source'].' / '.$l['cellule'],'requete'=>'xlsx-v62-'.$l['cellule']],$agent,$agentId);
                ++$n;
            }
            return ['importe'=>$n,'ignore'=>$skip];
        });
    }
    public function mouvement(array $v,string $agent,string $agentId): void {
        $type=$v['type'];$q=self::quantite($v['quantite']);$date=self::date($v['date']);
        if(!in_array($type,['INITIALISATION','INVENTAIRE','ENTREE','SORTIE','TRANSFERT'],true))throw new \InvalidArgumentException('Opération inconnue.');
        if(!in_array($type,['INITIALISATION','INVENTAIRE'],true)&&$q===0)throw new \InvalidArgumentException('La quantité doit être supérieure à zéro.');
        $motif=trim($v['motif']);$reference=trim($v['reference']??'');$key=$v['requete'];
        if($motif===''||mb_strlen($motif)>500||mb_strlen($reference)>150||!preg_match('/^[a-zA-Z0-9-]{1,64}$/D',$key))throw new \InvalidArgumentException('Motif obligatoire (500 caractères maximum), référence 150 caractères maximum.');
        foreach(['emplacement'=>255,'demandeur'=>180,'destinataire'=>255] as $k=>$max)if(mb_strlen($v[$k]??'')>$max)throw new \InvalidArgumentException('Champ trop long : '.$k);
        $ids=[$v['stock']]; if($type==='TRANSFERT')$ids[]=$v['cible']??'';
        foreach($ids as $id)if(!Uuid::isValid($id))throw new \InvalidArgumentException('Choisissez une ligne de stock valide.');
        sort($ids);
        $this->db()->transactional(function()use($v,$type,$q,$date,$motif,$reference,$key,$agent,$agentId,$ids){
            $locked=[];
            foreach(array_unique($ids) as $id){$r=$this->db()->fetchAssociative('SELECT * FROM stock_emballage WHERE id=? FOR UPDATE',[$id]);if(!$r)throw new \InvalidArgumentException('Ligne de stock introuvable.');$locked[$id]=$r;}
            if($this->db()->fetchOne('SELECT id FROM stock_emballage_mouvement WHERE requete=?',[$key]))return;
            $s=$locked[$v['stock']];$avant=$s['quantite']===null?null:(int)$s['quantite'];
            if(in_array($type,['ENTREE','SORTIE'],true)&&!isset(self::CATEGORIES_ACTIVES[$s['famille']][$s['categorie']]))throw new \InvalidArgumentException('Cette ancienne catégorie n’est plus proposée pour les nouvelles entrées et sorties. Son stock et son historique restent consultables.');
            if($type==='INITIALISATION'&&$avant!==null)throw new \InvalidArgumentException('Cette ligne est déjà inventoriée. Utilisez un inventaire correctif.');
            if($type!=='INITIALISATION'&&$avant===null)throw new \InvalidArgumentException('Initialisez cette ligne avant les mouvements.');
            if($s['date_inventaire']!==null&&$date<$s['date_inventaire'])throw new \InvalidArgumentException('La date ne peut pas précéder le dernier inventaire.');
            // Un inventaire est une photographie, jamais une remise à zéro rétroactive.
            if(in_array($type,['INITIALISATION','INVENTAIRE'],true)){
                $latest=$this->db()->fetchOne("SELECT MAX(date_operation) FROM stock_emballage_mouvement WHERE (stock_id=? OR cible_id=?) AND statut NOT IN ('ANNULE')",[$v['stock'],$v['stock']]);
                if($latest&&$date<$latest)throw new \InvalidArgumentException('Cet inventaire précède des mouvements enregistrés. Rapprochez la date et les quantités.');
            }
            $reserve=(int)$this->db()->fetchOne("SELECT COALESCE(SUM(quantite),0) FROM stock_emballage_mouvement WHERE stock_id=? AND statut IN ('EN_ATTENTE','VALIDE') AND deduit=FALSE",[$v['stock']]);
            $apres=$avant;$statut='APPLIQUE';
            if(in_array($type,['INITIALISATION','INVENTAIRE'],true)){$apres=$q;if($q<$reserve)throw new \InvalidArgumentException('Le comptage est inférieur aux sorties réservées : validez ou annulez les demandes.');}
            if($type==='ENTREE'){$apres=$avant+$q;if($apres>2147483647)throw new \InvalidArgumentException('Solde maximal dépassé.');}
            if(in_array($type,['SORTIE','TRANSFERT'],true)&&$q>$avant-$reserve)throw new \InvalidArgumentException('Stock disponible insuffisant ('.($avant-$reserve).' unités).');
            if($type==='SORTIE'){$statut='EN_ATTENTE';$apres=$avant-$q;}
            if($type==='TRANSFERT'){
                $c=$locked[$v['cible']];
                if($v['stock']===$v['cible']||$c['famille']!==$s['famille']||$c['proprietaire']!==$s['proprietaire'])throw new \InvalidArgumentException('Le changement d’état doit rester dans la même famille et chez le même propriétaire, vers une autre catégorie.');
                if($c['quantite']===null)throw new \InvalidArgumentException('Initialisez la catégorie de destination, même à zéro, après comptage.');
                $latest=$this->db()->fetchOne('SELECT MAX(date_operation) FROM stock_emballage_mouvement WHERE stock_id=? OR cible_id=?',[$v['cible'],$v['cible']]);
                if($c['date_inventaire']>$date || ($latest&&$date<$latest))throw new \InvalidArgumentException('La date précède les dernières opérations de la destination.');
                $new=(int)$c['quantite']+$q;if($new>2147483647)throw new \InvalidArgumentException('Solde maximal dépassé.');
                $this->db()->update('stock_emballage',['quantite'=>$new],['id'=>$v['cible']]);$apres=$avant-$q;
            }
            $update=['quantite'=>$apres];if(in_array($type,['INITIALISATION','INVENTAIRE'],true))$update['date_inventaire']=$date;
            $this->db()->update('stock_emballage',$update,['id'=>$v['stock']]);
            $mouvementId=(string)Uuid::v4();
            $this->db()->insert('stock_emballage_mouvement',['id'=>$mouvementId,'stock_id'=>$v['stock'],'cible_id'=>$type==='TRANSFERT'?$v['cible']:null,'type'=>$type,'quantite'=>$q,'avant'=>$avant,'apres'=>$apres,'date_operation'=>$date,'motif'=>$motif,'reference'=>$reference,'agent'=>mb_substr($agent,0,180),'agent_id'=>$agentId,'statut'=>$statut,'requete'=>$key,'deduit'=>$type==='SORTIE'?1:0,'emplacement'=>trim($v['emplacement']??'')]);
            if($type==='SORTIE')$this->rattacherBon($mouvementId,$v);
        });
    }
    /** BonSortie est la seule source du workflow DG/guérite. */
    public function rattacherBon(string $id,array $v=[]): void {
        $m=$this->bon($id);if($m['bon_id'])return;
        // V62 en attente : convertir la réservation en sortie comptable PDR, une seule fois.
        $deduit=in_array($m['deduit'],[true,1,'1','t','true'],true);
        if($m['statut']==='EN_ATTENTE'&&!$deduit){
            $stock=$this->db()->fetchAssociative('SELECT * FROM stock_emballage WHERE id=? FOR UPDATE',[$m['stock_id']]);
            $avant=(int)$stock['quantite'];$apres=$avant-(int)$m['quantite'];
            if($stock['quantite']===null||$apres<0)throw new \InvalidArgumentException('Migration bloquée : quantité insuffisante pour une demande V62.');
            $this->db()->update('stock_emballage',['quantite'=>$apres],['id'=>$m['stock_id']]);
            $this->db()->update('stock_emballage_mouvement',['avant'=>$avant,'apres'=>$apres,'deduit'=>1],['id'=>$id]);
            $m['avant']=$avant;$m['apres']=$apres;
        }
        $service=null;
        if($v){
            $sid=$v['service']??'';
            if(!Uuid::isValid($sid))throw new \InvalidArgumentException('Le service demandeur est obligatoire pour une sortie.');
            $service=$this->em->find(Services::class,Uuid::fromString($sid));
            if(!$service)throw new \InvalidArgumentException('Service introuvable.');
        }
        $demandeur=trim($v['demandeur']??$m['agent']);$dest=trim($v['destinataire']??'Non renseigné (reprise V62)');$lieu=trim($v['emplacement']??'');
        if($demandeur===''||$dest===''||mb_strlen($demandeur)>180||mb_strlen($dest)>255||mb_strlen($lieu)>255)throw new \InvalidArgumentException('Demandeur et destinataire obligatoires ; vérifiez les longueurs.');
        $bon=new BonSortie();$ref='BS-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(6)));
        $apres=$m['apres']??'';
        $mention=$m['motif'].' | Destinataire : '.$dest.($lieu!==''?' | Emplacement : '.$lieu:'').($m['reference']!==''?' | Réf. : '.$m['reference']:'');
        $bon->setReference($ref)->setToken(bin2hex(random_bytes(32)))->setStatut($m['statut'])
            ->setService($service?$service->getLibelle():'Stock emballages — reprise V62')->setDemandeur($demandeur)->setEtabliPar($m['agent'])->setCreatedBy($m['agent'])->setCreatedAt(new \DateTimeImmutable($m['created_at']))
            ->setLignes([['code'=>$m['famille'].'-'.$m['categorie'],'designation'=>self::CATEGORIES[$m['famille']][$m['categorie']].' / '.$m['proprietaire'],'qte'=>(string)$m['quantite'],'stock_avant'=>(string)($m['avant']??''),'stock_apres'=>$apres=== ''?'':(string)$apres,'mention'=>$mention]]);
        if($service)$bon->setCodeService($service);
        if($m['signature_date'])$bon->setSigneAt(new \DateTimeImmutable($m['signature_date']))->setSignePar($m['signature_agent']);
        if($m['statut']==='ANNULE')$bon->setRefusAt(new \DateTimeImmutable($m['signature_date']??$m['created_at']))->setRefusPar($m['signature_agent']??$m['agent'])->setRefusMotif($m['signature_motif']??'Annulation V62');
        $this->em->persist($bon);$this->em->flush();
        $this->db()->update('stock_emballage_mouvement',['bon_id'=>(string)$bon->getId(),'service_libelle'=>$bon->getService(),'demandeur'=>$demandeur,'destinataire'=>$dest,'emplacement'=>$lieu],['id'=>$id]);
    }
    public function bonsValides(): array {
        return $this->db()->fetchAllAssociative("SELECT m.*,b.reference AS numero_bon,s.famille,s.proprietaire,s.categorie FROM stock_emballage_mouvement m JOIN stock_emballage s ON s.id=m.stock_id JOIN bon_sortie b ON b.id=m.bon_id WHERE b.statut='VALIDE' ORDER BY b.signe_at DESC");
    }
    public function signer(string $id,bool $valider,string $agent,string $agentId,string $motif): void {
        if(trim($motif)===''||mb_strlen($motif)>500)throw new \InvalidArgumentException('Décision motivée obligatoire, 500 caractères maximum.');
        $m=$this->bon($id);$bon=$this->em->find(BonSortie::class,$m['bon_id']);
        if(!$bon)throw new \InvalidArgumentException('Bon PDR non rattaché : appliquez la mise à jour V63.');
        $this->em->refresh($bon);
        if($bon->getStatut()!=='EN_ATTENTE')throw new \InvalidArgumentException('Demande déjà traitée.');
        $this->db()->transactional(function()use($id,$bon,$valider,$agent,$motif){
            $bon->setStatut($valider?'VALIDE':'ANNULE');
            if($valider)$bon->setSigneAt(new \DateTimeImmutable())->setSignePar($agent);
            else $bon->setRefusAt(new \DateTimeImmutable())->setRefusPar($agent)->setRefusMotif(mb_substr($motif,0,255));
            $this->em->flush();
            $this->db()->update('stock_emballage_mouvement',['signature_motif'=>$motif],['id'=>$id]);
        });
    }
    /** Appelé après UPDATE ORM, à l'intérieur de la transaction du flush. Pas de flush récursif. */
    public function synchroniserBon(BonSortie $bon,string $ancienStatut): void {
        if(!$this->disponible())return;
        $m=$this->db()->fetchAssociative('SELECT * FROM stock_emballage_mouvement WHERE bon_id=?',[(string)$bon->getId()]);if(!$m)return;
        $target=$bon->getStatut();
        $role=$target==='VALIDE'?'ROLE_DG':($target==='CLOTURE'?'ROLE_VIGIL':null);
        $autorise=$this->security->isGranted('ROLE_ADMIN')||($role!==null&&$this->security->isGranted($role))||($target==='ANNULE'&&($this->security->isGranted('ROLE_DG')||$this->security->isGranted('ROLE_VIGIL')));
        if(!$autorise)throw new \Symfony\Component\Security\Core\Exception\AccessDeniedException('Action sur ce bon réservée à la DG ou au vigil habilité.');
        $s=$this->db()->fetchAssociative('SELECT * FROM stock_emballage WHERE id=? FOR UPDATE',[$m['stock_id']]);
        $m=$this->db()->fetchAssociative('SELECT * FROM stock_emballage_mouvement WHERE id=? FOR UPDATE',[$m['id']]);
        if($m['statut']!==$ancienStatut)throw new \InvalidArgumentException('Ce bon a été modifié par un autre agent. Rechargez sa fiche.');
        $transitions=['EN_ATTENTE'=>['VALIDE','ANNULE'],'VALIDE'=>['CLOTURE','ANNULE'],'CLOTURE'=>[],'ANNULE'=>[]];
        if(!in_array($target,$transitions[$m['statut']]??[],true))throw new \InvalidArgumentException('Transition de bon interdite ou état déjà modifié.');
        $deduit=in_array($m['deduit'],[true,1,'1','t','true'],true);$update=['statut'=>$target];
        if($target==='CLOTURE'&&!$deduit){
            $q=(int)$m['quantite'];$before=(int)$s['quantite'];if($s['quantite']===null||$q>$before)throw new \InvalidArgumentException('Stock physique insuffisant : clôture bloquée.');
            $this->db()->update('stock_emballage',['quantite'=>$before-$q],['id'=>$m['stock_id']]);
            $update+=['avant'=>$before,'apres'=>$before-$q,'deduit'=>1];
        }
        if($target==='ANNULE'&&$deduit){
            $q=(int)$s['quantite']+(int)$m['quantite'];if($q>2147483647)throw new \InvalidArgumentException('Solde maximal dépassé.');
            $this->db()->update('stock_emballage',['quantite'=>$q],['id'=>$m['stock_id']]);$update+=['apres'=>$q,'deduit'=>0];
        }
        if($target==='VALIDE')$update+=['signature_agent'=>$bon->getSignePar(),'signature_date'=>$bon->getSigneAt()?->format('Y-m-d H:i:s'),'signature_motif'=>$m['signature_motif']?:'Validation depuis le circuit PDR'];
        if($target==='ANNULE')$update+=['signature_agent'=>$bon->getRefusPar(),'signature_date'=>$bon->getRefusAt()?->format('Y-m-d H:i:s'),'signature_motif'=>$bon->getRefusMotif()];
        $this->db()->update('stock_emballage_mouvement',$update,['id'=>$m['id']]);
    }
}
