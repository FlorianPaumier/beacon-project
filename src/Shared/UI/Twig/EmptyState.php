<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Named "EmptyState" because "Empty" is a reserved word in PHP.
 *
 * @api
 */
#[AsTwigComponent('BeaconAdmin:EmptyState', template: '@BeaconAdmin/components/EmptyState.html.twig')]
class EmptyState
{
    public string $title = '';
}
