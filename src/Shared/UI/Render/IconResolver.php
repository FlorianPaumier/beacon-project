<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Render;

use Devgeek\BeaconAdmin\Shared\Domain\Contract\IconAlias;
use Devgeek\BeaconAdmin\Shared\Domain\Icon;
use Devgeek\BeaconAdmin\Shared\Domain\IconRegistry;

/**
 * Evaluates the icon of a definition and resolves an alias to the icon the application configured.
 *
 * @api
 */
final readonly class IconResolver
{
    public function __construct(
        private IconRegistry $registry,
    ) {
    }

    /**
     * @throws InvalidDefinitionValue
     * @throws \Devgeek\BeaconAdmin\Shared\Domain\UnresolvableParameter
     * @throws \ReflectionException
     * @throws \Throwable
     */
    public function resolve(ValueScope $scope, string $property, Icon|IconAlias|\Closure|null $value): ?Icon
    {
        $icon = $scope->icon($property, $value);

        return $icon instanceof IconAlias ? $this->registry->resolve($icon) : $icon;
    }
}
