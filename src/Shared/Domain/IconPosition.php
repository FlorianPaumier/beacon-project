<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * Where an icon sits next to a label.
 *
 * @api
 */
enum IconPosition: string
{
    case Before = 'before';
    case After = 'after';
}
