<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/** @api */
enum VerticalAlignment: string
{
    case Start = 'start';
    case Center = 'center';
    case End = 'end';
}
