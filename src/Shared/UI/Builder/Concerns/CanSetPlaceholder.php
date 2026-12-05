<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Shared\Domain\Label;

/** @api */
trait CanSetPlaceholder
{
    private Label|\Closure|null $placeholder = null;

    /** A plain string is literal: translation is explicit, through Label::trans(). */
    public function placeholder(Label|string|\Closure|null $placeholder): static
    {
        $this->placeholder = \is_string($placeholder) ? Label::literal($placeholder) : $placeholder;

        return $this;
    }

    public function getPlaceholder(): Label|\Closure|null
    {
        return $this->placeholder;
    }
}
