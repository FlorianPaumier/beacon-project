<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\Infrastructure;

use Doctrine\ORM\QueryBuilder;

final class DoctrineBatch
{
    /**
     * @param list<string> $fields
     * @param list<string> $keys
     *
     * @return array<array-key,object>
     *
     * @throws \Throwable
     */
    public static function load(
        QueryBuilder $builder,
        string $alias,
        array $fields,
        DoctrineFields $mapping,
        array $keys
    ): array {
        if ([] === $keys) {
            return [];
        }
        if (count($keys) > 100) {
            throw new \InvalidArgumentException('Expected at most one page.');
        }

        $parameter = new DoctrineCriteria($builder, $alias, $fields)->parameter($keys);
        $builder->select($alias)
            ->andWhere($alias.'.'.$mapping->id.' IN ('.$parameter.')')
            ->setFirstResult(0)
            ->setMaxResults(count($keys));
        $records = [];
        // @mago-expect analysis:mixed-assignment
        foreach ($builder->getQuery()->toIterable() as $record) {
            if (!is_object($record)) {
                throw new \UnexpectedValueException('Expected a mapped entity.');
            }
            $records[$mapping->key($record)] = $record;
        }

        return $records;
    }
}
