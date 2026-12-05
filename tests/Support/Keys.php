<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;

final class Keys
{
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
