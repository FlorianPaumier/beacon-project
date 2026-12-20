<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Application\StateStore;
use Devgeek\BeaconAdmin\Schema\Domain\Operation;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

final class VisibilityRenderTest extends DefinitionTestCase
{
    /**
     * @param array<array-key, mixed> $state
     */
    private function context(array $state = [], ?Operation $operation = null): EvaluationContext
    {
        $context = EvaluationContext::empty()->withTyped(StateStore::from(new StateTree($state)));

        return null === $operation ? $context : $context->withTyped($operation);
    }

    /** @throws \Throwable */
    public function testAComponentWithoutConditionsIsNotWrapped(): void
    {
        $html = $this->render(
            Schema::make()
                ->components([Group::make()->key('g')])
                ->toDefinition()
        );

        static::assertStringNotContainsString('<fieldset', $html);
        static::assertStringNotContainsString('bk-conditional', $html);
    }

    /** @throws \Throwable */
    public function testADisabledComponentIsWrappedInADisabledFieldset(): void
    {
        $html = $this->render(
            Schema::make()
                ->components([Group::make()
                    ->key('g')
                    ->disabled()
                    ->schema([Text::make('x')->key('t')])])
                ->toDefinition()
        );

        static::assertMatchesRegularExpression(
            '#<fieldset class="bk-conditional bk-conditional--disabled" disabled>\s*<div class="bk-component bk-group" id="bk-g">#',
            $html
        );
        static::assertStringNotContainsString('data-controller="devgeek--beacon-admin--condition"', $html);
    }

    /** @throws \Throwable */
    public function testDisablingFollowsTheClosureAndTheOperation(): void
    {
        $closure = $this->render(
            Schema::make()
                ->components([Group::make()->key('g')->disabled(static fn (): bool => false)])
                ->toDefinition()
        );
        $onEdit = Schema::make()
            ->components([Group::make()->key('g')->disabledOn(Operation::edit())])
            ->toDefinition();

        static::assertStringNotContainsString('<fieldset', $closure);
        static::assertStringContainsString(' disabled>', $this->render(
            $onEdit,
            $this->context(operation: Operation::edit())
        ));
        static::assertStringNotContainsString('<fieldset', $this->render(
            $onEdit,
            $this->context(operation: Operation::create())
        ));
    }

    /** @throws \Throwable */
    public function testHiddenComponentsRenderNothingAndTheirChildrenAreNotEvaluated(): void
    {
        $evaluated = false;
        $schema = Schema::make()
            ->components([
                Group::make()
                    ->key('g')
                    ->whenTruthy('show')
                    ->disabled()
                    ->visibleInBrowserWhenTruthy('a')
                    ->schema([
                        Text::make(static function () use (&$evaluated): string {
                            $evaluated = true;

                            return 'x';
                        })->key('t'),
                    ]),
            ])
            ->toDefinition();

        $html = $this->render($schema, $this->context());

        static::assertStringNotContainsString('<fieldset', $html);
        static::assertStringNotContainsString('bk-g', $html);
        static::assertFalse($evaluated);
    }

    /** @throws \Throwable */
    public function testOperationFiltersHideAtRenderTime(): void
    {
        $schema = Schema::make()
            ->components([
                Group::make()->key('only-create')->visibleOn(Operation::create()),
                Group::make()->key('not-edit')->hiddenOn(Operation::edit()),
            ])
            ->toDefinition();

        $create = $this->render($schema, $this->context(operation: Operation::create()));
        $edit = $this->render($schema, $this->context(operation: Operation::edit()));

        static::assertStringContainsString('bk-only-create', $create);
        static::assertStringContainsString('bk-not-edit', $create);
        static::assertStringNotContainsString('bk-only-create', $edit);
        static::assertStringNotContainsString('bk-not-edit', $edit);
    }

    /** @throws \Throwable */
    public function testStateConditionsHideAtRenderTime(): void
    {
        $schema = Schema::make()
            ->components([
                Group::make()->key('vat')->whenTruthy('is_company'),
                Group::make()->key('private')->whenFalsy('is_company'),
            ])
            ->toDefinition();

        $company = $this->render($schema, $this->context(['is_company' => true]));
        $person = $this->render($schema, $this->context(['is_company' => false]));

        static::assertStringContainsString('bk-vat', $company);
        static::assertStringNotContainsString('bk-private', $company);
        static::assertStringNotContainsString('bk-vat', $person);
        static::assertStringContainsString('bk-private', $person);
    }

    /** @throws \Throwable */
    public function testALayoutWithOnlyHiddenChildrenRendersNothing(): void
    {
        $schema = Schema::make()
            ->components([
                Section::make('Empty')
                    ->key('s')
                    ->hiddenWhenAllChildComponentsHidden()
                    ->schema([Text::make('a')->key('a')->hidden()]),
                Section::make('Shown')
                    ->key('t')
                    ->hiddenWhenAllChildComponentsHidden()
                    ->schema([Text::make('b')->key('b')]),
            ])
            ->toDefinition();

        $html = $this->render($schema);

        static::assertStringNotContainsString('bk-s-heading', $html);
        static::assertStringContainsString('bk-t-heading', $html);
    }
}
