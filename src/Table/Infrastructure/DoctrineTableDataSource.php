<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Table\Infrastructure;

use Devgeek\BeaconAdmin\Table\Application\Port\TableDataSource;
use Devgeek\BeaconAdmin\Table\Domain\RangeValue;
use Devgeek\BeaconAdmin\Table\Domain\TablePage;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;
use Doctrine\DBAL\Query\QueryBuilder;

/** Reuses a host's scoped SELECT. Column expressions come exclusively from server configuration. */
// @mago-expect lint:cyclomatic-complexity,kan-defect
final readonly class DoctrineTableDataSource implements TableDataSource
{
    /** @param array<string, string> $columns Cell or filter key to trusted SQL column expression. */
    public function __construct(
        private QueryBuilder $scoped,
        private string $identifier,
        private string $identifierAlias,
        private array $columns
    ) {
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \UnexpectedValueException
     * @throws \InvalidArgumentException
     */
    #[\Override]
    public function fetch(TableQuery $query): TablePage
    {
        $builder = clone $this->scoped;
        $this->applyFilters($builder, $query);
        foreach ($query->words as $word) {
            $alternatives = [];
            $term = '%'.strtr(mb_strtolower($word, encoding: 'UTF-8'), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            foreach ($query->searchColumns as $key) {
                $column = $this->column($key);
                $parameter = $builder->createNamedParameter($term);
                $alternatives[] = "LOWER({$column}) LIKE {$parameter} ESCAPE '!'";
            }
            if ([] !== $alternatives) {
                $builder->andWhere($builder->expr()->or(...$alternatives));
            }
        }
        if (null !== $query->sort) {
            $builder->orderBy($this->column($query->sort), $query->descending ? 'DESC' : 'ASC');
        }
        $builder->addOrderBy($this->identifier, 'ASC')
            ->setFirstResult($query->offset())
            ->setMaxResults($query->size + 1);

        $result = $builder->executeQuery();
        $rows = [];
        foreach ($result->iterateAssociative() as $row) {
            if (\count($rows) === $query->size) {
                return new TablePage($rows, hasMore: true);
            }

            // @mago-expect analysis:mixed-assignment
            $key = $row[$this->identifierAlias] ?? null;
            if ((!\is_string($key) && !\is_int($key)) || '' === $key || array_key_exists($key, $rows)) {
                throw new \UnexpectedValueException('A table query must return unique stable record keys.');
            }
            unset($row[$this->identifierAlias]);

            $cells = [];
            // @mago-expect analysis:mixed-assignment
            foreach ($row as $column => $value) {
                if (null !== $value && !\is_scalar($value)) {
                    throw new \UnexpectedValueException('Table source rows must contain scalar cell values.');
                }
                $cells[$column] = $value;
            }
            $rows[$key] = $cells;
        }

        return new TablePage($rows);
    }

    /** @throws \InvalidArgumentException */
    private function applyFilters(QueryBuilder $builder, TableQuery $query): void
    {
        foreach ($query->filters as $key => $value) {
            $column = $this->column($key);
            if ($value instanceof RangeValue) {
                if (null !== $value->min) {
                    $builder->andWhere($column.' >= '.$builder->createNamedParameter($value->min));
                }
                if (null !== $value->max) {
                    $builder->andWhere($column.' <= '.$builder->createNamedParameter($value->max));
                }
                continue;
            }
            $values = is_array($value) ? $value : [$value];
            $parameters = array_map($builder->createNamedParameter(...), $values);
            $builder->andWhere($column.' IN ('.implode(', ', $parameters).')');
        }
    }

    /** @throws \InvalidArgumentException */
    private function column(string $key): string
    {
        return $this->columns[$key] ?? throw new \InvalidArgumentException('Unmapped table query column.');
    }
}
