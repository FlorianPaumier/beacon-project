<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Devgeek\BeaconAdmin\Shared\Domain\Icon as IconValue;
use Devgeek\BeaconAdmin\Shared\Domain\IconPosition;
use Symfony\UX\TwigComponent\Attribute\PostMount;

/**
 * An icon next to the content of a component. With `iconOnly` the content is not shown and `label` becomes
 * the accessible name, so it is required.
 *
 * @api
 */
trait HasIcon
{
    public ?IconValue $icon = null;
    public IconPosition $iconPosition = IconPosition::Before;
    public bool $iconOnly = false;

    /** The accessible name of an icon-only component. */
    public ?string $label = null;

    /** @throws \InvalidArgumentException on an invalid icon name */
    public function setIcon(IconValue|string|null $icon): void
    {
        $this->icon = null === $icon ? null : IconValue::from($icon);
    }

    /** @throws \ValueError */
    public function setIconPosition(IconPosition|string $position): void
    {
        $this->iconPosition = $position instanceof IconPosition ? $position : IconPosition::from($position);
    }

    /** @throws \LogicException */
    #[PostMount]
    public function checkIconOnly(): void
    {
        if ($this->iconOnly && (null === $this->icon || '' === trim($this->label ?? ''))) {
            throw new \LogicException(
                'An icon-only component needs an "icon" and a "label": the label is its accessible name.'
            );
        }
    }
}
