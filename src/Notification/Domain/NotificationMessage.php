<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Notification\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\Color;

/** @api */
final readonly class NotificationMessage
{
    public function __construct(
        public string $title,
        public Color $color = Color::Info,
    ) {
    }
}
