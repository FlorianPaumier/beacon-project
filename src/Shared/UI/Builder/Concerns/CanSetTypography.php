<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Shared\Domain\FontFamily;
use Devgeek\BeaconAdmin\Shared\Domain\FontWeight;

/** @api */
trait CanSetTypography
{
    private FontWeight|\Closure|null $weight = null;

    private FontFamily|\Closure|null $fontFamily = null;

    private int|\Closure|null $lineClamp = null;

    private bool|\Closure $wrap = true;

    /** @throws \ValueError on an unknown weight name */
    public function weight(FontWeight|string|\Closure|null $weight): static
    {
        $this->weight = \is_string($weight) ? FontWeight::from($weight) : $weight;

        return $this;
    }

    /** @throws \ValueError on an unknown family name */
    public function fontFamily(FontFamily|string|\Closure|null $family): static
    {
        $this->fontFamily = \is_string($family) ? FontFamily::from($family) : $family;

        return $this;
    }

    /**
     * Number of lines after which the text is cut. Null removes the limit.
     *
     * @throws \InvalidArgumentException when a number is below 1
     */
    public function lineClamp(int|\Closure|null $lines): static
    {
        if (\is_int($lines) && $lines < 1) {
            throw new \InvalidArgumentException(\sprintf('The line clamp must be at least 1, got %d.', $lines));
        }

        $this->lineClamp = $lines;

        return $this;
    }

    public function wrap(bool|\Closure $condition = true): static
    {
        $this->wrap = $condition;

        return $this;
    }

    public function getWeight(): FontWeight|\Closure|null
    {
        return $this->weight;
    }

    public function getFontFamily(): FontFamily|\Closure|null
    {
        return $this->fontFamily;
    }

    public function getLineClamp(): int|\Closure|null
    {
        return $this->lineClamp;
    }

    public function isWrapped(): bool|\Closure
    {
        return $this->wrap;
    }
}
