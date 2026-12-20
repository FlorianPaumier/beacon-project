<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\Infrastructure;

use Devgeek\BeaconAdmin\Table\Domain\RangeValue;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;
use Doctrine\ORM\QueryBuilder;

/** @internal */
final readonly class DoctrineCriteria
{
    /** @param list<string> $fields */
    public function __construct(
        private QueryBuilder $builder,
        private string $alias,
        private array $fields
    ) {
    }

    /** @throws \Throwable */
    public function apply(TableQuery $query): void
    {
        foreach ($query->words as $word) {
            $terms = [];
            $pattern = '%'.strtr(mb_strtolower($word), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            foreach ($query->searchColumns as $field) {
                $terms[] = 'LOWER('.$this->column($field).') LIKE '.$this->parameter($pattern)." ESCAPE '!'";
            }
            if ([] !== $terms) {
                $this->builder->andWhere('('.implode(' OR ', $terms).')');
            }
        }
        foreach ($query->filters as $field => $filter) {
            $column = $this->column($field);
            if ($filter instanceof RangeValue) {
                if (null !== $filter->min) {
                    $this->builder->andWhere($column.' >= '.$this->parameter($filter->min));
                }
                if (null !== $filter->max) {
                    $this->builder->andWhere($column.' <= '.$this->parameter($filter->max));
                }

                continue;
            }
            $this->builder->andWhere($column.' IN ('.$this->parameter((array) $filter).')');
        }
        if (null !== $query->sort) {
            $this->builder->orderBy($this->column($query->sort), $query->descending ? 'DESC' : 'ASC');
        }
    }

    /** @throws \InvalidArgumentException */
    private function column(string $name): string
    {
        if (!in_array($name, $this->fields, strict: true)) {
            throw new \InvalidArgumentException('Unknown resource field.');
        }

        return $this->alias.'.'.$name;
    }

    /**
     * @param string|list<string> $value
     */
    public function parameter(string|array $value): string
    {
        $name = 'beacon_'.$this->builder->getParameters()->count();
        while (null !== $this->builder->getParameter($name)) {
            $name .= '_';
        }
        $this->builder->setParameter($name, $value);

        return ':'.$name;
    }
}
