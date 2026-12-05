<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * A switch button. The host application changes "checked".
 *
 * @api
 */
#[AsTwigComponent('BeaconAdmin:Toggle', template: '@BeaconAdmin/components/Toggle.html.twig')]
class Toggle
{
    public string $label = '';
    public bool $checked = false;
}
