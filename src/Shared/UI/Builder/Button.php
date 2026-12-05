<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder;

use Devgeek\BeaconAdmin\Shared\Domain\ButtonDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\Size;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetBadge;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetColor;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetIcon;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetLabel;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetSize;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetTooltip;

/**
 * hiddenLabel() makes an icon-only button, and only has an effect together with an icon. The label stays as its accessible name.
 *
 * @api
 *
 * @phpstan-consistent-constructor
 */
class Button extends ComponentBuilder
{
    use CanSetBadge;
    use CanSetColor;
    use CanSetIcon;
    use CanSetLabel;
    use CanSetSize;
    use CanSetTooltip;

    private string|\Closure|null $url = null;

    private bool|\Closure $outlined = false;

    private bool|\Closure $disabled = false;

    protected function __construct(
        private readonly string $name,
    ) {
        parent::__construct();
    }

    public static function make(string $name): static
    {
        $builder = new static($name);
        $builder->setUp();

        return $builder;
    }

    /** Makes the button a link. */
    public function url(string|\Closure|null $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function outlined(bool|\Closure $condition = true): static
    {
        $this->outlined = $condition;

        return $this;
    }

    public function disabled(bool|\Closure $condition = true): static
    {
        $this->disabled = $condition;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getUrl(): string|\Closure|null
    {
        return $this->url;
    }

    public function isOutlined(): bool|\Closure
    {
        return $this->outlined;
    }

    public function isDisabled(): bool|\Closure
    {
        return $this->disabled;
    }

    // @mago-expect lint:halstead
    public function toDefinition(): ButtonDefinition
    {
        return new ButtonDefinition(
            name: $this->name,
            key: $this->getKey(),
            label: $this->getLabel(),
            color: $this->getColor() ?? Color::Primary,
            size: $this->getSize() ?? Size::Medium,
            url: $this->url,
            outlined: $this->outlined,
            disabled: $this->disabled,
            icon: $this->getIcon(),
            iconPosition: $this->getIconPosition(),
            hiddenLabel: $this->isHiddenLabel(),
            tooltip: $this->getTooltip(),
            badge: $this->getBadge(),
            badgeColor: $this->getBadgeColor(),
            badgeTooltip: $this->getBadgeTooltip(),
        );
    }
}
