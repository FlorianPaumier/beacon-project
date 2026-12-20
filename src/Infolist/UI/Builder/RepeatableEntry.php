<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Infolist\UI\Builder;

use Devgeek\BeaconAdmin\Infolist\Domain\EntryKind;
use Devgeek\BeaconAdmin\Schema\UI\Builder\DefinesComponent;

class RepeatableEntry extends Entry
{
    protected const EntryKind KIND = EntryKind::Repeatable;

    /** @param list<DefinesComponent> $entries */
    public function schema(array $entries): static
    {
        $this->entries = $entries;

        return $this;
    }
}
