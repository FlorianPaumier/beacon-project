<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Callout', template: '@BeaconAdmin/components/Callout.html.twig')]
class Callout
{
    use HasColor;

    public ?string $title = null;

    /** Read by screen readers before the title, such as "Warning:". It is not drawn. */
    public ?string $srPrefix = null;
}
