<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder;

use Devgeek\BeaconAdmin\Shared\Domain\BadgeDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetColor;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetLabel;

/**
 * A badge has no icon yet, so hiddenLabel() has no effect on it.
 *
 * @api
 *
 * @phpstan-consistent-constructor
 */
class Badge extends ComponentBuilder
{
    use CanSetColor;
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
        );
    }
}
