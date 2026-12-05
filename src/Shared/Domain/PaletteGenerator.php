<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * Builds a palette from one color: the hue and chroma are kept and the lightness follows a fixed curve,
 * so shade 700 reads on shade 50 and on white (see Contrast).
 *
 * @api
 */
final readonly class PaletteGenerator
{
    private const array LIGHTNESS = [
        50 => 0.975,
        100 => 0.945,
        200 => 0.895,
        300 => 0.83,
        400 => 0.74,
        500 => 0.65,
        600 => 0.55,
        700 => 0.47,
        800 => 0.395,
        900 => 0.325,
        950 => 0.235,
    ];

    /** Share of the base chroma kept at each shade. */
    private const array CHROMA = [
        50 => 0.15,
        100 => 0.3,
        200 => 0.5,
        300 => 0.75,
        400 => 0.9,
        500 => 1.0,
        600 => 1.0,
        700 => 0.9,
        800 => 0.8,
        900 => 0.65,
        950 => 0.5,
    ];

    /** @throws \InvalidArgumentException */
    public function generate(PaletteSeed $seed): Palette
    {
        if (null === $seed->base) {
            return new Palette($seed->shades);
        }

        [, $chroma, $hue] = $seed->base->toOklch();
        $shades = [];

        foreach (self::LIGHTNESS as $shade => $lightness) {
            $shades[$shade] = CssColor::fromOklch($lightness, $chroma * self::CHROMA[$shade], $hue);
        }

        return new Palette($shades);
    }
}
