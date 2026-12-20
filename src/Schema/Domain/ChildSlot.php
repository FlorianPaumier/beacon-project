<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * Name of one list of children inside a component.
 *
 * @api
 */
enum ChildSlot: string
{
    case Default = 'default';
    case Header = 'header';
    case Footer = 'footer';
}
