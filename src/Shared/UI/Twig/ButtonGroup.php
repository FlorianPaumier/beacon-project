<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Buttons side by side. Give it a `label` when the group means something on its own.
 *
 * @api
 */
#[AsTwigComponent('BeaconAdmin:ButtonGroup', template: '@BeaconAdmin/components/ButtonGroup.html.twig')]
class ButtonGroup
{
    public ?string $label = null;
}
