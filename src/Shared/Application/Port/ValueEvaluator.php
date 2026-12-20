<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Application\Port;

use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\UnresolvableParameter;

/** @api */
interface ValueEvaluator
{
    /**
     * Calls a \Closure with injected arguments. Any other value is returned unchanged.
     *
     * @throws UnresolvableParameter
     * @throws \ReflectionException
     * @throws \Throwable            whatever the closure throws
     */
    public function evaluate(mixed $value, EvaluationContext $context): mixed;
}
