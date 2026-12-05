<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Field', template: '@BeaconAdmin/components/Field.html.twig')]
class Field
{
    public ?string $label = null;
    public ?string $for = null;
    public ?string $help = null;
    public ?string $error = null;
}
