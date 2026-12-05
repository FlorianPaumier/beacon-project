<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/** @api */
enum SlideOverPosition: string
{
    case Start = 'start';
    case End = 'end';
}
