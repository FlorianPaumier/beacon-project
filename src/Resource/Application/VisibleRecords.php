<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\Application;

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;

/** @internal */
final readonly class VisibleRecords
{
    public function __construct(
        private RecordStore $store,
        private Authorizer $access
    ) {
    }

    /**
     * @param list<array-key> $keys
     *
     * @return array<array-key,object>
     *
     * @throws \InvalidArgumentException
     */
    public function load(array $keys): array
    {
        if (count($keys) > 100) {
            throw new \InvalidArgumentException('Expected at most one page.');
        }
        $batch = $this->store instanceof BatchRecordStore
            ? $this->store->findMany(array_map(strval(...), $keys))
            : null;
        $visible = [];
        foreach ($keys as $key) {
            $record = null === $batch ? $this->store->find((string) $key) : $batch[$key] ?? null;
            if (null !== $record && $this->access->can(RecordAbility::View, $record)) {
                $visible[$key] = $record;
            }
        }

        return $visible;
    }
}
