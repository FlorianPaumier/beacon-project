<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Shared\Domain\Contract\HasIcon;

/** @internal */
enum BadIconStatus: string implements HasIcon
{
    case Broken = 'broken';

    #[\Override]
    public function getIcon(): string
    {
        return '<svg>';
    }
}
