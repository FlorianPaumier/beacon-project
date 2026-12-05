<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Blocks: "head" for the header row cells, content for the body rows.
 *
 * @api
 */
#[AsTwigComponent('BeaconAdmin:Table', template: '@BeaconAdmin/components/Table.html.twig')]
class Table
{
}
