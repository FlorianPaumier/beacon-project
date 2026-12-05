<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Devgeek\BeaconAdmin\Shared\Application\Port\HtmlSanitizer;
use Devgeek\BeaconAdmin\Shared\UI\Render\UrlPolicy;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * bk_sanitize_html is the only Beacon filter that marks its output as safe.
 * bk_safe_url returns the URL when UrlPolicy allows it, else "#".
 *
 * @api
 */
class SecurityExtension extends AbstractExtension
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer,
    ) {
    }

    /** @return list<TwigFilter> */
    #[\Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('bk_sanitize_html', $this->sanitizeHtml(...), ['is_safe' => ['html']]),
            new TwigFilter('bk_safe_url', $this->safeUrl(...)),
        ];
    }

    public function sanitizeHtml(?string $html): string
    {
        return null === $html || '' === $html ? '' : $this->sanitizer->sanitize($html);
    }

    public function safeUrl(?string $url): string
    {
        $url = trim($url ?? '');

        return '' !== $url && UrlPolicy::allows($url) ? $url : '#';
    }
}
