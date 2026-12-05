<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\Contract\IconAlias;

/**
 * What a badge shows. Values that are closures are evaluated at render time.
 *
 * @api
 */
final readonly class BadgeDefinition
{
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public string $name,
        public ?ComponentKey $key,
        public Label|\Closure|null $label,
        public Color|\Closure $color,
        public Icon|IconAlias|\Closure|null $icon = null,
        public IconPosition|\Closure $iconPosition = IconPosition::Before,
        public bool|\Closure $hiddenLabel = false,
    ) {
    }
}
