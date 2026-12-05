<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\Color;

/** @api */
enum CalloutStatus: string
{
    case Info = 'info';
    case Success = 'success';
    case Warning = 'warning';
    case Danger = 'danger';

    public function color(): Color
    {
        return match ($this) {
            self::Info => Color::Info,
            self::Success => Color::Success,
            self::Warning => Color::Warning,
            self::Danger => Color::Danger,
        };
    }
}
