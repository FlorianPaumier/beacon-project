<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\Label;

/** @api */
trait CanSetBadge
{
    private Label|int|\Closure|null $badge = null;

    private Color|\Closure|null $badgeColor = null;

    private Label|\Closure|null $badgeTooltip = null;

    /** A plain string is literal: translation is explicit, through Label::trans(). A number is shown as is. */
    public function badge(Label|string|int|\Closure|null $badge): static
    {
        $this->badge = \is_string($badge) ? Label::literal($badge) : $badge;

        return $this;
    }

    /** @throws \ValueError on an unknown color name */
    public function badgeColor(Color|string|\Closure|null $color): static
    {
        $this->badgeColor = \is_string($color) ? Color::from($color) : $color;

        return $this;
    }

    public function badgeTooltip(Label|string|\Closure|null $tooltip): static
    {
        $this->badgeTooltip = \is_string($tooltip) ? Label::literal($tooltip) : $tooltip;

        return $this;
    }

    public function getBadge(): Label|int|\Closure|null
    {
        return $this->badge;
    }

    public function getBadgeColor(): Color|\Closure|null
    {
        return $this->badgeColor;
    }

    public function getBadgeTooltip(): Label|\Closure|null
    {
        return $this->badgeTooltip;
    }
}
