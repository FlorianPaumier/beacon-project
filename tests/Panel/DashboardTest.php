<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Panel;

use Devgeek\BeaconAdmin\Panel\UI\Dashboard;
use Devgeek\BeaconAdmin\Panel\UI\DashboardProvider;
use Devgeek\BeaconAdmin\Panel\UI\DashboardView;
use Devgeek\BeaconAdmin\Panel\UI\PageLayout;
use Devgeek\BeaconAdmin\Panel\UI\Panel;
use Devgeek\BeaconAdmin\Panel\UI\Panels;
use Devgeek\BeaconAdmin\Panel\UI\TenantResolver;
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Domain\Column;
use Devgeek\BeaconAdmin\Table\Infrastructure\ArrayTableDataSource;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Devgeek\BeaconAdmin\Widget\UI\Chart;
use Devgeek\BeaconAdmin\Widget\UI\LiveWidget;
use Devgeek\BeaconAdmin\Widget\UI\Statistic;
use Devgeek\BeaconAdmin\Widget\UI\Widget;
use Devgeek\BeaconAdmin\Widget\UI\WidgetLayout;
use Devgeek\BeaconAdmin\Widget\UI\WidgetRefresh;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class DashboardTest extends TestCase
{
    /** @throws \Throwable */
    public function testCacheKeysAndStackedValues(): void
    {
        $chart = new Chart('stacked', ['Mon', 'Tue'], ['Orders' => [3, 1], 'Returns' => [2, 0]]);
        static::assertSame(5.0, $chart->maximum);
        $cache = /** @return list<string> */ static fn (string $key): array => [$key];
        $load = /** @return list<string> */ static fn (): array => ['fresh'];
        $first = new WidgetRefresh(scope: static fn (): string => 'tenant-a-user-1-reader', cache: $cache);
        $second = new WidgetRefresh(scope: static fn (): string => 'tenant-b-user-1-reader', cache: $cache);
        static::assertNotSame($first->data(['week'], $load), $second->data(['week'], $load));
        static::assertNotSame($first->data(['week'], $load), $first->data(['month'], $load));
        static::assertSame(
            ['fresh'],
            new WidgetRefresh(scope: static fn (): string => '', cache: $cache)->data(['week'], $load)
        );
    }

    /** @throws \Throwable */
    public function testDashboardIsolation(): void
    {
        $calls = new \SplQueue();
        $load = /** @return array<string,string> */ static function (string $filter) use ($calls): array {
            $calls->enqueue($filter);

            return ['period' => $filter];
        };
        $page = Dashboard::make('overview', 'Overview')
            ->filters(['week' => 'Week'])
            ->widgets(
                new Widget('Denied', RecordAbility::Update, $load),
                new Widget(
                    'Broken',
                    RecordAbility::View,
                    /** @throws \RuntimeException */
                    static fn (): never => throw new \RuntimeException()
                ),
                new Widget('First', RecordAbility::View, $load, layout: new WidgetLayout(12, order: -1))
            )
            ->toDefinition();
        $panel = new Panel('admin', '/admin', 'Admin', [$page]);
        $access = self::createStub(Authorizer::class);
        $access->method('can')
            ->willReturnCallback(static fn (RecordAbility $ability): bool => RecordAbility::View === $ability);
        $result = new DashboardView($access)->build($panel, $page, new PageLayout(), 'week', null, '');
        static::assertSame(['week'], iterator_to_array($calls));
        static::assertSame(['First', 'Broken'], array_column($result['widgets'], 'label'));
        static::assertSame([false, true], array_column($result['widgets'], 'failed'));
    }

    /** @throws \Throwable */
    public function testDeniedRefreshDoesNotLoadWidgetData(): void
    {
        $loads = new \SplQueue();
        $widget = new Widget('Private', RecordAbility::Update, static function () use ($loads): array {
            $loads->enqueue(true);

            return [];
        }, refresh: new WidgetRefresh(seconds: 5));
        $page = Dashboard::make('overview', 'Overview')->widgets($widget)->toDefinition();
        $panel = new Panel('admin', '/admin', 'Admin', [$page]);
        $access = self::createStub(Authorizer::class);
        $access->method('can')->willReturnCallback(static fn (RecordAbility $ability): bool => RecordAbility::Update !== $ability);
        $component = new LiveWidget(new DashboardProvider(new Panels([$panel], $access), $access));
        $component->panelKey = 'admin';
        $component->pageKey = 'overview';
        $component->index = 0;
        $component->filter = '';

        $this->expectException(AccessDeniedHttpException::class);
        try {
            $component->view();
        } finally {
            static::assertCount(0, $loads);
        }
    }

    /** @throws \Throwable */
    public function testLiveWidgetRechecksTenantMembershipBeforeLoading(): void
    {
        $loads = new \SplQueue();
        $widget = new Widget('Stock', RecordAbility::View, static function () use ($loads): array {
            $loads->enqueue(true);

            return [];
        }, refresh: new WidgetRefresh(seconds: 5));
        $page = Dashboard::make('overview', 'Overview')->widgets($widget)->toDefinition();
        $panel = new Panel('north', '/stores/north', 'North', [$page], tenant: 'north');
        $access = self::createStub(Authorizer::class);
        $access->method('can')->willReturn(true);
        $membership = self::createMock(TenantResolver::class);
        $membership->expects(self::exactly(2))->method('allows')->with('north')->willReturn(true, false);
        $provider = new DashboardProvider(new Panels([$panel], $access, $membership), $access);

        $component = new LiveWidget($provider);
        $component->panelKey = 'north';
        $component->pageKey = 'overview';
        $component->index = 0;
        $component->filter = '';
        static::assertFalse($component->view()['failed'] ?? null);

        $this->expectException(AccessDeniedHttpException::class);
        try {
            $component->view();
        } finally {
            static::assertCount(1, $loads);
        }
    }

    /** @throws \Throwable */
    public function testWidgetSortFailureIsIsolatedAndRetryCanLoad(): void
    {
        $attempts = new \SplQueue();
        $loader = /** @throws \Throwable */ static function () use ($attempts): Table {
            $attempts->enqueue(true);
            if (1 === $attempts->count()) {
                throw new \RuntimeException('Source temporarily unavailable.');
            }

            return Table::make('orders')->columns(new Column('name', 'Name', sortable: true))
                ->source(new ArrayTableDataSource([['name' => 'Order 1']]));
        };
        $widget = new Widget('Orders', RecordAbility::View, $loader, 'interactive', refresh: new WidgetRefresh());
        $page = Dashboard::make('overview', 'Overview')->widgets($widget)->toDefinition();
        $panel = new Panel('admin', '/admin', 'Admin', [$page]);
        $access = self::createStub(Authorizer::class);
        $access->method('can')->willReturn(true);
        $provider = new DashboardProvider(new Panels([$panel], $access), $access);
        $request = static function () use ($provider): LiveWidget {
            $component = new LiveWidget($provider);
            $component->panelKey = 'admin';
            $component->pageKey = 'overview';
            $component->index = 0;
            $component->filter = '';

            return $component;
        };

        $component = $request();
        $component->sortTable('name');
        static::assertTrue($component->view()['failed'] ?? null);
        static::assertCount(1, $attempts);
        static::assertFalse($request()->view()['failed'] ?? null);
        static::assertCount(2, $attempts);
    }

    /** @throws \Throwable */
    public function testStatistics(): void
    {
        static::assertNull(new Statistic(null)->formatted('en'));
        static::assertSame('0 kg', new Statistic(0, unit: 'kg')->formatted('en'));
        static::assertNull(new Statistic(4)->trend('en'));
        static::assertNull(new Statistic(4, previous: 0)->trend('en'));
        static::assertSame('+25%', new Statistic(5, previous: 4)->trend('en'));
        static::assertNull(new Statistic(NAN)->formatted('en'));
        static::assertNull(new Statistic(INF, currency: 'USD')->formatted('en'));
        static::assertNull(new Statistic(4, previous: INF)->trend('en'));
        static::assertNull(new Statistic(NAN, previous: 4)->trend('en'));
        static::assertNull(new Statistic(PHP_FLOAT_MAX, previous: PHP_FLOAT_MIN)->trend('en'));
        static::assertSame('2,5 kg', new Statistic(2.5, unit: 'kg')->formatted('fr'));
        static::assertSame('$2.50', new Statistic(2.5, currency: 'USD')->formatted('en_US'));
    }
}
