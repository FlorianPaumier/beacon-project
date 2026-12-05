<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Shared\UI\Builder\Button;

/** A host application's own button. */
class DangerButton extends Button
{
    /** @throws \ValueError */
    #[\Override]
    protected function setUp(): void
    {
        $this->color('danger');
    }
}
