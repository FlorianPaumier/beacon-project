<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * How one enum case is shown.
 *
 * @api
 */
final readonly class EnumCasePresentation
{
    public function __construct(
        public int|string $value,
        public Label $label,
        public ?Color $color,
        public ?Icon $icon,
        public ?Label $description,
    ) {
    }
}
