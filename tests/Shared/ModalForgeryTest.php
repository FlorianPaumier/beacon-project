<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Modal;
use Devgeek\BeaconAdmin\Tests\Support\ModalSecurityTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Twig\Environment;

final class ModalForgeryTest extends ModalSecurityTestCase
{
    /** @throws \Throwable */
    public function testAModalLeftOpenIsHiddenOnceThePermissionIsGone(): void
    {
        $this->signIn('guest');
        $html = (string) $this->modal(['open' => true])->render();

        static::assertStringNotContainsString('<dialog', $html);
        static::assertStringNotContainsString('Panel for Ada', $html);
    }

    /** @throws \Throwable */
    public function testActionsOtherThanShowStillWork(): void
    {
        $this->signIn('guest');

        static::assertStringNotContainsString(
            '<dialog',
            (string) $this->modal(['open' => true])->call('close')->render()
        );
    }

    /** @return iterable<string, array{string}> */
    public static function forgedAbilities(): iterable
    {
        yield 'unknown class' => ['No\\Such\\Ability::View'];
        yield 'not an ability' => [Color::class.'::Primary'];
        yield 'not an enum' => [\stdClass::class.'::X'];
        yield 'unknown case' => [RecordAbility::class.'::Nope'];
        yield 'garbage' => ['view'];
        yield 'empty' => [''];
    }

    /** @throws \Throwable */
    #[DataProvider('forgedAbilities')]
    public function testForgedAbilityRefusesEvenForAnAdmin(string $ability): void
    {
        $this->signIn('admin');
        $modal = $this->modal(['ability' => $ability]);

        static::assertStringNotContainsString('Open</button>', (string) $modal->render());

        $this->expectException(AccessDeniedHttpException::class);
        $modal->call('show');
    }

    /** @throws \Throwable */
    public function testWithoutAnAbilityNothingChanges(): void
    {
        $modal = $this->modal(['ability' => null]);

        static::assertStringContainsString('Open</button>', (string) $modal->render());
        static::assertStringContainsString('<dialog', (string) $modal->call('show')->render());
    }

    public function testTheAbilityCannotBeWrittenFromTheBrowser(): void
    {
        $modal = $this->modal(['ability' => RecordAbility::class.'::Delete']);

        // The hydrator refuses an update to a prop that is not declared writable.
        $this->expectException(\Throwable::class);
        $modal->set('ability', RecordAbility::class.'::View');
        $modal->call('show');
    }

    /** @throws \Throwable */
    public function testTheBuilderEmitsAnAbilityThatTheRendererChecks(): void
    {
        $definition = Modal::make('edit')
            ->label('Open')
            ->heading('Edit')
            ->template('panel.html.twig', ['name' => 'Ada'])
            ->authorize(RecordAbility::View, 'allowed')
            ->toDefinition();
        $twig = static::getContainer()->get('twig');
        static::assertInstanceOf(Environment::class, $twig);
        $source = '{{ bk_render(definition) }}';

        static::assertStringNotContainsString('Open</button>', $twig->createTemplate($source)->render([
            'definition' => $definition,
        ]));

        $this->signIn('admin');

        static::assertStringContainsString('Open</button>', $twig->createTemplate($source)->render([
            'definition' => $definition,
        ]));
    }

    /** @throws \Throwable */
    public function testTheBuilderRefusesAnAbilityThatIsNotAnEnum(): void
    {
        $ability = new class implements \Devgeek\BeaconAdmin\Shared\Domain\Ability {
            #[\Override]
            public function attribute(): string
            {
                return 'x';
            }
        };

        $this->expectException(\InvalidArgumentException::class);
        Modal::make('edit')->authorize($ability);
    }
}
