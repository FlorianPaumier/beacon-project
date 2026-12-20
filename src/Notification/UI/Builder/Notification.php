<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Notification\UI\Builder;

use Devgeek\BeaconAdmin\Notification\Domain\NotificationMessage;
use Devgeek\BeaconAdmin\Shared\Domain\Color;

/**
 * @api
 *
 * @phpstan-consistent-constructor
 */
class Notification
{
    private string $title = '';
    private Color $color = Color::Info;

    public static function make(): static
    {
        return new static();
    }

    public function title(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function color(Color $color): static
    {
        $this->color = $color;

        return $this;
    }

    public function success(): static
    {
        return $this->color(Color::Success);
    }

    public function danger(): static
    {
        return $this->color(Color::Danger);
    }

    public function warning(): static
    {
        return $this->color(Color::Warning);
    }

    public function info(): static
    {
        return $this->color(Color::Info);
    }

    public function toDefinition(): NotificationMessage
    {
        return new NotificationMessage($this->title, $this->color);
    }
}
