<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Infrastructure;

use Devgeek\BeaconAdmin\Shared\Application\Port\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer as SymfonySanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Safe elements, relative links and media, http, https and mailto links, at most
 * 500 000 characters of input. "style" and "class" are not allowed.
 *
 * @api
 */
class SymfonyHtmlSanitizer implements HtmlSanitizer
{
    private const int MAX_INPUT_LENGTH = 500_000;

    private readonly SymfonySanitizer $sanitizer;

    public function __construct()
    {
        $this->sanitizer = new SymfonySanitizer(
            new HtmlSanitizerConfig()
                ->allowSafeElements()
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->allowLinkSchemes(['http', 'https', 'mailto'])
                ->allowMediaSchemes(['http', 'https'])
                ->withMaxInputLength(self::MAX_INPUT_LENGTH),
        );
    }

    #[\Override]
    public function sanitize(string $html): string
    {
        return $this->sanitizer->sanitize($html);
    }
}
