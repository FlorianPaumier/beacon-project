<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI\Twig;

use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

/**
 * Exposes the configured theme to templates as "beacon_theme".
 *
 * @api
 */
class ThemeExtension extends AbstractExtension implements GlobalsInterface
{
    /** @param array<string, string> $stylesheets theme name to asset path or URL */
    public function __construct(
        private readonly string $default,
        private readonly array $stylesheets,
    ) {
    }

    /** @return array{beacon_theme: array{default: string, stylesheets: array<string, string>}} */
    #[\Override]
    public function getGlobals(): array
    {
        return ['beacon_theme' => ['default' => $this->default, 'stylesheets' => $this->stylesheets]];
    }
}
