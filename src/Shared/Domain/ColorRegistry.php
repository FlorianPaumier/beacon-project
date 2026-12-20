<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * The palettes of an application: the defaults, replaced or extended by the configured ones.
 * Built once; it never changes.
 *
 * @api
 */
final readonly class ColorRegistry
{
    /** Name to the color the default palette is generated from. */
    private const array DEFAULTS = [
        'primary' => '#f59e0b',
        'gray' => '#71717a',
        'info' => '#3b82f6',
        'success' => '#22c55e',
        'warning' => '#f59e0b',
        'danger' => '#ef4444',
    ];

    /** @param array<string, Palette> $palettes */
    private function __construct(
        private array $palettes
    ) {
    }

    /**
     * @param array<string, string|array<array-key, string>> $configured name to one color, or to all eleven shades
     *
     * @throws \InvalidArgumentException on a bad name or color
     */
    public static function create(array $configured = []): self
    {
        $generator = new PaletteGenerator();
        $palettes = [];

        foreach (self::DEFAULTS as $name => $color) {
            $palettes[$name] = $generator->generate(PaletteSeed::fromColor($color));
        }

        foreach ($configured as $name => $value) {
            // The name ends up in a CSS selector and a variable name.
            if (1 !== preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*\z/', $name)) {
                throw new \InvalidArgumentException(\sprintf(
                    'Invalid color name "%s": use lowercase letters, digits and "-".',
                    $name
                ));
            }

            try {
                $palettes[$name] = $generator->generate(PaletteSeed::from($value));
            } catch (\InvalidArgumentException $exception) {
                throw new \InvalidArgumentException(
                    \sprintf('Color "%s": %s', $name, $exception->getMessage()),
                    previous: $exception
                );
            }
        }

        return new self($palettes);
    }

    public function has(string $name): bool
    {
        return null !== ($this->palettes[$name] ?? null);
    }

    /** @throws \InvalidArgumentException */
    public function palette(string $name): Palette
    {
        return $this->palettes[$name] ?? throw new \InvalidArgumentException(\sprintf('Unknown color "%s".', $name));
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_map(strval(...), array_keys($this->palettes));
    }
}
