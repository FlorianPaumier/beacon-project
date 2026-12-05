<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Infrastructure;

/** @internal tells whether a parameter's declared type takes a value, without coercion */
class DeclaredType
{
    /** A nullable, non-mixed single type may resolve to null when nothing supplies it. */
    public function fallsBackToNull(?\ReflectionType $type): bool
    {
        return $type instanceof \ReflectionNamedType && 'mixed' !== $type->getName() && $type->allowsNull();
    }

    /** Union and intersection types. */
    public function isComposite(?\ReflectionType $type): bool
    {
        return null !== $type && !$type instanceof \ReflectionNamedType;
    }

    public function accepts(?\ReflectionType $type, mixed $value): bool
    {
        if (null === $type) {
            return true;
        }

        if ($type instanceof \ReflectionUnionType) {
            return array_any($type->getTypes(), fn (\ReflectionType $inner): bool => $this->accepts($inner, $value));
        }

        if ($type instanceof \ReflectionIntersectionType) {
            return array_all($type->getTypes(), fn (\ReflectionType $inner): bool => $this->accepts($inner, $value));
        }

        if (!$type instanceof \ReflectionNamedType) {
            return false;
        }

        if (null === $value) {
            return $type->allowsNull();
        }

        return match ($type->getName()) {
            'mixed' => true,
            'string' => \is_string($value),
            'int' => \is_int($value),
            'float' => \is_int($value) || \is_float($value),
            'bool' => \is_bool($value),
            'true' => true === $value,
            'false' => false === $value,
            'array' => \is_array($value),
            'iterable' => is_iterable($value),
            'callable' => \is_callable($value),
            'object' => \is_object($value),
            'null' => false,
            default => $value instanceof ($type->getName()),
        };
    }
}
