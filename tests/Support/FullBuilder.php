<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanBeCopied;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetAlignment;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetBadge;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetExtraAttributes;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetPlaceholder;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetTooltip;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetTypography;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetWidth;

/**
 * A host application's builder that uses every setter trait.
 *
 * @phpstan-consistent-constructor
 */
class FullBuilder extends ComponentBuilder
{
    use CanBeCopied;
    use CanSetAlignment;
    use CanSetBadge;
    use CanSetExtraAttributes;
    use CanSetPlaceholder;
    use CanSetTooltip;
    use CanSetTypography;
    use CanSetWidth;

    public static function make(): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder;
    }
}
