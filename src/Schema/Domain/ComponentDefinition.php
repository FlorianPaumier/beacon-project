<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/**
 * What every node of a schema tree offers. Action and Form definitions implement it too.
 *
 * @api
 */
interface ComponentDefinition
{
    public function key(): ComponentKey;

    /** The path this component declares, relative to its container unless it starts with "/". */
    public function statePath(): ?StatePath;

    public function visibility(): Visibility;

    public function slots(): ChildSlots;
}
