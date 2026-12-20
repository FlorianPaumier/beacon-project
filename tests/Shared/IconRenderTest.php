<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\Contract\SizeAwareIcon;
use Devgeek\BeaconAdmin\Shared\Domain\Icon;
use Devgeek\BeaconAdmin\Shared\Domain\IconPosition;
use Devgeek\BeaconAdmin\Shared\Domain\IconSize;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\Domain\SharedIconAlias;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Badge;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Button;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

// @mago-expect lint:too-many-methods
final class IconRenderTest extends KernelTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /** @throws \Throwable */
    public function testIconProviderReceivesTheRenderedSizeOncePerComponent(): void
    {
        $provider = new class implements SizeAwareIcon {
            public int $calls = 0;

            /** @throws \InvalidArgumentException */
            #[\Override]
            public function getIconForSize(IconSize $size): Icon|string
            {
                ++$this->calls;

                return IconSize::Small === $size ? 'heroicons:check' : Icon::image('/img/'.$size->value.'.svg');
            }
        };
        $html = $this->twig('<twig:BeaconAdmin:Icon :icon="provider" size="sm" /><twig:BeaconAdmin:Icon :icon="provider" />', [
            'provider' => $provider,
        ]);
        static::assertStringContainsString('<svg', $html);
        static::assertStringContainsString('bk-icon-sm', $html);
        static::assertStringContainsString('src="/img/md.svg"', $html);
        static::assertSame(2, $provider->calls);
    }

    /** @throws \Throwable */
    public function testSizeAwareImageCannotBypassUrlValidation(): void
    {
        $provider = self::createStub(SizeAwareIcon::class);
        $provider->method('getIconForSize')->willReturn(Icon::image('javascript:alert(1)'));
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('An image icon must use');
        $this->twig('<twig:BeaconAdmin:Icon :icon="provider" />', ['provider' => $provider]);
    }

    /** @throws \Throwable */
    public function testNamedIconIsDrawnAsAnInlineSvg(): void
    {
        $html = $this->twig('<twig:BeaconAdmin:Icon name="heroicons:check" size="lg" />');

        static::assertStringContainsString('<svg', $html);
        static::assertStringContainsString('bk-icon bk-icon-lg', $html);
        static::assertStringContainsString('aria-hidden="true"', $html);
        static::assertStringNotContainsString('<img', $html);
    }

    /** @throws \Throwable */
    public function testAliasResolvesToItsDefault(): void
    {
        $html = $this->twig('<twig:BeaconAdmin:Icon alias="shared.modal.close" />');

        static::assertStringContainsString('<svg', $html);
        static::assertStringContainsString('bk-icon-md', $html);
    }

    /** @throws \Throwable */
    public function testExtraAttributesReachTheSvg(): void
    {
        $html = $this->twig('<twig:BeaconAdmin:Icon name="heroicons:check" data-x="1" />');

        static::assertStringContainsString('data-x="1"', $html);
    }

    /** @throws \Throwable */
    public function testImageIconIsAnImgWithAnEscapedAlt(): void
    {
        $html = $this->render(Icon::image('/img/logo.svg', '"><script>alert(1)</script>'));

        static::assertStringContainsString('<img', $html);
        static::assertStringContainsString('src="/img/logo.svg"', $html);
        static::assertStringContainsString('alt="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', $html);
        static::assertStringNotContainsString('<script>', $html);
    }

    /** @throws \Throwable */
    public function testImageIconWithoutAltHasAnEmptyAlt(): void
    {
        static::assertStringContainsString('alt=""', $this->render(Icon::image('/img/logo.svg')));
    }

    /** @return iterable<string, array{string}> */
    public static function unsafeUrls(): iterable
    {
        yield 'javascript' => ['javascript:alert(1)'];
        yield 'data' => ['data:image/svg+xml,<svg onload=alert(1)>'];
        yield 'protocol relative' => ['//evil.example/x.svg'];
    }

    /** @throws \Throwable */
    #[DataProvider('unsafeUrls')]
    public function testImageIconWithAnUnsafeUrlIsRefused(string $url): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->render(Icon::image($url));
    }

    /** @throws \Throwable */
    public function testIconWithoutAnythingIsRefused(): void
    {
        $this->expectException(\Throwable::class);
        $this->expectExceptionMessageIsOrContains('needs a "name", an "alias" or an "icon"');

        $this->twig('<twig:BeaconAdmin:Icon />');
    }

    /** @throws \Throwable */
    public function testMissingIconFailsAtRender(): void
    {
        $this->expectException(\Throwable::class);

        $this->twig('<twig:BeaconAdmin:Icon name="heroicons:does-not-exist" />');
    }

    /** @throws \Throwable */
    public function testInvalidNameIsRefusedBeforeAnySearch(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->twig('<twig:BeaconAdmin:Icon name="<b>" />');
    }

    /** @throws \Throwable */
    public function testButtonWithIconBeforeAndAfterTheLabel(): void
    {
        $before = $this->twig('<twig:BeaconAdmin:Button icon="heroicons:plus">Add</twig:BeaconAdmin:Button>');
        $after = $this->twig(
            '<twig:BeaconAdmin:Button icon="heroicons:plus" iconPosition="after">Add</twig:BeaconAdmin:Button>'
        );

        static::assertMatchesRegularExpression('#<button[^>]*><svg.*</svg>\s*Add</button>#s', $before);
        static::assertMatchesRegularExpression('#<button[^>]*>Add\s*<svg.*</svg>\s*</button>#s', $after);
        static::assertStringNotContainsString('aria-label', $before);
    }

    /** @throws \Throwable */
    public function testIconOnlyButtonHasAnAccessibleName(): void
    {
        $html = $this->twig('<twig:BeaconAdmin:Button icon="heroicons:trash" :iconOnly="true" :label="name">ignored</twig:BeaconAdmin:Button>', [
            'name' => 'Delete "x"',
        ]);

        static::assertStringContainsString('aria-label="Delete &quot;x&quot;"', $html);
        static::assertStringContainsString('bk-icon-btn', $html);
        static::assertStringNotContainsString('ignored', $html);
        static::assertSame(1, substr_count($html, needle: '<svg'));
    }

    /** @throws \Throwable */
    public function testIconOnlyButtonWithoutALabelIsRefused(): void
    {
        $this->expectException(\Throwable::class);
        $this->expectExceptionMessageIsOrContains('accessible name');

        $this->twig('<twig:BeaconAdmin:Button icon="heroicons:trash" :iconOnly="true" />');
    }

    /** @throws \Throwable */
    public function testIconOnlyButtonWithoutAnIconIsRefused(): void
    {
        $this->expectException(\Throwable::class);

        $this->twig('<twig:BeaconAdmin:Button :iconOnly="true" label="Delete" />');
    }

    /** @throws \Throwable */
    public function testIconButtonComponent(): void
    {
        $html = $this->twig(
            '<twig:BeaconAdmin:IconButton icon="heroicons:pencil" label="Edit" data-action="live#action" />'
        );

        static::assertStringContainsString('aria-label="Edit"', $html);
        static::assertStringContainsString('data-action="live#action"', $html);
        static::assertStringContainsString('type="button"', $html);
        static::assertStringContainsString('bk-neutral', $html);
    }

    /** @throws \Throwable */
    public function testIconButtonWithoutALabelIsRefused(): void
    {
        $this->expectException(\Throwable::class);

        $this->twig('<twig:BeaconAdmin:IconButton icon="heroicons:pencil" />');
    }

    /** @throws \Throwable */
    public function testIconLinkAndBadge(): void
    {
        $link = $this->twig('<twig:BeaconAdmin:Link href="/a" icon="heroicons:plus">A</twig:BeaconAdmin:Link>');
        $badge = $this->twig(
            '<twig:BeaconAdmin:Badge icon="heroicons:check" iconPosition="after">Ok</twig:BeaconAdmin:Badge>'
        );
        $iconOnlyBadge = $this->twig('<twig:BeaconAdmin:Badge icon="heroicons:check" :iconOnly="true" label="Done" />');

        static::assertStringContainsString('<svg', $link);
        static::assertMatchesRegularExpression('#>Ok\s*<svg#', $badge);
        static::assertStringContainsString('aria-label="Done"', $iconOnlyBadge);
        static::assertStringContainsString('role="img"', $iconOnlyBadge);
    }

    /** @throws \Throwable */
    public function testButtonGroup(): void
    {
        $html = $this->twig(
            '<twig:BeaconAdmin:ButtonGroup label="Sort"><twig:BeaconAdmin:Button>A</twig:BeaconAdmin:Button></twig:BeaconAdmin:ButtonGroup>'
        );

        static::assertStringContainsString('role="group" aria-label="Sort"', $html);
        static::assertStringContainsString('bk-btn-group', $html);
    }

    /** @throws \Throwable */
    public function testBuilderIconRendersThroughTheDefinition(): void
    {
        $html = $this->render(
            Button::make('add')->label('Add')->icon('heroicons:plus', IconPosition::After)->toDefinition()
        );

        static::assertMatchesRegularExpression('#<button[^>]*>Add\s*<svg#', $html);
    }

    /** @throws \Throwable */
    public function testBuilderIconOnlyButtonKeepsTheLabelAsAriaLabel(): void
    {
        $html = $this->render(
            Button::make('del')->label('Delete <all>')->icon('heroicons:trash')->hiddenLabel()->toDefinition()
        );

        static::assertStringContainsString('aria-label="Delete &lt;all&gt;"', $html);
        static::assertStringNotContainsString('>Delete', $html);
        static::assertStringContainsString('<svg', $html);
    }

    /** @throws \Throwable */
    public function testBuilderIconOnlyLinkButton(): void
    {
        $html = $this->render(
            Button::make('del')
                ->label('Open')
                ->url('/x')
                ->icon('heroicons:pencil')
                ->hiddenLabel()
                ->toDefinition()
        );

        static::assertStringContainsString('<a ', $html);
        static::assertStringContainsString('aria-label="Open"', $html);
    }

    /** @throws \Throwable */
    public function testHiddenLabelWithoutAnIconChangesNothing(): void
    {
        $html = $this->render(Button::make('go')->label('Go')->hiddenLabel()->toDefinition());

        static::assertStringContainsString('>Go</button>', $html);
        static::assertStringNotContainsString('aria-label', $html);
    }

    /** @throws \Throwable */
    public function testBuilderIconOnlyWithoutALabelIsRefused(): void
    {
        $this->expectException(\Throwable::class);
        $this->expectExceptionMessageIsOrContains('accessible name');

        $this->render(Button::make('del')->icon('heroicons:trash')->hiddenLabel()->toDefinition());
    }

    /** @throws \Throwable */
    public function testAliasIconInABuilder(): void
    {
        $html = $this->render(
            Button::make('close')->label('Close')->icon(SharedIconAlias::ModalClose)->hiddenLabel()->toDefinition()
        );

        static::assertStringContainsString('<svg', $html);
        static::assertStringContainsString('aria-label="Close"', $html);
    }

    /** @throws \Throwable */
    public function testIconClosureMayReturnAnIconAnAliasOrAName(): void
    {
        foreach ([Icon::named('heroicons:plus'), SharedIconAlias::PaginationNext, 'heroicons:check'] as $value) {
            $html = $this->render(
                Badge::make('b')
                    ->label('B')
                    ->icon(static fn (): Icon|SharedIconAlias|string => $value)
                    ->toDefinition()
            );

            static::assertStringContainsString('<svg', $html);
        }
    }

    /** @throws \Throwable */
    public function testIconClosureReturningTheWrongTypeNamesTheComponent(): void
    {
        try {
            $this->render(
                Button::make('add')
                    ->icon(static fn (): int => 3)
                    ->toDefinition()
            );
        } catch (InvalidDefinitionValue $exception) {
            static::assertStringContainsString('Button "add": "icon" must be an Icon', $exception->getMessage());

            return;
        }

        static::fail('The icon was accepted.');
    }

    /** @throws \Throwable */
    public function testIconClosureReturningABadNameNamesTheComponent(): void
    {
        try {
            $this->render(
                Badge::make('state')
                    ->icon(static fn (): string => '<b>')
                    ->toDefinition()
            );
        } catch (InvalidDefinitionValue $exception) {
            static::assertStringContainsString('Badge "state": "icon"', $exception->getMessage());

            return;
        }

        static::fail('The icon was accepted.');
    }

    /** @throws \Throwable */
    public function testBadgeBuilderIconAndEscapedLabel(): void
    {
        $html = $this->render(
            Badge::make('state')->label(Label::literal('<b>x</b>'))->icon('heroicons:check')->toDefinition()
        );

        static::assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $html);
        static::assertStringContainsString('<svg', $html);
    }

    /** @throws \Throwable */
    public function testBuilderRejectsABadIconNameImmediately(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Button::make('x')->icon('<svg>');
    }

    /** @throws \Throwable */
    public function testBuilderSettersAndDefinition(): void
    {
        $button = Button::make('x')->icon('heroicons:plus', 'after');
        $definition = $button->toDefinition();

        static::assertEquals(Icon::named('heroicons:plus'), $button->getIcon());
        static::assertSame(IconPosition::After, $button->getIconPosition());
        static::assertEquals(Icon::named('heroicons:plus'), $definition->icon);
        static::assertSame(IconPosition::After, $definition->iconPosition);
        static::assertSame(IconPosition::Before, Button::make('y')->toDefinition()->iconPosition);
        static::assertNull(Button::make('y')->toDefinition()->icon);
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws \Throwable
     */
    private function twig(string $source, array $variables = []): string
    {
        self::bootKernel();
        $twig = static::getContainer()->get('twig');
        static::assertInstanceOf(Environment::class, $twig);

        try {
            return $twig->createTemplate($source)->render($variables);
        } catch (\Twig\Error\RuntimeError $exception) {
            throw $exception->getPrevious() ?? $exception;
        }
    }

    /** @throws \Throwable */
    private function render(object $subject): string
    {
        self::bootKernel();
        $twig = static::getContainer()->get('twig');
        static::assertInstanceOf(Environment::class, $twig);

        if ($subject instanceof Icon) {
            return $this->twig('{{ component("BeaconAdmin:Icon", {icon: icon}) }}', ['icon' => $subject]);
        }

        try {
            return $twig->createTemplate('{{ bk_render(definition) }}')->render(['definition' => $subject]);
        } catch (\Twig\Error\RuntimeError $exception) {
            throw $exception->getPrevious() ?? $exception;
        }
    }
}
