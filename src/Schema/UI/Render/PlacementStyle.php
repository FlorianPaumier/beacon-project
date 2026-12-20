<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\Breakpoint;
use Devgeek\BeaconAdmin\Schema\Domain\ContainerBreakpoint;
use Devgeek\BeaconAdmin\Schema\Domain\GridPlacement;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Shared\Domain\Alignment;
use Devgeek\BeaconAdmin\Shared\Domain\VerticalAlignment;
use Devgeek\BeaconAdmin\Shared\Domain\Width;

/**
 * Turns responsive numbers into inline custom properties, such as "--bk-columns-lg: 3". The
 * stylesheet reads them; no class name is assembled from user data. Only integers and
 * breakpoint names reach the output.
 *
 * @internal
 */
final readonly class PlacementStyle
{
    /**
     * @return string for a style attribute: Twig escapes it
     *
     * @throws \ValueError
     */
    public static function responsive(string $name, ResponsiveValue $value): string
    {
        $declarations = [];

        foreach ($value->values as $breakpoint => $number) {
            $suffix = Breakpoint::Default->value === $breakpoint ? '' : '-'.$breakpoint;
            $declarations[] = \sprintf('--bk-%s%s: %d', $name, $suffix, $number);
        }

        foreach ($value->container as $breakpoint => $number) {
            $declarations[] = \sprintf(
                '--bk-%s-c-%s: %d',
                $name,
                ContainerBreakpoint::from($breakpoint)->suffix(),
                $number
            );
        }

        return implode('; ', $declarations);
    }

    /** Whether any breakpoint asks for more than one column. */
    public static function isMultiple(ResponsiveValue $columns): bool
    {
        return
            [] !== array_filter(
                [...$columns->values, ...$columns->container],
                static fn (int $count): bool => $count > 1
            )
        ;
    }

    /** Class modifiers from the closed alignment and width scales, each with a leading space. */
    public static function modifiers(?Alignment $alignment, ?Width $width, ?VerticalAlignment $vertical): string
    {
        return
            (null === $alignment ? '' : ' bk-align-'.$alignment->value)
            .(null === $vertical ? '' : ' bk-valign-'.$vertical->value)
            .(null === $width ? '' : ' bk-width-'.$width->value)
        ;
    }

    /** @throws \ValueError */
    public static function cell(GridPlacement $placement): string
    {
        return implode('; ', array_filter(
            [
                self::responsive('span', $placement->span),
                self::responsive('start', $placement->start),
                self::responsive('order', $placement->order),
            ],
            static fn (string $part): bool => '' !== $part
        ));
    }
}
