<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Render;

/**
 * Which URLs may reach an href: relative ones, and http, https, mailto and tel.
 * Protocol-relative URLs (`//host`) are refused: write the scheme.
 *
 * @internal
 */
final readonly class UrlPolicy
{
    private const array SCHEMES = ['http', 'https', 'mailto', 'tel'];

    /** Expects a trimmed URL. */
    public static function allows(string $url): bool
    {
        // Browsers drop control characters inside a scheme: refuse them anywhere.
        if (1 === preg_match('/[\x00-\x1f\x7f]/', $url) || str_starts_with($url, '//') || str_starts_with($url, '\\')) {
            return false;
        }

        $scheme = strstr($url, needle: ':', before_needle: true);

        if (false === $scheme || 1 !== preg_match('/^[a-z][a-z0-9+.-]*\z/i', $scheme)) {
            return true;
        }

        return \in_array(strtolower($scheme), self::SCHEMES, strict: true);
    }
}
