<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Application\CollectStateDeclarations;
use Devgeek\BeaconAdmin\Schema\Application\DehydrateState;
use Devgeek\BeaconAdmin\Schema\Application\ResolveVisibility;
use Devgeek\BeaconAdmin\Schema\Application\StateStore;
use Devgeek\BeaconAdmin\Schema\Domain\ChildSlots;
use Devgeek\BeaconAdmin\Schema\Domain\ClientCondition;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\GroupDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\Operation;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StateDeclaration;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Devgeek\BeaconAdmin\Schema\Domain\Visibility;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;
use Devgeek\BeaconAdmin\Tests\Support\StateField;

final class VisibilityPassTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    private function resolver(): ResolveVisibility
    {
        $evaluator = static::getContainer()->get('test.evaluator');
        static::assertInstanceOf(ValueEvaluator::class, $evaluator);

        return new ResolveVisibility($evaluator);
    }

    /** @param array<array-key, mixed> $state */
    private function context(array $state = [], ?Operation $operation = null): EvaluationContext
    {
        $context = EvaluationContext::empty()->withTyped(StateStore::from(new StateTree($state)));

        return null === $operation ? $context : $context->withTyped($operation);
    }

    /** @throws \Throwable */
    public function testAPassCombinesParentsAndEvaluatesEachClosureOnce(): void
    {
        $calls = 0;
        $counted = static function () use (&$calls): bool {
            ++$calls;

            return false;
        };
        $under = 0;
        $schema = Schema::make()
            ->components([
                Group::make()
                    ->key('hidden')
                    ->hidden()
                    ->schema([
                        Group::make()->key('inner')->hidden(static function () use (&$under): bool {
                            ++$under;

                            return false;
                        }),
                    ]),
                Group::make()
                    ->key('locked')
                    ->disabled()
                    ->schema([
                        Group::make()
                            ->key('child')
                            ->hidden($counted)
                            ->schema([Text::make('x')->key('text')]),
                    ]),
                Group::make()
                    ->key('empty')
                    ->hiddenWhenAllChildComponentsHidden()
                    ->schema([Text::make('x')->key('gone')->hidden()]),
            ])
            ->toDefinition();

        $pass = $this->resolver()->resolve($schema, $this->context());

        static::assertTrue($pass->isHidden(ComponentPath::fromString('hidden')));
        static::assertTrue($pass->isHidden(ComponentPath::fromString('hidden.inner')));
        static::assertSame(0, $under, 'A hidden parent does not evaluate its descendants.');
        static::assertFalse($pass->isHidden(ComponentPath::fromString('locked')));
        static::assertTrue($pass->isDisabled(ComponentPath::fromString('locked')));
        static::assertTrue($pass->isDisabled(ComponentPath::fromString('locked.child')));
        static::assertTrue($pass->isDisabled(ComponentPath::fromString('locked.child.text')));
        static::assertSame(1, $calls);
        static::assertTrue($pass->isHidden(ComponentPath::fromString('empty')));
        static::assertTrue($pass->isHidden(ComponentPath::fromString('empty.gone')));
    }

    /** @throws \Throwable */
    public function testAHiddenComponentIsNotDisabledByItsOwnCondition(): void
    {
        $schema = Schema::make()
            ->components([Group::make()->key('g')->hidden()->disabled()])
            ->toDefinition();

        $pass = $this->resolver()->resolve($schema, $this->context());

        static::assertTrue($pass->isHidden(ComponentPath::fromString('g')));
        static::assertFalse($pass->isDisabled(ComponentPath::fromString('g')));
    }

    /**
     * A field hidden for the server is dropped from the data a caller receives. A field a browser rule hides
     * on screen is not: the server stays authoritative and still reads it.
     *
     * @throws \Throwable
     */
    public function testAClientHiddenFieldIsStillSubmittedButAServerHiddenOneIsIgnored(): void
    {
        $serverHidden = new GroupDefinition(
            new ComponentKey('server'),
            slots: new ChildSlots(default: [new StateField('vat', 'vat')]),
            visibility: new Visibility(whenTruthy: ['is_company'])
        );
        $clientHidden = new GroupDefinition(
            new ComponentKey('client'),
            slots: new ChildSlots(default: [new StateField('other', 'other')]),
            visibility: new Visibility(browser: ClientCondition::equals('type', 'other'))
        );
        $schema = new SchemaDefinition([$serverHidden, $clientHidden]);
        $state = new StateTree(['is_company' => false, 'type' => 'person', 'vat' => 'FR123', 'other' => 'kept']);

        $pass = $this->resolver()->resolve($schema, $this->context($state->toArray()));
        $data = new DehydrateState()(
            new CollectStateDeclarations()($schema),
            $state,
            /** @throws \OutOfBoundsException */
            static fn (StateDeclaration $declaration): bool => $pass->isHidden($declaration->component)
        );

        static::assertSame(['other' => 'kept'], $data->toArray());
    }

    /** @throws \Throwable */
    public function testAPassUsesTheKeysOfTheWalkerAndRefusesAnUnknownPath(): void
    {
        $schema = Schema::make()
            ->components([
                Group::make()
                    ->key('wrapper')
                    ->nonInheritableKey()
                    ->hidden()
                    ->schema([Text::make('x')->key('city')]),
            ])
            ->toDefinition();

        $pass = $this->resolver()->resolve($schema, $this->context());

        static::assertTrue($pass->isHidden(ComponentPath::fromString('wrapper')));
        static::assertTrue($pass->isHidden(ComponentPath::fromString('city')));

        $this->expectException(\OutOfBoundsException::class);
        $this->expectExceptionMessageIsOrContains('No component "wrapper.city"');
        $pass->isHidden(ComponentPath::fromString('wrapper.city'));
    }
}
