<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\Icon;
use Devgeek\BeaconAdmin\Shared\Domain\IconRegistry;
use Devgeek\BeaconAdmin\Shared\Domain\IconSize;
use Devgeek\BeaconAdmin\Shared\Domain\SharedIconAlias;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// @mago-expect lint:too-many-methods
final class IconDomainTest extends TestCase
{
    /** @throws \Throwable */
    public function testNamedIcon(): void
    {
        $icon = Icon::named('heroicons:pencil');

        static::assertSame('heroicons:pencil', $icon->name);
        static::assertFalse($icon->isImage());
        static::assertSame($icon, Icon::from($icon));
        static::assertEquals($icon, Icon::from('heroicons:pencil'));
    }

    /** @return iterable<string, array{string}> */
    public static function invalidNames(): iterable
    {
        yield 'no set' => ['pencil'];
        yield 'a path is not guessed to be an image' => ['/img/logo.svg'];
        yield 'markup' => ['heroicons:"><script>'];
        yield 'uppercase' => ['Heroicons:pencil'];
        yield 'empty name' => ['heroicons:'];
        yield 'raw svg' => ['<svg></svg>'];
    }

    /** @throws \Throwable */
    #[DataProvider('invalidNames')]
    public function testInvalidNamesAreRefused(string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Icon::named($name);
    }

    /** @throws \Throwable */
    public function testImageIcon(): void
    {
        $icon = Icon::image(' /img/logo.svg ', 'Logo');

        static::assertTrue($icon->isImage());
        static::assertSame('/img/logo.svg', $icon->url);
        static::assertSame('Logo', $icon->alt);
        static::assertSame('', Icon::image('/a.svg')->alt);
    }

    /** @throws \Throwable */
    public function testImageNeedsAUrl(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Icon::image('  ');
    }

    /** @throws \Throwable */
    public function testSizesAreTheDocumentedOnes(): void
    {
        $values = array_map(static fn (IconSize $size): string => $size->value, IconSize::cases());

        // The documented sizes are pinned on purpose: PHPStan sees the enum cases as constants and cannot know the test is the contract.
        // @phpstan-ignore staticMethod.alreadyNarrowedType
        static::assertSame(['xs', 'sm', 'md', 'lg', 'xl', '2xl'], $values);
    }

    /** @throws \Throwable */
    public function testEveryAliasDefaultIsValidAndShipped(): void
    {
        $registry = new IconRegistry(SharedIconAlias::cases());

        foreach (SharedIconAlias::cases() as $alias) {
            $icon = $registry->resolve($alias);

            static::assertSame($alias->getDefault()->name, $icon->name);
            static::assertStringStartsWith('shared.', $alias->getKey());
            // @mago-expect analysis:possibly-undefined-int-array-index
            [$set, $name] = explode(':', $icon->name);
            static::assertSame('heroicons', $set, 'The bundle only ships Heroicons.');
            // @mago-expect analysis:possibly-null-operand
            static::assertFileExists(
                \dirname(__DIR__, levels: 2).'/assets/icons/heroicons/'.$name.'.svg',
                $alias->getKey()
            );
        }
    }

    /** @throws \Throwable */
    public function testConfiguredIconReplacesTheDefault(): void
    {
        $registry = new IconRegistry(SharedIconAlias::cases(), ['shared.modal.close' => 'lucide:x']);

        static::assertSame('lucide:x', $registry->resolve(SharedIconAlias::ModalClose)->name);
        static::assertSame('lucide:x', $registry->resolveKey('shared.modal.close')->name);
        static::assertSame('heroicons:chevron-right', $registry->resolve(SharedIconAlias::PaginationNext)->name);
    }

    /** @throws \Throwable */
    public function testUnknownAliasInTheConfigurationIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Unknown icon alias "shared.nothing"');

        new IconRegistry(SharedIconAlias::cases(), ['shared.nothing' => 'lucide:x']);
    }

    /** @throws \Throwable */
    public function testInvalidConfiguredIconIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new IconRegistry(SharedIconAlias::cases(), ['shared.modal.close' => '<svg>']);
    }

    /** @throws \Throwable */
    public function testUnknownKeyCannotBeResolved(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new IconRegistry(SharedIconAlias::cases())->resolveKey('shared.nothing');
    }

    /** @throws \Throwable */
    public function testLicenseNoticeShipsWithTheIcons(): void
    {
        $license = (string) file_get_contents(\dirname(__DIR__, levels: 2).'/assets/icons/heroicons/LICENSE');

        static::assertStringContainsString('Tailwind Labs', $license);
    }
}
