<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Transfer\Infrastructure;

use Devgeek\BeaconAdmin\Table\Domain\TableQuery;

/** @api */
final readonly class ExportSelection
{
    /**
     * @param list<string>      $allowed
     * @param list<string>      $columns
     * @param list<string>|null $keys
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        array $allowed,
        public array $columns,
        private TableQuery $query,
        private ?array $keys = null
    ) {
        if (
            [] === $columns
            || [] !== array_diff($columns, $allowed)
            || count(array_unique($columns)) !== count($columns)
            || count($keys ?? []) > 1000
        ) {
            throw new \InvalidArgumentException('Invalid export selection.');
        }
    }

    public function isEmpty(): bool
    {
        return [] === $this->keys;
    }

    /** @throws \InvalidArgumentException */
    public function page(int $page): TableQuery
    {
        $q = $this->query;

        return new TableQuery($page, 100, $q->searchColumns, $q->words, $q->filters, $q->sort, $q->descending);
    }

    /**
     * @param array<string,scalar|null> $row
     *
     * @return array<string,scalar|null>|null
     */
    public function project(string $key, array $row): ?array
    {
        if (null !== $this->keys && !in_array($key, $this->keys, strict: true)) {
            return null;
        }
        $cells = [];
        foreach ($this->columns as $name) {
            $cells[$name] = $row[$name] ?? null;
        }

        return $cells;
    }
}
