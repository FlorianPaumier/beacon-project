<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Section', template: '@BeaconAdmin/components/Section.html.twig')]
class Section
{
    public ?string $title = null;
    public ?string $description = null;
}
