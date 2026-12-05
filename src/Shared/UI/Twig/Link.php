<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Link', template: '@BeaconAdmin/components/Link.html.twig')]
class Link
{
    public string $href = '#';
}
