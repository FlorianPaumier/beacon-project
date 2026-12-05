<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * A viewport width from which a value applies, mobile first. `Default` applies everywhere.
 *
 * @api
 */
enum Breakpoint: string
{
    case Default = 'default';
    case Small = 'sm';
    case Medium = 'md';
    case Large = 'lg';
    case ExtraLarge = 'xl';
    case TwoExtraLarge = '2xl';

    /** The viewport width in pixels from which the breakpoint applies. */
    public function minWidth(): int
    {
        return match ($this) {
            self::Default => 0,
            self::Small => 640,
            self::Medium => 768,
            self::Large => 1024,
            self::ExtraLarge => 1280,
            self::TwoExtraLarge => 1536,
        };
    }
}
