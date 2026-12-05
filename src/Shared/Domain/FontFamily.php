<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/** @api */
enum FontFamily: string
{
    case Sans = 'sans';
    case Serif = 'serif';
    case Mono = 'mono';
}
