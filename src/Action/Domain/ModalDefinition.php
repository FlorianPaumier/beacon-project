<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Action\Domain;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\Domain\Width;

/** @api */
final readonly class ModalDefinition
{
    /** @param list<ComponentDefinition> $components */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public array $components,
        public Label|\Closure|null $heading = null,
        public Label|\Closure|null $description = null,
        public ?\Closure $fill = null,
        public ?string $template = null,
        public ?Width $width = null,
        public bool $slideOver = false,
        public bool $readOnly = false
    ) {
    }
}
