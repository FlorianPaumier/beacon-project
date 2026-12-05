<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\HeadingLevel;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;

/**
 * Where the renderers are in the tree: the absolute key above the component being rendered,
 * the heading level it uses and the state container it sits in. A renderer never receives them, so they live here, for the
 * time of one render.
 *
 * @internal
 */
final class RenderTrail
{
    private ComponentPath $parent;

    private HeadingLevel $level;

    /** The columns of the grid the current children are placed in, for child schemas to inherit. */
    private ?ResponsiveValue $columns = null;

    /** The absolute state path that relative paths of the current component resolve against. */
    private StatePath $container;

    public function __construct()
    {
        $this->parent = ComponentPath::root();
        $this->level = HeadingLevel::default();
        $this->container = StatePath::root();
    }

    public function container(): StatePath
    {
        return $this->container;
    }

    /** Moves to another state container and returns the one to give back. */
    public function moveTo(StatePath $container): StatePath
    {
        $previous = $this->container;
        $this->container = $container;

        return $previous;
    }

    public function parent(): ComponentPath
    {
        return $this->parent;
    }

    public function level(): HeadingLevel
    {
        return $this->level;
    }

    public function columns(): ?ResponsiveValue
    {
        return $this->columns;
    }

    /** Moves to another position and returns the one to give back to leave(). */
    public function enter(ComponentPath $parent, HeadingLevel $level, ?ResponsiveValue $columns = null): self
    {
        $previous = clone $this;
        $this->parent = $parent;
        $this->level = $level;
        $this->columns = $columns;

        return $previous;
    }

    public function leave(self $previous): void
    {
        $this->parent = $previous->parent;
        $this->level = $previous->level;
        $this->columns = $previous->columns;
    }
}
