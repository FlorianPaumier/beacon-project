<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\Application;

/** @api */
interface BatchRecordStore extends RecordStore
{
    /**
     * Apply the same mandatory scope as find(). Missing keys are denied.
     *
     * @param list<string> $keys up to 100 stable keys
     *
     * @return array<array-key,object>
     */
    public function findMany(array $keys): array;
}
