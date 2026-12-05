<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\ColorRegistry;
use Devgeek\BeaconAdmin\Shared\Domain\Palette;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** @api */
class ColorExtension extends AbstractExtension
{
    public function __construct(
        private readonly ColorRegistry $colors,
    ) {
    }

    /** @return list<TwigFunction> */
    #[\Override]
    public function getFunctions(): array
    {
        return [
            // Safe: names are checked identifiers and values are printed as hex.
            new TwigFunction('bk_palette_css', $this->css(...), ['is_safe' => ['html']]),
            new TwigFunction('bk_color_class', $this->hookClass(...)),
        ];
    }

    /**
     * The palette variables `--bk-{name}-{shade}` on :root, and for each color the rule that maps them to the
     * local variables `--bk-color-{shade}`. A color that is not built in also sets `--c`, the accent of a component.
     *
     * @throws \InvalidArgumentException
     */
    public function css(): string
    {
        $builtIn = array_map(static fn (Color $color): string => $color->value, Color::cases());
        $root = '';
        $rules = '';

        foreach ($this->colors->names() as $name) {
            $palette = $this->colors->palette($name);
            $mapping = \in_array($name, $builtIn, strict: true) ? '' : \sprintf('--c:var(--bk-%s-600);', $name);

            foreach (Palette::SHADES as $shade) {
                $root .= \sprintf('--bk-%s-%d:%s;', $name, $shade, $palette->shade($shade)->toHex());
                $mapping .= \sprintf('--bk-color-%d:var(--bk-%s-%d);', $shade, $name, $shade);
            }

            $rules .= \sprintf('.bk-color-%s{%s}', $name, $mapping);
        }

        return ':root{'.$root.'}'.$rules;
    }

    /** The hook class of a color. An unknown name gives gray. */
    public function hookClass(Color|string $color): string
    {
        $name = $color instanceof Color ? $color->value : $color;

        return 'bk-color-'.($this->colors->has($name) ? $name : Color::Gray->value);
    }
}
