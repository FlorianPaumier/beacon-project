<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Widget\UI\Widget;

/** @internal */
final readonly class DashboardView
{
    public function __construct(
        private Authorizer $access
    ) {
    }

    /**
     * @return array{filters:array<string,string>,filter:string,widgets:list<array{label:string,failed:bool,...}>,headerWidgets:list<array<string,mixed>>}
     */
    // @mago-expect lint:excessive-parameter-list
    public function build(
        Panel $current,
        ?Page $entryPage,
        PageLayout $layout,
        string $selected,
        ?object $subject,
        string $term
    ): array {
        $page = $entryPage->key ?? null;
        $dashboard = $entryPage instanceof DashboardPage ? $entryPage : null;
        $filters = $dashboard->filters ?? $current->filters;
        $filter = array_key_exists($selected, $filters) ? $selected : '';
        $header = [];
        $footer = [];
        if ('' === $term) {
            $widgets = array_filter($current->widgets, static fn (Widget $widget): bool => $widget->page === $page);
            $header = $this->widgets($layout->headerWidgets, $filter, $current, $subject);
            $footer = $this->widgets(
                [...($dashboard->widgets ?? []), ...$widgets, ...$layout->footerWidgets],
                $filter,
                $current,
                $subject,
                $dashboard
            );
        }

        return ['filters' => $filters, 'filter' => $filter, 'widgets' => $footer, 'headerWidgets' => $header];
    }

    /**
     * @param array<int,Widget> $items
     *
     * @return list<array{label:string,kind:string,lazy:?int,layout:\Devgeek\BeaconAdmin\Widget\UI\WidgetLayout,failed:bool,data:array<array-key,mixed>}>
     */
    private function widgets(
        array $items,
        string $filter,
        Panel $panel,
        ?object $subject,
        ?DashboardPage $dashboard = null
    ): array {
        $widgets = [];
        foreach ($items as $index => $widget) {
            if (!$this->access->can($widget->ability, $subject ?? $panel)) {
                continue;
            }
            $lazy = null !== $widget->refresh && ($dashboard->widgets[$index] ?? null) === $widget ? $index : null;
            try {
                $data = null === $lazy ? $widget->data($filter, $subject) : [];
                $failed = false;
            } catch (\Throwable) {
                $data = [];
                $failed = true;
            }
            $widgets[] = [
                'lazy' => $lazy,
                'label' => $widget->label,
                'kind' => $widget->kind,
                'layout' => $widget->layout,
                'failed' => $failed,
                'data' => $data,
            ];
        }

        return $widgets;
    }
}
