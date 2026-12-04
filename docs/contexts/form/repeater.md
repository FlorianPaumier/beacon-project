# Repeater

Context: Form · Phase: 2 · Status: spike

## Filament concept
A list of rows sharing one child schema, with add, delete, reorder, clone and collapse, optionally bound to related records. Sources: `forms/repeater.md`, `forms/repeater-builder.md`.

## Laravel mechanics
Rows are keyed by UUID in Livewire state. Buttons are Filament actions mounted through Livewire; SortableJS handles dragging. Relation mode diffs and saves Eloquent records.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `RepeaterDefinition`, `ItemId` | Child schema, limits, flags, stable row identity |
| Domain | `RepeaterLimits` | Minimum, default and maximum row counts |
| Domain | `ItemList` | Add, remove, move and clone as pure operations that enforce the limits |
| Application | `ChangeRepeaterItems` | Reloads the record, checks permission and flags, applies one operation |
| Application | Schema's `SchemaRecordResolver`, `Authorizer` | Scoped reload; permission |
| UI | `Builder\Repeater` | Fluent builder |
| UI | `FormType\RepeaterType` | Based on `LiveCollectionType` |
| UI | `Live\RepeaterActions` | `addItem`, `removeItem`, `moveItem`, `cloneItem` |
| UI | Stimulus `bk-collapsible`, `bk-sortable` | Collapse and drag |

### Options
`schema()`, `defaultItems()` (1), `minItems()`, `maxItems()`, `addable()`, `deletable()`, `reorderable()`, `cloneable()`, `collapsible()`, `itemLabel()`, `addActionLabel()`, `columns()`, `orderProperty()`.

### Rules
- Row identity will be a stable string, unique within an `ItemList`. Errors, keys and actions follow the row after reordering.
- `RepeaterLimits` will throw unless `0 <= min <= default <= max <= hard maximum`. An unset default is 1, clamped to min and max. `ItemList` refuses duplicate `ItemId`s and any change that leaves those limits.
- Each `LiveAction` (add, remove, move, clone) will reload the record through `SchemaRecordResolver` and ask `Authorizer` (`RecordAbility::Update`, or `Create` on the class for a new record).
- The server will enforce every flag and limit on each action; a hidden button is not enough.
- A hard maximum number of rows will be checked before building row schemas, and the request refused above it.
- Rows will read parent values with relative paths such as `../currency`.
- `distinct()` on a row field will compare siblings after submit; `disableOptionsWhenSelectedInSiblings()` hides taken options.
- Extra row buttons are Action components, which receive the row identifier and re-check permission.

### Related objects
The repeater maps to a Doctrine collection with `by_reference: false`, adders and removers, and `orphanRemoval` where deletion is intended. Existing rows will be matched by identifier among the parent's own collection only. Ordering writes `orderProperty()`.

## Usage
```php
Repeater::make('lines')
    ->schema([
        TextInput::make('label')->required(),
        TextInput::make('quantity')->integer()->minValue(1),
    ])
    ->columns(2)
    ->minItems(1)
    ->maxItems(20)
    ->orderProperty('position')
    ->reorderable()
    ->addActionLabel('Add line');
```

```twig
<li class="bk-repeater-item" id="{{ item.htmlId }}">
    <twig:Beacon:Schema :schema="item.schema" :form="item.form" />
</li>
```

## Differences and gaps
- v0.1 supports one repeater level. Nested repeaters are deferred and will throw at build time.
- Reordering must be possible with buttons and keyboard, with moves announced to screen readers. Drag is an addition.
- `simple()` and `table()` layouts, item grids, insert-between and persisted collapse state are deferred.
- Hooks around each row write move to entity or use case code.
- `LiveCollectionType` keys rows by index by default; keeping a stable identity through reordering is unverified and is the main spike question.
- Spike passes when rows can be added and removed, errors show on the right row, data saves through Doctrine, and a modal action finds the same row after reordering.
