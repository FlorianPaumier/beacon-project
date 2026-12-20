<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Widget\UI\WidgetProvider;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** @internal */
final readonly class DashboardProvider implements WidgetProvider
{
    public function __construct(
        private Panels $panels,
        private Authorizer $access
    ) {
    }

    /** @throws \Symfony\Component\HttpKernel\Exception\HttpException */
    #[\Override]
    public function resolve(string $panelKey, string $pageKey, int $index, string $filter): array
    {
        $panel = $this->panels->resolve($panelKey, $pageKey);
        $page = $panel->pages[$pageKey] ?? null;
        if (!$page instanceof DashboardPage || ('' !== $filter && !array_key_exists($filter, $page->filters))) {
            throw new AccessDeniedHttpException();
        }
        $widget = $page->widgets[$index] ?? throw new AccessDeniedHttpException();
        if (null === $widget->refresh || !$this->access->can($widget->ability, $panel)) {
            throw new AccessDeniedHttpException();
        }

        $menu = array_filter($panel->pages, fn (Page $page): bool => $this->access->can($page->ability, $page));

        return ['widget' => $widget, 'panel' => $panel, 'menu' => $menu];
    }
}
