<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Action\Application;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;

/** @api */
final readonly class ModalFormRequest
{
    /**
     * @param list<ComponentDefinition> $components
     * @param array<string, mixed>      $initialData
     */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public string $key,
        public array $components,
        public array $initialData = [],
        public ?object $record = null,
        public bool $readOnly = false,
        public ?string $template = null
    ) {
    }
}
