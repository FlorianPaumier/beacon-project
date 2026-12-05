<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Stat', template: '@BeaconAdmin/components/Stat.html.twig')]
class Stat
{
    public string $label = '';
    public string $value = '';
    public ?string $description = null;
}
