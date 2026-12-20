<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Application\Port;

/** @api */
interface PreferenceStore
{
    /** @return array<array-key,mixed> */
    public function read(string $key): array;

    /** @param array<array-key,mixed> $values */
    public function write(string $key, array $values): void;
}
