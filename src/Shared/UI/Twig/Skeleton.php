<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * "width" is a percentage.
 *
 * @api
 */
#[AsTwigComponent('BeaconAdmin:Skeleton', template: '@BeaconAdmin/components/Skeleton.html.twig')]
class Skeleton
{
    public int $width = 100;
}
