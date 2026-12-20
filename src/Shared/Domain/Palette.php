<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * Eleven shades of one color, 50 (lightest) to 950 (darkest).
 *
 * @api
 */
final readonly class Palette
{
    public const array SHADES = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];

    /**
     * @param array<int, CssColor> $shades keyed by shade
     *
     * @throws \InvalidArgumentException unless all eleven shades are there
     */
    public function __construct(
        public array $shades
    ) {
        $keys = array_keys($shades);
        sort($keys);

        if ($keys !== self::SHADES) {
            throw new \InvalidArgumentException(\sprintf('A palette needs exactly the shades %s.', implode(
                ', ',
                self::SHADES
            )));
        }
    }

    /** @throws \InvalidArgumentException on a shade that does not exist */
    public function shade(int $shade): CssColor
    {
        return $this->shades[$shade] ?? throw new \InvalidArgumentException(\sprintf('Unknown shade %d.', $shade));
    }
}
