<?php
namespace App\Service\References;

use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/** Vérifie les FK physiques, y compris CASCADE/SET NULL et tables hors ORM. */
final class SuppressionReference
{
    public function __construct(private EntityManagerInterface $em, private LoggerInterface $logger) {}

    public function supprimer(object $objet, string $auteur): void
    {
        $meta=$this->em->getClassMetadata($objet::class);
        if (count($meta->getIdentifierFieldNames())!==1) throw new \DomainException('Suppression non prise en charge pour une clé composée.');
        $db=$this->em->getConnection();
        if (!($db->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform)) throw new \DomainException('Ce contrôle de dépendances nécessite PostgreSQL.');
        $table=trim($meta->getTableName(),'`"'); $schema=$meta->getSchemaName();
        $qualified=($schema ? $db->quoteIdentifier($schema).'.' : '').$db->quoteIdentifier($table);
        $idField=$meta->getSingleIdentifierFieldName(); $idColumn=$meta->getColumnName($idField);
        $id=(string)$meta->getFieldValue($objet,$idField);
        $db->beginTransaction();
        try {
            $row=$db->fetchAssociative('SELECT * FROM '.$qualified.' WHERE '.$db->quoteIdentifier($idColumn).' = ? FOR UPDATE',[$id]);
            if (!$row) throw new \DomainException('Cette référence a déjà été supprimée.');
            $fks=$db->fetchAllAssociative(<<<'SQL'
SELECT c.oid, n.nspname AS schema_source, t.relname AS table_source,
       a.attname AS colonne_source, b.attname AS colonne_cible, k.ord
FROM pg_constraint c
JOIN pg_class t ON t.oid=c.conrelid JOIN pg_namespace n ON n.oid=t.relnamespace
CROSS JOIN LATERAL unnest(c.conkey,c.confkey) WITH ORDINALITY AS k(src,dst,ord)
JOIN pg_attribute a ON a.attrelid=c.conrelid AND a.attnum=k.src
JOIN pg_attribute b ON b.attrelid=c.confrelid AND b.attnum=k.dst
WHERE c.contype='f' AND c.confrelid=to_regclass(?) ORDER BY c.oid,k.ord
SQL,[$qualified]);
            $groupes=[]; foreach ($fks as $fk) $groupes[$fk['oid']][]=$fk;
            foreach ($groupes as $colonnes) {
                $conditions=[]; $params=[];
                foreach ($colonnes as $fk) { $conditions[]=$db->quoteIdentifier($fk['colonne_source']).' = ?'; $params[]=$row[$fk['colonne_cible']]; }
                $fk=$colonnes[0]; $source=$db->quoteIdentifier($fk['schema_source']).'.'.$db->quoteIdentifier($fk['table_source']);
                if ($db->fetchOne('SELECT 1 FROM '.$source.' WHERE '.implode(' AND ',$conditions).' LIMIT 1',$params)) throw new \DomainException('Suppression refusée : référence utilisée dans '.$fk['schema_source'].'.'.$fk['table_source'].'. Conservez-la ou corrigez son utilisation.');
            }
            // Complément pour les associations ORM sans clé étrangère physique.
            foreach($this->em->getMetadataFactory()->getAllMetadata() as $sourceMeta){
                $sourceTable=($sourceMeta->getSchemaName() ? $db->quoteIdentifier($sourceMeta->getSchemaName()).'.' : '').$db->quoteIdentifier(trim($sourceMeta->getTableName(),'`"'));
                if(!$db->fetchOne('SELECT to_regclass(?)',[$sourceTable]))continue;
                foreach($sourceMeta->getAssociationNames() as $association){
                    if($sourceMeta->getAssociationTargetClass($association)!==$meta->getName()||$sourceMeta->isAssociationInverseSide($association))continue;
                    $sourceId=$sourceMeta->getIdentifierFieldNames()[0];
                    $nombre=$this->em->getRepository($sourceMeta->getName())->createQueryBuilder('source')->select('COUNT(source.'.$sourceId.')')->innerJoin('source.'.$association,'cible')->where('cible.'.$idField.'=:id')->setParameter('id',$meta->getFieldValue($objet,$idField))->getQuery()->getSingleScalarResult();
                    if($nombre)throw new \DomainException('Suppression refusée : référence utilisée par '.$sourceMeta->getName().' ('.$association.').');
                }
            }
            // DELETE direct pour ne jamais déclencher une cascade ORM ; les FK restent actives.
            $db->executeStatement('DELETE FROM '.$qualified.' WHERE '.$db->quoteIdentifier($idColumn).' = ?',[$id]);
            $db->commit();
        } catch (\Throwable $e) { if ($db->isTransactionActive()) $db->rollBack(); throw $e; }
        $this->em->detach($objet);
        $this->logger->notice('Référence supprimée par administrateur',['table'=>$qualified,'id'=>$id,'auteur'=>$auteur]);
    }
}
