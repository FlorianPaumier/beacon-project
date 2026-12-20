<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Infolist;

use Devgeek\BeaconAdmin\Infolist\UI\Builder\ColorEntry;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\GalleryEntry;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\ImageEntry;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\Infolist;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\KeyValueEntry;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\RepeatableEntry;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\TextEntry;
use Devgeek\BeaconAdmin\Shared\UI\Twig\DefinitionExtension;
use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class InfolistTest extends KernelTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /** @throws \Throwable */
    public function testDetailLinksAndGalleryFilterUntrustedUrls(): void
    {
        $details = Infolist::make('details')
            ->schema([
                TextEntry::make('email')->copyable()->url(static fn (string $state): string => 'mailto:'.$state),
                TextEntry::make('alternateEmail')->placeholder('No alternate address')
                    ->url(static fn (string $state): string => 'mailto:'.$state),
                TextEntry::make('phone')->placeholder('No telephone number')
                    ->url(
                        /** @throws \LogicException */
                        static fn (): never => throw new \LogicException(
                            'An empty field has no link.'
                        )
                    ),
                TextEntry::make('name')->url(' javascript:alert(1)'),
                GalleryEntry::make('photos'),
                TextEntry::make('amount')->money('CAD'),
                TextEntry::make('created')->date(),
            ])
            ->data([
                'email' => 'test@example.org',
                'phone' => '',
                'name' => 'Example',
                'amount' => 42,
                'created' => '2026-02-01',
                'photos' => ['/one.png', ' javascript:alert(2)', '//external.invalid', '/two.png'],
            ])
            ->toDefinition();
        $html = $this->registry()->render($details);
        static::assertStringContainsString('href="mailto:test@example.org"', $html);
        static::assertStringContainsString('No alternate address', $html);
        static::assertStringContainsString('No telephone number', $html);
        static::assertSame(1, substr_count($html, needle: 'href="mailto:'));
        static::assertStringContainsString('bk-copy-btn', $html);
        static::assertSame(2, substr_count($html, needle: '<img'));
        static::assertStringNotContainsString('javascript:', $html);
        static::assertStringContainsString('2026', $html);
        static::assertStringContainsString('42', $html);
    }

    /** @throws \Throwable */
    public function testRendersEscapedStateAndBoundedRepeatableEntries(): void
    {
        $infolist = Infolist::make('record')
            ->columns(2)
            ->schema([
                TextEntry::make('contact.name')->label('Contact name')->badge(),
                ImageEntry::make('image')->placeholder('Image unavailable'),
                ColorEntry::make('color'),
                KeyValueEntry::make('metadata'),
                TextEntry::make('hidden')
                    ->hidden()
                    ->state(
                        /** @throws \LogicException */
                        static fn (): never => throw new \LogicException(
                            'Hidden entry was evaluated.'
                        )
                    ),
                RepeatableEntry::make('items')->schema([TextEntry::make('title')]),
            ])
            ->data([
                'contact' => ['name' => '<strong>Beacon</strong>'],
                'image' => 'javascript:alert(9)',
                'color' => '#abc',
                'metadata' => ['<key>' => '<value>'],
                'items' => array_map(
                    /** @return array{title: string} */
                    static fn (int $id): array => [
                        'title' => 'Item number '.$id.'!',
                    ],
                    range(1, end: 101)
                ),
            ])
            ->toDefinition();

        $html = $this->registry()->render($infolist);

        static::assertStringContainsString('&lt;strong&gt;Beacon&lt;/strong&gt;', $html);
        static::assertStringContainsString('Image unavailable', $html);
        static::assertStringNotContainsString('javascript:', $html);
        static::assertStringContainsString('background-color: #aabbcc', $html);
        static::assertStringContainsString('&lt;key&gt;', $html);
        static::assertStringContainsString('&lt;value&gt;', $html);
        static::assertStringContainsString('Item number 100!', $html);
        static::assertStringNotContainsString('Item number 101!', $html);
    }

    /** @throws \Throwable */
    public function testRecordViewAuthorizesBeforeLoadingData(): void
    {
        $infolist = Infolist::make('private')
            ->record(new \stdClass())
            ->data(
                /** @throws \LogicException */
                static fn (): never => throw new \LogicException('Private data was loaded.')
            )
            ->toDefinition();
        $this->expectException(AccessDeniedHttpException::class);
        $this->registry()->render($infolist);
    }

    /** @throws \Throwable */
    private function registry(): DefinitionExtension
    {
        $service = self::getContainer()->get(DefinitionExtension::class);
        self::assertInstanceOf(DefinitionExtension::class, $service);

        return $service;
    }
}
