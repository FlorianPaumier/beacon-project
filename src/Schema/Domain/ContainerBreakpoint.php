<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * A width of the grid's own container from which a value applies, mobile first. They are named
 * like the viewport breakpoints, with a leading "@": `['default' => 1, '@md' => 2]`.
 *
 * @api
 */
enum ContainerBreakpoint: string
{
    case ExtraSmall = '@xs';
    case Small = '@sm';
    case Medium = '@md';
    case Large = '@lg';
    case ExtraLarge = '@xl';
    case TwoExtraLarge = '@2xl';

    /** The name without "@", as used in custom property names. */
    public function suffix(): string
    {
        return substr($this->value, offset: 1);
    }

    /** The container width in rem from which the breakpoint applies. */
    public function minWidth(): int
    {
        return match ($this) {
            self::ExtraSmall => 20,
            self::Small => 24,
            self::Medium => 28,
            self::Large => 32,
            self::ExtraLarge => 36,
            self::TwoExtraLarge => 42,
        };
    }
}
