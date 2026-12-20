<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

/** @internal */
trait HasRelationships
{
    /** @var array<string,\Devgeek\BeaconAdmin\Panel\UI\Page> */
    private array $recordPages = [];

    public function recordPage(\Devgeek\BeaconAdmin\Panel\UI\Page $page): static
    {
        $this->recordPages[$page->key] = $page;

        return $this;
    }

    /** @var array<string,\Closure(object):ResourceDefinition> */
    private array $managers = [];

    /**
     * @param \Closure(object):ResourceDefinition $resource
     *
     * @throws \InvalidArgumentException
     */
    public function relationship(string $key, \Closure $resource): static
    {
        new \Devgeek\BeaconAdmin\Shared\Domain\ComponentKey($key);
        $this->managers[$key] = $resource;

        return $this;
    }
}
