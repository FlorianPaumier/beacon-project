<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

use Devgeek\BeaconAdmin\Action\UI\Builder\Action;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\Infolist;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\TextEntry;
use Devgeek\BeaconAdmin\Resource\Application\RecordStore;
use Devgeek\BeaconAdmin\Schema\UI\Builder\DefinesComponent;
use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\Humanizer;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;

/**
 * @api
 *
 * @phpstan-consistent-constructor
 */
class Resource
{
    use HasRelationships;

    /** @var array{label:?string,plural:?string} */
    private array $labels = ['label' => null, 'plural' => null];
    private Presentation $presentation = Presentation::Modal;
    /** @var array{title:?string,description:?string,badge:?string} */
    private array $header = ['title' => null, 'description' => null, 'badge' => null];
    /** @var array{group: ?string, icon: ?string} */
    private array $navigation = ['group' => null, 'icon' => null];
    private Ability $ability = RecordAbility::ViewAny;
    private ?RecordStore $store = null;
    private ?Table $table = null;
    /** @var Infolist|array<string,DefinesComponent> */
    private Infolist|array $details = [];
    /** @var list<DefinesComponent> */
    private array $fields = [];
    /** @var array<string, Action|false> */
    private array $actions = [];

    protected function __construct(
        private readonly string $key
    ) {
    }

    public static function make(string $key): static
    {
        return new static($key);
    }

    public function presentation(Presentation $presentation): static
    {
        $this->presentation = $presentation;

        return $this;
    }

    public function label(string $label): static
    {
        $this->labels['label'] = $label;

        return $this;
    }

    public function pluralLabel(string $plural): static
    {
        $this->labels['plural'] = $plural;

        return $this;
    }

    public function recordTitle(string $title, ?string $description = null, ?string $badge = null): static
    {
        $this->header = ['title' => $title, 'description' => $description, 'badge' => $badge];

        return $this;
    }

    public function navigationGroup(string $group): static
    {
        $this->navigation['group'] = $group;

        return $this;
    }

    public function navigationIcon(string $icon): static
    {
        $this->navigation['icon'] = str_contains($icon, ':') ? $icon : 'lucide:'.$icon;

        return $this;
    }

    public function authorize(Ability $ability): static
    {
        $this->ability = $ability;

        return $this;
    }

    public function store(RecordStore $store): static
    {
        $this->store = $store;

        return $this;
    }

    public function table(Table $table): static
    {
        $this->table = $table;

        return $this;
    }

    /** @param list<DefinesComponent> $fields */
    public function form(array $fields): static
    {
        $this->fields = $fields;

        return $this;
    }

    /** @param array<string,DefinesComponent> $entries */
    public function detailEntries(array $entries): static
    {
        $this->details = $entries;

        return $this;
    }

    public function infolist(Infolist $details): static
    {
        $this->details = $details;

        return $this;
    }

    /** @param array<string, Action|false> $actions */
    public function actions(array $actions): static
    {
        $this->actions = $actions;

        return $this;
    }

    /**
     * @throws \Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey
     * @throws \InvalidArgumentException
     * @throws \LogicException
     * @throws \ValueError
     */
    public function toDefinition(): ResourceDefinition
    {
        $store = $this->store ?? throw new \LogicException('A resource requires a store.');
        $table = $this->table ?? throw new \LogicException('A resource requires a table.');
        if ([] === $table->getColumns()) {
            throw new \LogicException('A resource requires columns.');
        }
        $details = $this->details;
        if (is_array($details)) {
            $entries = [];
            foreach ($table->getColumns() as $column) {
                $entries[] = $details[$column->key] ?? TextEntry::make($column->key)->label($column->label);
            }
            $details = Infolist::make('details')->columns(2)->schema($entries);
        }
        $actions = [];
        foreach ($this->actions + $this->defaults($store) as $name => $action) {
            if (false === $action) {
                continue;
            }
            $definition = $action->toDefinition();
            if ($name !== $definition->name->value) {
                throw new \LogicException('Resource action keys must match their names.');
            }
            $actions[$name] = $definition;
        }
        $plural = $this->labels['plural'] ?? Humanizer::humanize($this->key);

        return new ResourceDefinition(
            $this->key,
            $plural,
            $this->labels['label'] ?? $plural,
            $this->ability,
            $this->navigation['group'],
            $this->navigation['icon'],
            $store,
            $this->header['title'],
            (clone $table)->source($store),
            $details->toDefinition(),
            $actions,
            !array_key_exists('view', $this->actions),
            $this->presentation,
            $this->header['description'],
            $this->header['badge'],
            $this->managers,
            $this->recordPages
        );
    }

    /**
     * @return array<string, Action>
     *
     * @throws \InvalidArgumentException
     * @throws \ValueError
     */
    private function defaults(RecordStore $store): array
    {
        $actions = [];
        if ([] !== $this->fields) {
            $actions['create'] = Action::make('create')
                ->authorize(RecordAbility::Create)
                ->schema($this->fields)
                ->slideOver(Presentation::SlideOver === $this->presentation)
                ->action(
                    /** @param array<string,mixed> $data */
                    static function (array $data) use ($store): void {
                        $store->save(null, $data);
                    }
                );
            $actions['edit'] = Action::make('edit')
                ->authorize(RecordAbility::Update)
                ->recordRequired()
                ->schema($this->fields)
                ->slideOver(Presentation::SlideOver === $this->presentation)
                ->fillForm($store->data(...))
                ->action(
                    /** @param array<string,mixed> $data */
                    static function (object $record, array $data) use (
                        $store
                    ): void {
                        $store->save($record, $data);
                    }
                );
        }
        $actions['delete'] = Action::make('delete')
            ->color(Color::Danger)
            ->authorize(RecordAbility::Delete)
            ->recordRequired()
            ->requiresConfirmation()
            ->action(static function (object $record) use ($store): void {
                $store->delete($record);
            });

        return $actions;
    }
}
