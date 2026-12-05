<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Schema\Domain\Visibility;

/** @api */
trait CanBeHidden
{
    private bool|\Closure $hidden = false;

    private bool|\Closure $visible = true;

    public function hidden(bool|\Closure $condition = true): static
    {
        $this->hidden = $condition;

        return $this;
    }

    public function visible(bool|\Closure $condition = true): static
    {
        $this->visible = $condition;

        return $this;
    }

    public function isHidden(): bool|\Closure
    {
        return $this->hidden;
    }

    public function isVisible(): bool|\Closure
    {
        return $this->visible;
    }

    protected function toVisibility(): Visibility
    {
        return new Visibility($this->hidden, $this->visible);
    }
}
