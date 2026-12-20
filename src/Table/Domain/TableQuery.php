<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Table\Domain;

final readonly class TableQuery
{
    /**
     * @param list<string>                                  $searchColumns
     * @param list<string>                                  $words
     * @param array<string, string|list<string>|RangeValue> $filters
     *
     * @throws \InvalidArgumentException
     */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public int $page,
        public int $size,
        public array $searchColumns,
        public array $words,
        public array $filters,
        public ?string $sort,
        public bool $descending
    ) {
        if ($page < 1 || $page > 10_000 || $size < 1 || $size > 100) {
            throw new \InvalidArgumentException('The requested page is outside the supported bounds.');
        }
        if (
            \count($words) > 8
            || \count($searchColumns) > 100
            || \count($filters) > 100
            || !array_all($words, static fn (string $word): bool => \strlen($word) <= 400)
        ) {
            throw new \InvalidArgumentException('The query has too many search terms, searchable columns or filters.');
        }
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->size;
    }
}
