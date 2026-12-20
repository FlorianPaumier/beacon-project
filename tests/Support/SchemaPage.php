<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Schema\Domain\Operation;
use Devgeek\BeaconAdmin\Schema\Domain\StateReader;
use Devgeek\BeaconAdmin\Schema\Domain\StateWriter;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Schema\UI\Live\SchemaHost;
use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/** @internal a root LiveComponent with a schema of fields and a schema of layout, rendered by its template */
#[AsLiveComponent('SchemaPage', template: 'schema-page.html.twig')]
class SchemaPage
{
    use DefaultActionTrait;
    use SchemaHost;

    /** The data of the last save(), as JSON. */
    #[LiveProp]
    public string $saved = '';

    #[LiveProp]
    public string $opened = '';

    #[LiveProp]
    public string $operation = 'edit';

    public function __construct(
        private readonly ValueEvaluator $evaluator
    ) {
    }

    /** @throws \Throwable */
    #[LiveAction]
    public function save(): void
    {
        $this->saved = json_encode($this->submittedState()->toArray(), flags: \JSON_THROW_ON_ERROR);
    }

    /** @throws \Throwable */
    #[LiveAction]
    public function open(#[LiveArg] string $key, #[LiveArg] string $schema = 'product'): void
    {
        $this->locateComponent($schema, $key);
        $this->opened = $key;
    }

    #[\Override]
    protected function schemas(): array
    {
        return [
            'product' => static fn (Schema $schema): Schema => $schema->statePath('data')
                ->components([
                    StateInput::make('name')->default('Ada'),
                    StateInput::make('slug')->afterStateHydrated(
                        static function (?string $state, StateWriter $writer, Operation $operation): void {
                            $writer->set('.', $operation->value.':'.strtolower((string) $state));
                        }
                    ),
                    StateInput::make('frozen')->default('kept')->disabled(),
                    StateInput::make('tags')->default([]),
                    StateInput::make('show')->default(''),
                    Group::make()
                        ->key('extra')
                        ->hidden(static fn (StateReader $state): bool => $state->blank('/data.show'))
                        ->schema([
                            StateInput::make('comment')->default('hidden by default'),
                        ]),
                    Section::make('Pricing')
                        ->key('pricing')
                        ->disabled()
                        ->schema([StateInput::make('price')->default(10)]),
                    Group::make()
                        ->key('vip')
                        ->whenTruthy('/data.show')
                        ->schema([StateInput::make('perk')->default('gift')]),
                ]),
            'layout' => static fn (Schema $schema): Schema => $schema->components([
                Group::make()
                    ->key('banner')
                    ->whenTruthy('/data.show')
                    ->schema([Text::make('Shown with show')->key('note')]),
                Text::make('Shown on edit')->key('edit-note')->visibleOn(Operation::edit()),
            ]),
        ];
    }

    #[\Override]
    protected function schemaEvaluator(): ValueEvaluator
    {
        return $this->evaluator;
    }

    /** @throws \InvalidArgumentException */
    protected function schemaOperation(): ?Operation
    {
        return new Operation($this->operation);
    }

    /** @return array<array-key, mixed> */
    protected function stateSource(): array
    {
        return ['data' => ['name' => 'Grace', 'frozen' => 'from the record']];
    }
}
