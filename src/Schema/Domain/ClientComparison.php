<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * The fixed set of tests a browser may run on a field value. There is no expression language.
 *
 * @api
 */
enum ClientComparison: string
{
    case Equals = 'equals';
    case In = 'in';
    case Truthy = 'truthy';
    case Falsy = 'falsy';
}
