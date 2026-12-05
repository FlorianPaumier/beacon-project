<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:NavItem', template: '@BeaconAdmin/components/NavItem.html.twig')]
class NavItem
{
    public string $href = '#';
    public bool $current = false;
}
