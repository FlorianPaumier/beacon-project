<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Skin only: positioning and visibility belong to the host application.
 *
 * @api
 */
#[AsTwigComponent('BeaconAdmin:Tooltip', template: '@BeaconAdmin/components/Tooltip.html.twig')]
class Tooltip
{
}
