<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Page frame. Blocks: "sidebar" and content.
 *
 * @api
 */
#[AsTwigComponent('BeaconAdmin:Shell', template: '@BeaconAdmin/components/Shell.html.twig')]
class Shell
{
}
