<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\Contract\HasColor;
use Devgeek\BeaconAdmin\Shared\Domain\Contract\HasDescription;
use Devgeek\BeaconAdmin\Shared\Domain\Contract\HasIcon;
use Devgeek\BeaconAdmin\Shared\Domain\Contract\HasLabel;

/**
 * Turns a backed enum into what a component shows: value, label, color, icon and description.
 * A case without a label gets its humanised name. Nothing is read from anywhere but the enum.
 *
 * @api
 */
final readonly class EnumPresentation
{
    /** @throws \InvalidArgumentException on an invalid icon name */
    public static function of(\BackedEnum $case): EnumCasePresentation
    {
        $label = $case instanceof HasLabel ? $case->getLabel() : null;
        $color = $case instanceof HasColor ? $case->getColor() : null;
        $icon = $case instanceof HasIcon ? $case->getIcon() : null;
        $description = $case instanceof HasDescription ? $case->getDescription() : null;

        return new EnumCasePresentation(
            value: $case->value,
            label: self::text($label) ?? Label::literal(Humanizer::humanize($case->name)),
            color: \is_string($color) ? (Color::tryFrom($color) ?? Color::Gray) : $color,
            icon: null === $icon ? null : Icon::from($icon),
            description: self::text($description),
        );
    }

    /**
     * @param class-string<\BackedEnum> $enum
     *
     * @return list<EnumCasePresentation>
     *
     * @throws \InvalidArgumentException
     */
    public static function cases(string $enum): array
    {
        // @mago-expect analysis:possibly-static-access-on-interface
        return array_map(self::of(...), $enum::cases());
    }

    /**
     * The choices of a select: value to label.
     *
     * @param class-string<\BackedEnum> $enum
     *
     * @return array<int|string, Label>
     *
     * @throws \InvalidArgumentException
     */
    public static function options(string $enum): array
    {
        $options = [];

        foreach (self::cases($enum) as $case) {
            $options[$case->value] = $case->label;
        }

        return $options;
    }

    private static function text(Label|string|null $text): ?Label
    {
        return \is_string($text) ? Label::literal($text) : $text;
    }
}
