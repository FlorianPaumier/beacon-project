<?php

declare(strict_types=1);

namespace App;

use Devgeek\BeaconAdmin\Panel\UI\Dashboard;
use Devgeek\BeaconAdmin\Panel\UI\DashboardPage;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Domain\Column;
use Devgeek\BeaconAdmin\Table\Infrastructure\ArrayTableDataSource;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Devgeek\BeaconAdmin\Widget\UI\Chart;
use Devgeek\BeaconAdmin\Widget\UI\WidgetRefresh;
use Devgeek\BeaconAdmin\Widget\UI\Statistic;
use Devgeek\BeaconAdmin\Widget\UI\Widget;
use Devgeek\BeaconAdmin\Widget\UI\WidgetLayout;

final class Reporting
{
    public static function page(\Closure $t): DashboardPage
    {
        $view = RecordAbility::View;
        $widgets = [
            new Widget($t('Weekly orders'), $view, static fn (string $filter) => [
                $t('Orders') => 'store' === $filter
                    ? new Statistic(11, 10, $t('vs last week'), history: [3, 6, 2], page: 'orders')
                    : new Statistic(31, 25, $t('vs last week'), history: [11, 10, 10], page: 'orders'),
                $t('Returns') => new Statistic(0),
            ], layout: new WidgetLayout(8, actions: ['orders' => $t('Browse orders')])),
            new Widget($t('Shortcuts'), $view, static fn () => ['products' => $t('Products'), 'customers' => $t('Customers')], 'actions', layout: new WidgetLayout(4)),
        ];
        foreach (['line', 'bar', 'area', 'stacked', 'doughnut'] as $kind) {
            $widgets[] = new Widget($t(ucfirst($kind).' chart'), $view, static function (string $filter) use ($kind, $t) {
                $values = [$t('Store') => [3, 6, 2]];
                if ('store' !== $filter) {
                    $values[$t('Online')] = [8, 4, 8];
                }

                return new Chart($kind, [$t('Mon'), $t('Tue'), $t('Wed')], $values);
            }, 'chart', layout: new WidgetLayout(6, section: $t('Orders by channel')));
        }
        $widgets[] = new Widget($t('Activity'), $view, static fn () => ['09:15' => $t('Catalog updated')], 'activity');

        $widgets[] = new Widget($t('Daily totals'), $view, static function (string $filter) use ($t) {
            $values = 'store' === $filter ? [3, 6, 2] : [11, 10, 10];

            return Table::make('daily')->columns(new Column('day', $t('Day'), searchable: true, sortable: true), new Column('orders', $t('Orders'), sortable: true))
                ->pageSizes(2)->source(new ArrayTableDataSource(array_map(static fn ($day, $orders) => compact('day', 'orders'), [$t('Monday'), $t('Tuesday'), $t('Wednesday')], $values)));
        }, 'interactive', layout: new WidgetLayout(12), refresh: new WidgetRefresh(60));

        return Dashboard::make('reporting', $t('Reporting example'))->filters(['store' => $t('Store')])->widgets(...$widgets)->toDefinition();
    }
}
