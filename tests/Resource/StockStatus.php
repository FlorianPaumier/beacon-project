<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Resource;

enum StockStatus: string
{
    case Active = 'active';
    case Archived = 'archived';
}
