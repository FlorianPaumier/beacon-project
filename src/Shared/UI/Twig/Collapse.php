<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Collapse', template: '@BeaconAdmin/components/Collapse.html.twig')]
class Collapse
{
    public string $title = '';
    public bool $open = false;
}
