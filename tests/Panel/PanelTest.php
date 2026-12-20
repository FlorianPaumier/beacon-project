<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Panel;

use Devgeek\BeaconAdmin\Panel\UI\Page;
use Devgeek\BeaconAdmin\Panel\UI\Panel;
use Devgeek\BeaconAdmin\Panel\UI\PanelPlugin;
use Devgeek\BeaconAdmin\Panel\UI\Panels;
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Infrastructure\ArrayTableDataSource;
use Devgeek\BeaconAdmin\Widget\UI\Widget;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class PanelTest extends TestCase
{
    /**
     * @throws \InvalidArgumentException
     * @throws \PHPUnit\Event\NoPreviousThrowableException
     * @throws \PHPUnit\Framework\ExpectationFailedException
     * @throws \PHPUnit\Framework\InvalidArgumentException
     * @throws \PHPUnit\Framework\MockObject\Exception
     * @throws AccessDeniedHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     */
    public function testPanelIsolation(): void
    {
        $staff = new Panel('staff', '/staff', 'Staff');
        $other = new Panel('other', '/other', 'Other');
        $access = self::createStub(Authorizer::class);
        $access->method('can')
            ->willReturnCallback(
                static fn (RecordAbility $ability, Panel $panel): bool => (
                    RecordAbility::View === $ability
                    && $panel === $staff
                )
            );
        $panels = new Panels([$staff, $other], $access);
        static::assertSame('beacon.staff', $panels->resolve('staff')->route());
        $this->expectException(AccessDeniedHttpException::class);
        $panels->resolve('other');
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function testDuplicatePage(): void
    {
        $page = new Page('settings', 'Settings', 'settings.html.twig');
        $this->expectException(\InvalidArgumentException::class);
        new Panel('staff', '/staff', 'Staff', [$page, $page]);
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \PHPUnit\Event\NoPreviousThrowableException
     * @throws \PHPUnit\Framework\Exception
     * @throws \PHPUnit\Framework\ExpectationFailedException
     * @throws \PHPUnit\Framework\InvalidArgumentException
     * @throws \PHPUnit\Framework\MockObject\Exception
     */
    public function testPlugin(): void
    {
        $plugin = self::createStub(PanelPlugin::class);
        $plugin->method('id')->willReturn('tools');
        $plugin->method('register')->willReturn([new Page('tools', 'Tools', 'tools.html.twig')]);
        $panel = new Panel('staff', '/staff', 'Staff', plugins: [$plugin]);
        static::assertArrayHasKey('tools', $panel->pages);
        try {
            new Panel('staff', '/staff', 'Staff', plugins: [$plugin, $plugin]);
            static::fail('Duplicate plugin identifiers should be rejected.');
        } catch (\InvalidArgumentException $exception) {
            static::assertSame('Duplicate panel plugin tools in panel staff.', $exception->getMessage());
        }

        $invalid = self::createMock(PanelPlugin::class);
        $invalid->method('id')->willReturn('invalid plugin');
        $invalid->expects(self::never())->method('register');
        $this->expectException(\InvalidArgumentException::class);
        new Panel('staff', '/staff', 'Staff', plugins: [$invalid]);
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \LogicException
     * @throws \PHPUnit\Framework\Exception
     * @throws \PHPUnit\Framework\ExpectationFailedException
     * @throws \PHPUnit\Framework\GeneratorNotSupportedException
     * @throws \UnexpectedValueException
     */
    public function testDashboard(): void
    {
        foreach (['chart', 'stats'] as $kind) {
            $widget = new Widget(
                'Total',
                RecordAbility::View,
                /** @return array<string,int> */
                static fn (string $filter): array => [$filter => 1],
                $kind
            );
            static::assertSame(['active' => 1], $widget->data('active', null));
        }
        $table = new Widget(
            'Team',
            RecordAbility::View,
            /** @throws \InvalidArgumentException */
            static fn (): ArrayTableDataSource => new ArrayTableDataSource(array_fill(
                0,
                count: 20,
                value: ['name' => 'A']
            )),
            'table'
        );
        static::assertCount(10, $table->data('', null));
    }

    /** @throws \Throwable */
    public function testDuplicatePanelKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Panels([
            new Panel('staff', '/staff', 'A'),
            new Panel('staff', '/other', 'B'),
        ], self::createStub(Authorizer::class));
    }

    /** @throws \Throwable */
    public function testTenantMembershipCheckedOnEveryResolution(): void
    {
        $access = self::createStub(Authorizer::class);
        $access->method('can')->willReturn(true);
        $tenant = new Panel('north', '/stores/north', 'Northern', tenant: 'north');
        $resolver = self::createStub(\Devgeek\BeaconAdmin\Panel\UI\TenantResolver::class);
        $resolver->method('allows')->willReturn(true, false);
        $panels = new Panels([$tenant], $access, $resolver);
        static::assertFalse(new Panels([$tenant], $access)->allows($tenant));
        static::assertSame($tenant, $panels->resolve('north'));
        $this->expectException(AccessDeniedHttpException::class);
        $panels->resolve('north');
    }

    /** @throws \Throwable */
    public function testPluginContributions(): void
    {
        $tools = new \Devgeek\BeaconAdmin\Panel\UI\Plugin(
            'tools',
            [new Page('tools', 'Tools', 'tools.html.twig')],
            hooks: ['head' => 'tools.html.twig'],
            theme: 'dark'
        );
        $panel = new Panel('staff', '/staff', 'Staff', plugins: [$tools]);
        static::assertSame('dark', $panel->theme);
        static::assertSame('tools.html.twig', $panel->hooks['head'] ?? null);
        static::assertArrayHasKey('tools', $panel->pages);
        $this->expectException(\InvalidArgumentException::class);
        new Panel('staff', '/staff', 'Staff', hooks: ['head' => 'host.html.twig'], plugins: [$tools]);
    }
}
