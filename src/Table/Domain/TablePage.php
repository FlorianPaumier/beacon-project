<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Table\Domain;

final readonly class TablePage
{
    /**
     * @param array<int|string, array<string, bool|float|int|string|null>> $rows stable record key to scalar cells
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public array $rows,
        public bool $hasMore = false,
        public ?int $total = null
    ) {
        if (null !== $total && $total < count($rows)) {
            throw new \InvalidArgumentException('A table total cannot be smaller than the returned page.');
        }
        if (\count($rows) > 100) {
            throw new \InvalidArgumentException('A table page can contain at most 100 rows.');
        }
    }
}
