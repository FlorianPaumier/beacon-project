<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Infrastructure;

use Devgeek\BeaconAdmin\Shared\Application\Port\ServiceArgumentResolver;
use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\UnresolvableParameter;

/** @api */
class ArgumentResolverChain implements ValueEvaluator
{
    public function __construct(
        private readonly ServiceArgumentResolver $services,
        private readonly DeclaredType $types = new DeclaredType(),
    ) {
    }

    #[\Override]
    public function evaluate(mixed $value, EvaluationContext $context): mixed
    {
        if (!$value instanceof \Closure) {
            return $value;
        }

        $arguments = [];

        foreach ((new \ReflectionFunction($value))->getParameters() as $parameter) {
            $arguments[] = $this->argument($parameter, $context);
        }

        return $value(...$arguments);
    }

    /**
     * @throws UnresolvableParameter
     * @throws \ReflectionException
     * @throws \Throwable
     */
    private function argument(\ReflectionParameter $parameter, EvaluationContext $context): mixed
    {
        $type = $parameter->getType();
        $class = $type instanceof \ReflectionNamedType && !$type->isBuiltin() ? $type->getName() : null;

        if (null !== $class && null !== $object = $context->typed($class)) {
            return $object;
        }

        if ($context->has($parameter->getName())) {
            // @mago-expect analysis:mixed-assignment
            $value = $context->named($parameter->getName());

            if ($this->types->accepts($type, $value)) {
                return $value;
            }
        }

        // Union and intersection types resolve by name only.
        if (null !== $type && !$type instanceof \ReflectionNamedType) {
            throw UnresolvableParameter::of($parameter, $context->key);
        }

        if (null !== $class && null !== $service = $this->services->resolve($class)) {
            return $service;
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        if (null !== $type && $type->allowsNull()) {
            return null;
        }

        throw UnresolvableParameter::of($parameter, $context->key);
    }
}
