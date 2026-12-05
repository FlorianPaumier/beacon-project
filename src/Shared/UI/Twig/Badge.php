<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Badge', template: '@BeaconAdmin/components/Badge.html.twig')]
class Badge
{
    use HasColor;
    use HasIcon;
}
