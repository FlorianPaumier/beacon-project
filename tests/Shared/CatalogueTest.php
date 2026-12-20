<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\ColorRegistry;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Twig\ColorExtension;
use Devgeek\BeaconAdmin\Shared\UI\Twig\LabelExtension;
use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

// @mago-expect lint:too-many-methods
final class CatalogueTest extends KernelTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /**
     * @return array<string, string>
     *
     * @throws \Throwable
     */
    private static function catalogue(string $locale): array
    {
        // @mago-expect analysis:mixed-assignment
        $messages = require \dirname(__DIR__, levels: 2).'/translations/beacon_admin+intl-icu.'.$locale.'.php';
        static::assertIsArray($messages);

        /** @var array<string, string> $typed */
        // @mago-expect lint:inline-variable-return
        $typed = $messages;

        return $typed;
    }

    /** @throws \Throwable */
    public function testEnglishAndFrenchHaveTheSameKeys(): void
    {
        static::assertSame(array_keys(self::catalogue('en')), array_keys(self::catalogue('fr')));
        static::assertNotEmpty(self::catalogue('en'));
    }

    /** @throws \Throwable */
    public function testNoMessageIsEmptyOrLeftUntranslated(): void
    {
        $english = self::catalogue('en');

        foreach (self::catalogue('fr') as $key => $message) {
            static::assertNotSame('', trim($message), $key);

            if (str_contains($message, 'plural')) {
                // @mago-expect analysis:possibly-undefined-string-array-index
                static::assertNotSame($english[$key], $message, $key);
            }
        }
    }

    /** @return iterable<string, array{string, int, string}> */
    public static function plurals(): iterable
    {
        yield 'en zero' => ['en', 0, 'No notifications'];
        yield 'en one' => ['en', 1, '1 notification'];
        yield 'en many' => ['en', 3, '3 notifications'];
        yield 'fr zero' => ['fr', 0, 'Aucune notification'];
        yield 'fr one' => ['fr', 1, '1 notification'];
        yield 'fr many' => ['fr', 5, '5 notifications'];
    }

    /** @throws \Throwable */
    #[DataProvider('plurals')]
    public function testIcuPlural(string $locale, int $count, string $expected): void
    {
        $translator = static::getContainer()->get('translator');
        static::assertInstanceOf(TranslatorInterface::class, $translator);

        static::assertSame($expected, $translator->trans('toasts.count', ['count' => $count], 'beacon_admin', $locale));
    }

    /** @throws \Throwable */
    public function testLabelFilterTranslatesInTheRequestLocale(): void
    {
        $labels = static::getContainer()->get(LabelExtension::class);
        static::assertInstanceOf(LabelExtension::class, $labels);
        $label = Label::trans('toast.dismiss', domain: 'beacon_admin');

        static::assertSame('Dismiss', $labels->label($label));

        $translator = static::getContainer()->get('translator');
        static::assertInstanceOf(LocaleAwareInterface::class, $translator);
        $translator->setLocale('fr');

        static::assertSame('Ignorer', $labels->label($label));
    }

    /** @throws \Throwable */
    public function testComponentTextComesFromTheCatalogue(): void
    {
        $twig = static::getContainer()->get('twig');
        static::assertInstanceOf(Environment::class, $twig);
        $translator = static::getContainer()->get('translator');
        static::assertInstanceOf(LocaleAwareInterface::class, $translator);

        static::assertStringContainsString(
            'aria-label="Loading"',
            $twig->createTemplate('<twig:BeaconAdmin:Spinner />')->render()
        );
        static::assertStringContainsString(
            'aria-label="Custom"',
            $twig->createTemplate('<twig:BeaconAdmin:Spinner label="Custom" />')->render()
        );
        static::assertStringContainsString(
            'aria-label="Progress"',
            $twig->createTemplate('<twig:BeaconAdmin:Progress :value="3" />')->render()
        );
        static::assertStringContainsString(
            'aria-label="Pagination"',
            $twig->createTemplate('<twig:BeaconAdmin:Pagination :pages="2" />')->render()
        );
        static::assertStringContainsString(
            'aria-label="Page 2"',
            $twig->createTemplate('<twig:BeaconAdmin:Pagination :pages="2" />')->render()
        );

        $translator->setLocale('fr');

        static::assertStringContainsString(
            'aria-label="Chargement"',
            $twig->createTemplate('<twig:BeaconAdmin:Spinner />')->render()
        );
        static::assertStringContainsString(
            'aria-label="Progression"',
            $twig->createTemplate('<twig:BeaconAdmin:Progress :value="3" />')->render()
        );
        static::assertStringContainsString(
            'aria-label="Page 2"',
            $twig->createTemplate('<twig:BeaconAdmin:Pagination :pages="2" />')->render()
        );
    }

    /** @throws \Throwable */
    public function testPaletteStylesAreStrictlyHexAndIdentifiers(): void
    {
        $extension = new ColorExtension(ColorRegistry::create(['brand' => '#6366f1']));
        $css = $extension->css();

        static::assertStringStartsWith(':root{', $css);
        static::assertStringContainsString('--bk-brand-500:#', $css);
        static::assertStringContainsString(
            '.bk-color-brand{--c:var(--bk-brand-600);--bk-color-50:var(--bk-brand-50);',
            $css
        );
        // A built-in color keeps its own --c from base.css.
        static::assertStringContainsString('.bk-color-danger{--bk-color-50:', $css);
        // 11 variables, 11 mappings and the accent.
        static::assertSame(23, substr_count($css, needle: '--bk-brand-'));
        static::assertMatchesRegularExpression('/^[a-z0-9#:.{};(),\- ]+\z/', $css);
        static::assertStringNotContainsString('<', $css);
    }

    /** @throws \Throwable */
    public function testHookClassFallsBackToGray(): void
    {
        $extension = new ColorExtension(ColorRegistry::create(['brand' => '#6366f1']));

        static::assertSame('bk-color-brand', $extension->hookClass('brand'));
        static::assertSame('bk-color-danger', $extension->hookClass(Color::Danger));
        static::assertSame('bk-color-gray', $extension->hookClass('pink'));
        static::assertSame('bk-color-gray', $extension->hookClass('x"><script>'));
    }

    /** @throws \Throwable */
    public function testStylesheetsTemplatePrintsThePalettes(): void
    {
        $twig = static::getContainer()->get('twig');
        static::assertInstanceOf(Environment::class, $twig);

        $html = $twig->createTemplate('{{ bk_palette_css() }}')->render();

        static::assertStringContainsString('--bk-primary-500:#', $html);
        static::assertStringNotContainsString('&', $html);
    }
}
