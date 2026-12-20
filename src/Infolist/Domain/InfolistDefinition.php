<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Infolist\Domain;

use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

final readonly class InfolistDefinition
{
    /**
     * @param array<array-key, mixed>|\Closure(): array<array-key, mixed> $data
     */
    public function __construct(
        public ComponentKey $key,
        public SchemaDefinition $schema,
        public array|\Closure $data,
        public ?Ability $ability,
        public ?object $record
    ) {
    }
}
