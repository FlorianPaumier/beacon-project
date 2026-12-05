<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/** @api */
enum TextSize: string
{
    case Small = 'sm';
    case Medium = 'md';
    case Large = 'lg';
}
