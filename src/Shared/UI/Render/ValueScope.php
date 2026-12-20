<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Render;

use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Devgeek\BeaconAdmin\Shared\Domain\Contract\IconAlias;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\Icon;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\Domain\UnresolvableParameter;
use Devgeek\BeaconAdmin\Shared\UI\Twig\LabelExtension;

/**
 * Evaluates the values of one definition and checks what a closure returned.
 *
 * @api
 */
// @mago-expect lint:cyclomatic-complexity
final readonly class ValueScope
{
    public function __construct(
        private ValueEvaluator $evaluator,
        private LabelExtension $labels,
        private string $subject,
        private EvaluationContext $context
    ) {
    }

    /**
     * A Label, or a string taken as literal text. Returns the translated text, plain: Twig escapes it.
     *
     * @throws InvalidDefinitionValue
     * @throws UnresolvableParameter
     * @throws \ReflectionException
     * @throws \Throwable
     */
    public function label(string $property, Label|\Closure|null $value): ?string
    {
        // @mago-expect analysis:mixed-assignment
        $evaluated = $this->evaluator->evaluate($value, $this->context);

        if (null === $evaluated) {
            return null;
        }

        if (\is_string($evaluated)) {
            return $evaluated;
        }

        if (!$evaluated instanceof Label) {
            throw InvalidDefinitionValue::returned($this->subject, $property, 'a Label, a string or null', $evaluated);
        }

        return $this->labels->label($evaluated);
    }

    /**
     * A badge value: a Label, a string taken as literal text, or a number shown as is. Null or blank means no badge.
     *
     * @throws InvalidDefinitionValue
     * @throws UnresolvableParameter
     * @throws \ReflectionException
     * @throws \Throwable
     */
    public function badge(string $property, Label|int|\Closure|null $value): ?string
    {
        // @mago-expect analysis:mixed-assignment
        $evaluated = $this->evaluator->evaluate($value, $this->context);

        if (\is_int($evaluated)) {
            return (string) $evaluated;
        }

        $text = $evaluated instanceof Label || null === $evaluated || \is_string($evaluated)
            ? $this->label($property, static fn (): Label|string|null => $evaluated)
            : throw InvalidDefinitionValue::returned(
                $this->subject,
                $property,
                'a Label, a string, a number or null',
                $evaluated
            );

        return '' === $text ? null : $text;
    }

    /**
     * @throws InvalidDefinitionValue
     * @throws UnresolvableParameter
     * @throws \ReflectionException
     * @throws \Throwable
     */
    public function bool(string $property, bool|\Closure $value): bool
    {
        // @mago-expect analysis:mixed-assignment
        $evaluated = $this->evaluator->evaluate($value, $this->context);

        return \is_bool($evaluated)
            ? $evaluated
            : throw InvalidDefinitionValue::returned($this->subject, $property, 'a bool', $evaluated);
    }

    /**
     * @throws InvalidDefinitionValue
     * @throws UnresolvableParameter
     * @throws \ReflectionException
     * @throws \Throwable
     */
    public function nullableString(string $property, string|\Closure|null $value): ?string
    {
        // @mago-expect analysis:mixed-assignment
        $evaluated = $this->evaluator->evaluate($value, $this->context);

        return null === $evaluated || \is_string($evaluated)
            ? $evaluated
            : throw InvalidDefinitionValue::returned($this->subject, $property, 'a string or null', $evaluated);
    }

    /**
     * A URL that is safe in an href: relative (`/`, `#`, `?` or a path without scheme), or http, https, mailto or tel.
     * Protocol-relative URLs (`//host`) are refused: write the scheme.
     *
     * @throws InvalidDefinitionValue
     * @throws UnresolvableParameter
     * @throws \ReflectionException
     * @throws \Throwable
     */
    public function url(string $property, string|\Closure|null $value): ?string
    {
        $url = $this->nullableString($property, $value);

        if (null === $url) {
            return null;
        }

        $url = trim($url);

        if (!UrlPolicy::allows($url)) {
            throw InvalidDefinitionValue::returned(
                $this->subject,
                $property,
                'a relative URL or one starting with http, https, mailto or tel',
                $url
            );
        }

        return $url;
    }

    /**
     * An Icon, an alias, or a string taken as an icon name. An alias is left for the caller to resolve.
     *
     * @throws InvalidDefinitionValue
     * @throws UnresolvableParameter
     * @throws \ReflectionException
     * @throws \Throwable
     */
    public function icon(string $property, Icon|IconAlias|\Closure|null $value): Icon|IconAlias|null
    {
        // @mago-expect analysis:mixed-assignment
        $evaluated = $this->evaluator->evaluate($value, $this->context);

        if (null === $evaluated || $evaluated instanceof Icon || $evaluated instanceof IconAlias) {
            return $evaluated;
        }

        if (!\is_string($evaluated)) {
            throw InvalidDefinitionValue::returned(
                $this->subject,
                $property,
                'an Icon, an icon alias, an icon name or null',
                $evaluated
            );
        }

        try {
            return Icon::named($evaluated);
        } catch (\InvalidArgumentException $exception) {
            throw new InvalidDefinitionValue(
                \sprintf('%s: "%s" %s', $this->subject, $property, lcfirst($exception->getMessage())),
                previous: $exception
            );
        }
    }

    /**
     * An enum case, or the value of one as a string.
     *
     * @template T of \BackedEnum
     *
     * @param class-string<T> $enum
     *
     * @return T
     *
     * @throws InvalidDefinitionValue
     * @throws UnresolvableParameter
     * @throws \ReflectionException
     * @throws \Throwable
     */
    public function enum(string $property, string $enum, \BackedEnum|\Closure $value): \BackedEnum
    {
        // @mago-expect analysis:mixed-assignment
        $evaluated = $this->evaluator->evaluate($value, $this->context);

        if ($evaluated instanceof $enum) {
            return $evaluated;
        }

        // @mago-expect analysis:possibly-static-access-on-interface
        $case = \is_string($evaluated) ? $enum::tryFrom($evaluated) : null;

        return $case ?? throw InvalidDefinitionValue::returned(
            $this->subject,
            $property,
            'a '.$enum.' case or its value',
            $evaluated
        );
    }
}
