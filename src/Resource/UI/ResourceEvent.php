<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

/** @api */
final readonly class ResourceEvent
{
    public const string BEFORE = 'beacon.resource.before';
    public const string AFTER = 'beacon.resource.after';

    public function __construct(
        public string $panel,
        public ResourceDefinition $resource,
        public string $action,
        public ?object $record
    ) {
    }
}
