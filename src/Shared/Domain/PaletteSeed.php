<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * What a palette is built from: one color, or all eleven shades.
 *
 * @api
 */
final readonly class PaletteSeed
{
    /** @param array<int, CssColor> $shades */
    private function __construct(
        public ?CssColor $base,
        public array $shades = [],
    ) {
    }

    /** @throws \InvalidArgumentException */
    public static function fromColor(string $color): self
    {
        return new self(CssColor::parse($color));
    }

    /**
     * @param array<array-key, string> $shades shade to color, all eleven
     *
     * @throws \InvalidArgumentException
     */
    public static function fromShades(array $shades): self
    {
        $parsed = [];

        foreach ($shades as $shade => $color) {
            $parsed[(int) $shade] = CssColor::parse($color);
        }

        // Fails unless every shade is there.
        new Palette($parsed);

        return new self(null, $parsed);
    }

    /**
     * @param string|array<array-key, string> $value
     *
     * @throws \InvalidArgumentException
     */
    public static function from(string|array $value): self
    {
        return \is_string($value) ? self::fromColor($value) : self::fromShades($value);
    }
}
