<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

use Devgeek\BeaconAdmin\Panel\UI\SearchHit;
use Devgeek\BeaconAdmin\Resource\Application\VisibleRecords;
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;

/** @internal */
final readonly class ResourceSearch
{
    private const int LIMIT = 10;

    public function __construct(
        private ResourceDefinition $resource
    ) {
    }

    private function hit(object $record): SearchHit
    {
        // @mago-expect analysis:mixed-assignment
        $description = $this->resource->store->data($record)[$this->resource->descriptionKey ?? ''] ?? null;

        return new SearchHit(
            $this->resource->recordTitle($record),
            is_scalar($description) ? (string) $description : null
        );
    }

    /**
     * @return array<string,SearchHit>
     *
     * @throws \InvalidArgumentException
     * @throws \LogicException
     * @throws \UnexpectedValueException
     */
    public function search(string $term, Authorizer $access): array
    {
        $table = $this->resource->table();
        $query = $table->query($term, [], null, false, 1, self::LIMIT);
        if ([] === $query->words) {
            return [];
        }
        $query = new TableQuery(
            $query->page,
            self::LIMIT,
            $query->searchColumns,
            $query->words,
            $query->filters,
            $query->sort,
            $query->descending
        );
        $hits = [];
        $keys = array_keys($table->fetch($query)->rows);
        foreach (new VisibleRecords($this->resource->store, $access)->load($keys) as $key => $record) {
            $hits[(string) $key] = $this->hit($record);
        }

        return $hits;
    }
}
