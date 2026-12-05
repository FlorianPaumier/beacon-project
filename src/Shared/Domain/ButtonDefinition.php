<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\Contract\IconAlias;

/**
 * What a button shows. Values that are closures are evaluated at render time.
 *
 * @api
 */
final readonly class ButtonDefinition
{
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public string $name,
        public ?ComponentKey $key,
        public Label|\Closure|null $label,
        public Color|\Closure $color,
        public Size|\Closure $size,
        public string|\Closure|null $url,
        public bool|\Closure $outlined,
        public bool|\Closure $disabled,
        public Icon|IconAlias|\Closure|null $icon = null,
        public IconPosition|\Closure $iconPosition = IconPosition::Before,
        public bool|\Closure $hiddenLabel = false,
        public Label|\Closure|null $tooltip = null,
        public Label|int|\Closure|null $badge = null,
        public Color|\Closure|null $badgeColor = null,
        public Label|\Closure|null $badgeTooltip = null,
    ) {
    }
}
