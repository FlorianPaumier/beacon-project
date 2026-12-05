<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Input', template: '@BeaconAdmin/components/Input.html.twig')]
class Input
{
    public string $type = 'text';
    public ?string $prefix = null;
    public bool $invalid = false;
}
