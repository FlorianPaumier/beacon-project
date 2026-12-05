<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/** @api */
final class UnresolvableParameter extends \RuntimeException
{
    public static function ambiguous(\ReflectionParameter $parameter, ?ComponentKey $key): self
    {
        return new self(\sprintf(
            'Cannot resolve closure parameter "%s $%s"%s: the type is ambiguous, several context objects match it. Name the parameter after a named value or type it more narrowly.',
            (string) ($parameter->getType() ?? 'mixed'),
            $parameter->getName(),
            null === $key ? '' : ' of component "'.$key->value.'"',
        ));
    }

    public static function of(\ReflectionParameter $parameter, ?ComponentKey $key): self
    {
        return new self(\sprintf(
            'Cannot resolve closure parameter "%s $%s"%s.',
            (string) ($parameter->getType() ?? 'mixed'),
            $parameter->getName(),
            null === $key ? '' : ' of component "'.$key->value.'"',
        ));
    }
}
