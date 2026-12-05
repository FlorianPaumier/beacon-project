<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Checkbox', template: '@BeaconAdmin/components/Checkbox.html.twig')]
class Checkbox
{
    public string $label = '';
    public bool $checked = false;
}
