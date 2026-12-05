<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;

/**
 * Uses the native "popover" attribute, so it needs no JavaScript.
 *
 * @api
 */
#[AsTwigComponent('BeaconAdmin:Popover', template: '@BeaconAdmin/components/Popover.html.twig')]
class Popover
{
    public string $id = '';
    public string $label = '';

    /** @throws \InvalidArgumentException */
    #[PostMount]
    public function requireId(): void
    {
        if ('' === $this->id) {
            throw new \InvalidArgumentException('A BeaconAdmin:Popover needs an "id", unique in the page.');
        }
    }
}
