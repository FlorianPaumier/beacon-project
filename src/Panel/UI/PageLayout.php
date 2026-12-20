<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

use Devgeek\BeaconAdmin\Widget\UI\Widget;

final readonly class PageLayout
{
    /**
     * @param list<string>         $breadcrumbs
     * @param list<string>         $tabs
     * @param array<string,string> $headerActions Page key to link label
     * @param array<string,string> $footerActions Page key to link label
     * @param list<Widget>         $headerWidgets
     * @param list<Widget>         $footerWidgets
     *
     * @throws \InvalidArgumentException
     */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public ?string $heading = null,
        public ?string $subheading = null,
        public array $breadcrumbs = [],
        public array $tabs = [],
        public array $headerActions = [],
        public array $footerActions = [],
        public array $headerWidgets = [],
        public array $footerWidgets = [],
        public ?int $maxWidth = null
    ) {
        if (null !== $maxWidth && $maxWidth < 1) {
            throw new \InvalidArgumentException('Content width must be positive.');
        }
    }
}
