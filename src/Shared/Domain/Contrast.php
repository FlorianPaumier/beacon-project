<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * WCAG 2 contrast, with the exact sRGB formula.
 *
 * @api
 */
final readonly class Contrast
{
    /** WCAG AA for normal text. */
    public const float AA_TEXT = 4.5;

    /** WCAG AA for large text and interface components. */
    public const float AA_LARGE = 3.0;

    /** From 1 (identical) to 21 (black on white). */
    public static function ratio(CssColor $first, CssColor $second): float
    {
        $lighter = max($first->luminance(), $second->luminance());
        $darker = min($first->luminance(), $second->luminance());

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    public static function meets(CssColor $first, CssColor $second, float $minimum = self::AA_TEXT): bool
    {
        return self::ratio($first, $second) >= $minimum;
    }

    /**
     * The shade closest to $preferred that reaches the ratio against $background, or null when none does.
     * On equal distance the darker shade wins.
     *
     * @throws \InvalidArgumentException
     */
    public static function findShade(
        Palette $palette,
        CssColor $background,
        float $minimum = self::AA_TEXT,
        int $preferred = 600
    ): ?int {
        $found = null;

        foreach (Palette::SHADES as $shade) {
            if (!self::meets($palette->shade($shade), $background, $minimum)) {
                continue;
            }

            if (null === $found || abs($shade - $preferred) <= abs($found - $preferred)) {
                $found = $shade;
            }
        }

        return $found;
    }
}
