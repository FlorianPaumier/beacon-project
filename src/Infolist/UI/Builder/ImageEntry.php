<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Infolist\UI\Builder;

use Devgeek\BeaconAdmin\Infolist\Domain\EntryKind;

class ImageEntry extends Entry
{
    protected const EntryKind KIND = EntryKind::Image;
}
