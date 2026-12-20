<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\Application;

use Devgeek\BeaconAdmin\Table\Application\Port\TableDataSource;

/** Scope fetch, find and writes to the current user and tenant. */
/** @api */
interface RecordStore extends TableDataSource
{
    public function find(string $key): ?object;

    public function title(object $record): string;

    /** @return array<string,mixed> */
    public function data(object $record): array;

    /** @param array<string,mixed> $data */
    public function save(?object $record, array $data): void;

    public function delete(object $record): void;
}
