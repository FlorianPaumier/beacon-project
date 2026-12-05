<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Lamp', template: '@BeaconAdmin/components/Lamp.html.twig')]
class Lamp
{
    use HasColor;

    public string $label = '';
}
