<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/**
 * A builder that compiles to a tree node. Action and Form builders implement it too.
 *
 * @api
 */
interface DefinesComponent
{
    public function getKey(): ?ComponentKey;

    /** Names the fallback key: the prefix and the position among siblings, such as "section-0". */
    public function getKeyPrefix(): string;

    /**
     * @param ComponentKey|null $fallbackKey used only when no key() was set
     *
     * @throws \InvalidArgumentException
     */
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition;
}
