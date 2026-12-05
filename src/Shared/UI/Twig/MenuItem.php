<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:MenuItem', template: '@BeaconAdmin/components/MenuItem.html.twig')]
class MenuItem
{
    public ?Color $color = null;

    /** @throws \ValueError */
    public function setColor(Color|string|null $color): void
    {
        $this->color = \is_string($color) ? Color::from($color) : $color;
    }
}
