<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder;

/**
 * HTML attributes a developer may add to a component. Names come from an allowlist, so an attribute cannot run
 * script (`on*`), restyle (`style`) or load a URL; values are plain text and escaped when printed.
 *
 * @api
 */
final class ExtraAttributes
{
    private const array NAMES = ['class', 'id', 'role', 'title', 'tabindex', 'lang', 'dir', 'hidden'];

    private function __construct()
    {
    }

    public static function isAllowed(string $name): bool
    {
        return
            \in_array($name, self::NAMES, strict: true)
            || 1 === preg_match('/^(?:data|aria)-[a-z0-9][a-z0-9_.-]*\z/', $name)
        ;
    }

    /**
     * @param array<array-key, mixed> $attributes
     *
     * @return array<string, string|true> true prints the bare name; null and false drop the attribute
     *
     * @throws \InvalidArgumentException on a forbidden name or a value that is not a scalar
     */
    public static function validate(array $attributes): array
    {
        $valid = [];

        // @mago-expect analysis:mixed-assignment
        foreach ($attributes as $name => $value) {
            if (!\is_string($name) || !self::isAllowed($name)) {
                throw new \InvalidArgumentException(\sprintf(
                    'The attribute "%s" is not allowed: use class, id, role, title, tabindex, lang, dir, hidden, or a data-* or aria-* name.',
                    $name
                ));
            }

            if (null === $value || false === $value) {
                continue;
            }

            if (!\is_scalar($value)) {
                throw new \InvalidArgumentException(\sprintf(
                    'The attribute "%s" needs a scalar value, got %s.',
                    $name,
                    get_debug_type($value)
                ));
            }

            $valid[$name] = true === $value ? true : (string) $value;
        }

        return $valid;
    }

    /**
     * Later values win, except classes, which are joined.
     *
     * @param array<string, string|true> $base
     * @param array<string, string|true> $extra
     *
     * @return array<string, string|true>
     */
    public static function merge(array $base, array $extra): array
    {
        $merged = array_replace($base, $extra);

        if (\is_string($base['class'] ?? null) && \is_string($extra['class'] ?? null)) {
            $merged['class'] = $base['class'].' '.$extra['class'];
        }

        return $merged;
    }

    /**
     * Checks again, then prints ` name="value"` for each attribute, values escaped.
     *
     * @param array<array-key, mixed> $attributes
     *
     * @throws \InvalidArgumentException on a forbidden name or a value that is not a scalar
     */
    public static function toHtml(array $attributes): string
    {
        $html = '';

        foreach (self::validate($attributes) as $name => $value) {
            $html .= true === $value
                ? ' '.$name
                : ' '.$name.'="'.htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8').'"';
        }

        return $html;
    }
}
