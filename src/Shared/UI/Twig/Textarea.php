<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Textarea', template: '@BeaconAdmin/components/Textarea.html.twig')]
class Textarea
{
    public bool $invalid = false;
}
