<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\Breakpoint;
use Devgeek\BeaconAdmin\Schema\Domain\GridPlacement;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;

/**
 * Turns responsive numbers into inline custom properties, such as "--bk-columns-lg: 3". The
 * stylesheet reads them; no class name is assembled from user data. Only integers and
 * breakpoint names reach the output.
 *
 * @internal
 */
final readonly class PlacementStyle
{
    /** @return string for a style attribute: Twig escapes it */
    public static function responsive(string $name, ResponsiveValue $value): string
    {
        $declarations = [];

        foreach ($value->values as $breakpoint => $number) {
            $suffix = Breakpoint::Default->value === $breakpoint ? '' : '-'.$breakpoint;
            $declarations[] = \sprintf('--bk-%s%s: %d', $name, $suffix, $number);
        }

        return implode('; ', $declarations);
    }

    public static function cell(GridPlacement $placement): string
    {
        return implode('; ', array_filter([
            self::responsive('span', $placement->span),
            self::responsive('start', $placement->start),
            self::responsive('order', $placement->order),
        ], static fn (string $part): bool => '' !== $part));
    }
}
