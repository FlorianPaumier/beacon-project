<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * Writes an ability as "Class::Case" and reads it back, for state that crosses
 * the browser. Reading never builds an object: it selects an existing enum case
 * of a class that implements Ability, and anything else gives null.
 *
 * @api
 */
final readonly class AbilityReference
{
    private const string PATTERN = '/^[A-Za-z_\\\\][A-Za-z0-9_\\\\]*::[A-Za-z_][A-Za-z0-9_]*\z/';

    /** @throws \InvalidArgumentException when the ability is not an enum case */
    public static function encode(Ability $ability): string
    {
        if (!$ability instanceof \UnitEnum) {
            throw new \InvalidArgumentException(\sprintf('%s must be implemented by an enum, got %s.', Ability::class, $ability::class));
        }

        return $ability::class.'::'.$ability->name;
    }

    public static function decode(string $reference): ?Ability
    {
        $position = strpos($reference, needle: '::');

        if (false === $position || 1 !== preg_match(self::PATTERN, $reference)) {
            return null;
        }

        $class = substr($reference, offset: 0, length: $position);
        $case = substr($reference, $position + 2);

        if (!enum_exists($class) || !is_subclass_of($class, Ability::class)) {
            return null;
        }

        try {
            $enum = new \ReflectionEnum($class);

            if (!$enum->hasCase($case)) {
                return null;
            }

            // @mago-expect analysis:non-existent-method,mixed-assignment
            $value = $enum->getCase($case)->getValue();
        } catch (\ReflectionException) {
            return null;
        }

        return $value instanceof Ability ? $value : null;
    }
}
