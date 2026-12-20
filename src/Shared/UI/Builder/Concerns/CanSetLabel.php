<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Shared\Domain\Label;

/** @api */
trait CanSetLabel
{
    private Label|\Closure|null $label = null;

    private bool|\Closure $hiddenLabel = false;

    /** A plain string is literal: translation is explicit, through Label::trans(). */
    public function label(Label|string|\Closure|null $label): static
    {
        $this->label = \is_string($label) ? Label::literal($label) : $label;

        return $this;
    }

    /** Hides the label visually. It must stay available to screen readers. */
    public function hiddenLabel(bool|\Closure $condition = true): static
    {
        $this->hiddenLabel = $condition;

        return $this;
    }

    public function getLabel(): Label|\Closure|null
    {
        return $this->label;
    }

    public function isHiddenLabel(): bool|\Closure
    {
        return $this->hiddenLabel;
    }
}
