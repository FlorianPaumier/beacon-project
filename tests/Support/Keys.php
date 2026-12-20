<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\DefinesComponent;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

final class Keys
{
    /**
     * A tree built without the key check of `Schema::toDefinition()`, to test the guards that remain.
     *
     * @param list<DefinesComponent> $components
     *
     * @throws \InvalidArgumentException
     */
    public static function unchecked(array $components): SchemaDefinition
    {
        $definitions = [];

        foreach ($components as $offset => $component) {
            $definitions[] = $component->toDefinition(
                $component->getKey() ?? new ComponentKey(\sprintf('%s-%d', $component->getKeyPrefix(), $offset))
            );
        }

        return new SchemaDefinition($definitions);
    }

    /**
     * @param list<ComponentDefinition> $definitions
     *
     * @return list<string>
     */
    public static function of(array $definitions): array
    {
        return array_map(static fn (ComponentDefinition $definition): string => $definition->key()->value, $definitions);
    }
}
