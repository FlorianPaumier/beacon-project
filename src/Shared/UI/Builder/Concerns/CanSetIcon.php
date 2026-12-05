<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Shared\Domain\Contract\IconAlias;
use Devgeek\BeaconAdmin\Shared\Domain\Icon;
use Devgeek\BeaconAdmin\Shared\Domain\IconPosition;

/** @api */
trait CanSetIcon
{
    private Icon|IconAlias|\Closure|null $icon = null;

    private IconPosition|\Closure $iconPosition = IconPosition::Before;

    /**
     * A string is an icon name such as `heroicons:pencil`. An alias is resolved when rendered, so it follows the configuration.
     * A closure returns an Icon, an alias or a name.
     *
     * @throws \InvalidArgumentException on an invalid icon name
     * @throws \ValueError               on an unknown position
     */
    public function icon(Icon|IconAlias|string|\Closure|null $icon, IconPosition|string|null $position = null): static
    {
        $this->icon = \is_string($icon) ? Icon::named($icon) : $icon;

        if (null !== $position) {
            $this->iconPosition($position);
        }

        return $this;
    }

    /** @throws \ValueError on an unknown position */
    public function iconPosition(IconPosition|string|\Closure $position): static
    {
        $this->iconPosition = \is_string($position) ? IconPosition::from($position) : $position;

        return $this;
    }

    public function getIcon(): Icon|IconAlias|\Closure|null
    {
        return $this->icon;
    }

    public function getIconPosition(): IconPosition|\Closure
    {
        return $this->iconPosition;
    }
}
