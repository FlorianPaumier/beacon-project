<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Table\Infrastructure;

use Devgeek\BeaconAdmin\Table\Application\Port\TableDataSource;
use Devgeek\BeaconAdmin\Table\Domain\RangeValue;
use Devgeek\BeaconAdmin\Table\Domain\TablePage;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;

/** In-memory adapter for small, already scoped data sets. */
final readonly class ArrayTableDataSource implements TableDataSource
{
    /**
     * @param array<int|string, array<string, bool|float|int|string|null>> $rows
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private array $rows
    ) {
        if (\count($rows) > 10_000) {
            throw new \InvalidArgumentException('Use a paginated source for more than 10,000 rows.');
        }
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function fetch(TableQuery $query): TablePage
    {
        $rows = array_filter(
            $this->rows,
            /** @param array<string, bool|float|int|string|null> $row */
            fn (array $row): bool => $this->matches(
                $row,
                $query
            )
        );
        $sort = $query->sort;
        if (null !== $sort) {
            uasort($rows, /**
             * @param array<string, bool|float|int|string|null> $a
             * @param array<string, bool|float|int|string|null> $b
             */ static fn (array $a, array $b): int => (
                ($query->descending ? -1 : 1) * (($a[$sort] ?? '') <=> ($b[$sort] ?? ''))
            ));
        }

        $slice = \array_slice($rows, $query->offset(), $query->size + 1, preserve_keys: true);

        return new TablePage(
            \array_slice($slice, offset: 0, length: $query->size, preserve_keys: true),
            \count($slice) > $query->size,
            count($rows)
        );
    }

    /** @param array<string, bool|float|int|string|null> $row */
    private function matches(array $row, TableQuery $query): bool
    {
        foreach ($query->filters as $key => $value) {
            $raw = $row[$key] ?? null;
            $cell = is_bool($raw) ? (string) (int) $raw : (string) $raw;
            if (
                null === $raw
                || !match (true) {
                    $value instanceof RangeValue => $value->contains($cell),
                    is_array($value) => in_array($cell, $value, strict: true),
                    default => $cell === $value
                }
            ) {
                return false;
            }
        }

        return array_all($query->words, static fn (string $word): bool => array_any(
            $query->searchColumns,
            static fn (string $key): bool => (
                mb_stripos((string) ($row[$key] ?? ''), $word, encoding: 'UTF-8') !== false
            )
        ));
    }
}
