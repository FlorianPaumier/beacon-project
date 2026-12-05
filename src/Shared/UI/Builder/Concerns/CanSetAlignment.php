<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Shared\Domain\Alignment;
use Devgeek\BeaconAdmin\Shared\Domain\VerticalAlignment;

/** @api */
trait CanSetAlignment
{
    private Alignment|\Closure|null $alignment = null;

    private VerticalAlignment|\Closure|null $verticalAlignment = null;

    /** @throws \ValueError on an unknown alignment name */
    public function alignment(Alignment|string|\Closure|null $alignment): static
    {
        $this->alignment = \is_string($alignment) ? Alignment::from($alignment) : $alignment;

        return $this;
    }

    public function alignStart(): static
    {
        $this->alignment = Alignment::Start;

        return $this;
    }

    public function alignCenter(): static
    {
        $this->alignment = Alignment::Center;

        return $this;
    }

    public function alignEnd(): static
    {
        $this->alignment = Alignment::End;

        return $this;
    }

    /** @throws \ValueError on an unknown alignment name */
    public function verticalAlignment(VerticalAlignment|string|\Closure|null $alignment): static
    {
        $this->verticalAlignment = \is_string($alignment) ? VerticalAlignment::from($alignment) : $alignment;

        return $this;
    }

    public function getAlignment(): Alignment|\Closure|null
    {
        return $this->alignment;
    }

    public function getVerticalAlignment(): VerticalAlignment|\Closure|null
    {
        return $this->verticalAlignment;
    }
}
