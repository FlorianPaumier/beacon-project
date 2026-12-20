<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/** @api */
enum TextWeight: string
{
    case Normal = 'normal';
    case Medium = 'medium';
    case Bold = 'bold';
}
