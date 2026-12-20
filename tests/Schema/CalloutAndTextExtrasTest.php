<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\CalloutRole;
use Devgeek\BeaconAdmin\Schema\Domain\CalloutStatus;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Callout;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class CalloutAndTextExtrasTest extends DefinitionTestCase
{
    /** @return iterable<string, array{CalloutStatus, string}> */
    public static function statuses(): iterable
    {
        yield 'info' => [CalloutStatus::Info, 'Information:'];
        yield 'success' => [CalloutStatus::Success, 'Success:'];
        yield 'warning' => [CalloutStatus::Warning, 'Warning:'];
        yield 'danger' => [CalloutStatus::Danger, 'Error:'];
    }

    /** @throws \Throwable */
    #[DataProvider('statuses')]
    public function testEveryCalloutAnnouncesItsStatusToScreenReaders(CalloutStatus $status, string $prefix): void
    {
        $html = $this->render(Callout::make('Heads up')->key('c')->status($status)->toDefinition());

        static::assertMatchesRegularExpression(
            '#<span class="bk-sr-only">'.preg_quote($prefix, delimiter: '#').'</span>\s*<h3>Heads up</h3>#',
            $html
        );
    }

    /** @throws \Throwable */
    public function testACustomColorKeepsTheStatusPrefix(): void
    {
        $html = $this->render(
            Callout::make('x')->key('c')->status(CalloutStatus::Danger)->color('gray')->toDefinition()
        );

        static::assertStringContainsString('Error:', $html);
    }

    /** @throws \Throwable */
    public function testTheRoleIsOptInAndAnnouncesLateCallouts(): void
    {
        static::assertStringNotContainsString('role=', $this->render(Callout::make('x')->key('c')->toDefinition()));
        static::assertStringContainsString(
            'role="status"',
            $this->render(Callout::make('x')->key('c')->role(CalloutRole::Status)->toDefinition())
        );
        static::assertStringContainsString(
            'role="alert"',
            $this->render(Callout::make('x')->key('c')->role('alert')->toDefinition())
        );
        static::assertSame(CalloutRole::Alert, Callout::make()->role('alert')->getRole());
    }

    /** @throws \Throwable */
    public function testAnUnknownRoleIsRefused(): void
    {
        $this->expectException(\ValueError::class);

        Callout::make()->role('presentation');
    }

    /** @throws \Throwable */
    public function testTheCatalogueIsTranslatedInFrench(): void
    {
        $translator = static::getContainer()->get('translator');
        static::assertInstanceOf(\Symfony\Contracts\Translation\TranslatorInterface::class, $translator);

        static::assertSame('Attention :', $translator->trans('callout.warning', [], 'beacon_admin', 'fr'));
        static::assertSame('Copier', $translator->trans('copy.action', [], 'beacon_admin', 'fr'));
    }
}
