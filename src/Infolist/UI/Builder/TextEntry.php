<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Infolist\UI\Builder;

use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\FormatsValues;

class TextEntry extends Entry
{
    use FormatsValues;

    #[\Override]
    public function format(\Closure $format): static
    {
        return $this->formatStateUsing($format);
    }

    public function copyable(): static
    {
        $this->options['copy'] = true;

        return $this;
    }

    public function url(string|\Closure $url): static
    {
        $this->options['url'] = $url;

        return $this;
    }

    public function badge(bool $condition = true): static
    {
        $this->isBadge = $condition;

        return $this;
    }
}
