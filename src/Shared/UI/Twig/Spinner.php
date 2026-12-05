<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Spinner', template: '@BeaconAdmin/components/Spinner.html.twig')]
class Spinner
{
    public string $label = 'Loading';
}
