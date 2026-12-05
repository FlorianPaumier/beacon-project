<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasState;
use Devgeek\BeaconAdmin\Schema\UI\Builder\DefinesComponent;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * @phpstan-consistent-constructor
 *
 * @internal a field builder, standing in for a Form builder
 */
class StateInput extends ComponentBuilder implements DefinesComponent
{
    use CanBeHidden;
    use HasState;

    private bool|\Closure $disabled = false;

    /** @throws \InvalidArgumentException */
    public static function make(string $key): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->key($key)->statePath($key);
    }

    public function disabled(bool|\Closure $condition = true): static
    {
        $this->disabled = $condition;

        return $this;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'input';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new StateField(
            key: ($this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()))->value,
            path: $this->getStatePath() ?? '',
            default: $this->getDefaultState(),
            policy: $this->toStatePolicy($this->disabled),
            afterHydrated: $this->getAfterStateHydrated(),
            dehydrateUsing: $this->getDehydrateStateUsing(),
            visibility: $this->toVisibility(),
        );
    }
}
