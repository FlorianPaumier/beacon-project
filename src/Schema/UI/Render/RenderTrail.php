<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\HeadingLevel;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;

/**
 * Where the renderers are in the tree: the absolute key above the component being rendered
 * and the heading level it uses. A renderer never receives them, so they live here, for the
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

    public function __construct()
    {
        $this->parent = ComponentPath::root();
        $this->level = HeadingLevel::default();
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
