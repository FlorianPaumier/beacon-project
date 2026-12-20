<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Application\ResolveVisibility;
use Devgeek\BeaconAdmin\Schema\Application\StateStore;
use Devgeek\BeaconAdmin\Schema\Domain\Operation;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

final class ResolveVisibilityTest extends DefinitionTestCase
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
    public function testHiddenWinsOverVisible(): void
    {
        $group = Group::make()->key('g')->hidden()->visible()->toDefinition();
        $shown = Group::make()
            ->key('g')
            ->visible(static fn (): bool => true)
            ->toDefinition();
        $notVisible = Group::make()->key('g')->visible(false)->toDefinition();

        static::assertTrue($this->resolver()->isHidden($group, $this->context()));
        static::assertFalse($this->resolver()->isHidden($shown, $this->context()));
        static::assertTrue($this->resolver()->isHidden($notVisible, $this->context()));
    }

    /** @throws \Throwable */
    public function testAClosureMustAnswerWithABool(): void
    {
        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessageIsOrContains('"hidden" must be a bool, string given');

        $this->resolver()->isHidden(
            Group::make()
                ->key('g')
                ->hidden(static fn (): string => 'yes')
                ->toDefinition(),
            $this->context()
        );
    }

    /** @throws \Throwable */
    public function testOperationFilters(): void
    {
        $hiddenOnEdit = Group::make()->key('g')->hiddenOn(Operation::edit(), Operation::view())->toDefinition();
        $visibleOnCreate = Group::make()->key('g')->visibleOn(Operation::create())->toDefinition();

        static::assertTrue($this->resolver()->isHidden($hiddenOnEdit, $this->context(operation: Operation::edit())));
        static::assertFalse($this->resolver()->isHidden($hiddenOnEdit, $this->context(operation: Operation::create())));
        static::assertFalse($this->resolver()->isHidden($hiddenOnEdit, $this->context()));
        static::assertFalse($this->resolver()->isHidden(
            $visibleOnCreate,
            $this->context(operation: Operation::create())
        ));
        static::assertTrue($this->resolver()->isHidden($visibleOnCreate, $this->context(operation: Operation::edit())));
        // Without an operation, a component that is visible only on some of them stays hidden.
        static::assertTrue($this->resolver()->isHidden($visibleOnCreate, $this->context()));
    }

    /** @throws \Throwable */
    public function testStateConditions(): void
    {
        $truthy = Group::make()->key('g')->whenTruthy('is_company', 'vat_payer')->toDefinition();
        $falsy = Group::make()->key('g')->whenFalsy('archived')->toDefinition();

        static::assertFalse($this->resolver()->isHidden($truthy, $this->context([
            'is_company' => true,
            'vat_payer' => 'yes',
        ])));
        static::assertTrue($this->resolver()->isHidden($truthy, $this->context([
            'is_company' => true,
            'vat_payer' => '0',
        ])));
        static::assertTrue($this->resolver()->isHidden($truthy, $this->context()));
        static::assertFalse($this->resolver()->isHidden($falsy, $this->context(['archived' => []])));
        static::assertFalse($this->resolver()->isHidden($falsy, $this->context()));
        static::assertTrue($this->resolver()->isHidden($falsy, $this->context(['archived' => 1])));
    }

    /** @throws \Throwable */
    public function testAStateConditionNeedsAStateReader(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIsOrContains('needs a StateReader');

        $this->resolver()->isHidden(
            Group::make()->key('g')->whenTruthy('a')->toDefinition(),
            EvaluationContext::empty()
        );
    }

    /** @throws \Throwable */
    public function testALayoutCanHideWhenEveryChildIsHidden(): void
    {
        $layout = Group::make()
            ->key('g')
            ->hiddenWhenAllChildComponentsHidden()
            ->schema([
                Text::make('a')->key('a')->hidden(),
                Text::make('b')->key('b')->whenTruthy('show'),
            ])
            ->toDefinition();

        static::assertTrue($this->resolver()->isHidden($layout, $this->context()));
        static::assertFalse($this->resolver()->isHidden($layout, $this->context(['show' => true])));
        // With nothing inside, there is nothing to show.
        static::assertTrue($this->resolver()->isHidden(
            Group::make()->key('e')->hiddenWhenAllChildComponentsHidden()->toDefinition(),
            $this->context()
        ));
        static::assertFalse($this->resolver()->isHidden(Group::make()->key('e')->toDefinition(), $this->context()));
    }

    /** @throws \Throwable */
    public function testDisablingByValueAndOperation(): void
    {
        $plain = Group::make()->key('g')->toDefinition();
        $disabled = Group::make()->key('g')->disabled()->toDefinition();
        $byClosure = Group::make()
            ->key('g')
            ->disabled(static fn (): bool => true)
            ->toDefinition();
        $onEdit = Group::make()->key('g')->disabledOn(Operation::edit())->toDefinition();

        static::assertFalse($this->resolver()->isDisabled($plain, $this->context()));
        static::assertTrue($this->resolver()->isDisabled($disabled, $this->context()));
        static::assertTrue($this->resolver()->isDisabled($byClosure, $this->context()));
        static::assertTrue($this->resolver()->isDisabled($onEdit, $this->context(operation: Operation::edit())));
        static::assertFalse($this->resolver()->isDisabled($onEdit, $this->context(operation: Operation::create())));
        static::assertFalse($this->resolver()->isDisabled($onEdit, $this->context()));
        // A definition that is not Disableable is never disabled.
        static::assertFalse($this->resolver()->isDisabled(Text::make('t')->key('t')->toDefinition(), $this->context()));
    }
}
