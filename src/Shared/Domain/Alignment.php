<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/** @api */
enum Alignment: string
{
    case Start = 'start';
    case Center = 'center';
    case End = 'end';
    case Justify = 'justify';
    case Between = 'between';
}
