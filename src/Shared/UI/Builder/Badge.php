<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder;

use Devgeek\BeaconAdmin\Shared\Domain\BadgeDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetColor;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetIcon;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetLabel;

/**
 * hiddenLabel() makes an icon-only badge, and only has an effect together with an icon.
 *
 * @api
 *
 * @phpstan-consistent-constructor
 */
class Badge extends ComponentBuilder
{
    use CanSetColor;
    use CanSetIcon;
    use CanSetLabel;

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

    public function getName(): string
    {
        return $this->name;
    }

    public function toDefinition(): BadgeDefinition
    {
        return new BadgeDefinition(
            name: $this->name,
            key: $this->getKey(),
            label: $this->getLabel(),
            color: $this->getColor() ?? Color::Primary,
            icon: $this->getIcon(),
            iconPosition: $this->getIconPosition(),
            hiddenLabel: $this->isHiddenLabel(),
        );
    }
}
