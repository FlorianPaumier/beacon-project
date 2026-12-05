<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Shared\Domain\Label;

/** @api */
trait CanSetTooltip
{
    private Label|\Closure|null $tooltip = null;

    /** A plain string is literal: translation is explicit, through Label::trans(). */
    public function tooltip(Label|string|\Closure|null $tooltip): static
    {
        $this->tooltip = \is_string($tooltip) ? Label::literal($tooltip) : $tooltip;

        return $this;
    }

    public function getTooltip(): Label|\Closure|null
    {
        return $this->tooltip;
    }
}
