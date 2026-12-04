# Editable columns

Context: Table · Phase: 3 · Status: planned

## Filament concept

Select, toggle, text input and checkbox cells save one value as soon as it changes, with validation, authorization and hooks.
Sources: `tables/columns-editable.md`.

## Laravel mechanics

A Livewire method receives column name, record key and value. It checks the Laravel Gate (ability `update`), runs validation rules, calls hooks, saves the Eloquent model and re-renders part of the table. Alpine components manage the saving state.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `EditableOptions` | Input type, ability, Form's `RuleSet`, hooks |
| Application | `Command\UpdateCell`, `UpdateCellHandler` | The only write path |
| Application | `Port\CellWriter` (proposed) | Persist one field of one record |
| Application | `Port\TableDataSource`, `Authorizer`, `OptionsProvider`, `ValueValidator` | Reload, permit, list options, validate |
| Infrastructure | `Doctrine\DoctrineCellWriter` | Property access and flush |
| UI | `Builder\SelectColumn`, `ToggleColumn`, `TextInputColumn`, `CheckboxColumn` | Fluent API |
| UI | `Live\TableComponent::updateCell()` | `LiveAction` |

`UpdateCellHandler` will, on every call:

1. Find the column in the definition and require it to be editable, visible and enabled.
2. Reject the call on a read-only table.
3. Reload the record by key with `findByKeys`, scope criteria applied.
4. Ask `Authorizer` for the column ability on that record.
5. Convert the value, validate it through `ValueValidator`; for selects, require an allowed option.
6. Run `beforeStateUpdated`, write through `CellWriter`, run `afterStateUpdated`.

Rendering will check the same permission to disable the control. That check never replaces step 4.

## Usage

```php
use Devgeek\BeaconAdmin\Table\UI\Builder\SelectColumn;
use Devgeek\BeaconAdmin\Table\UI\Builder\TextInputColumn;
use Devgeek\BeaconAdmin\Table\UI\Builder\ToggleColumn;
use Devgeek\BeaconAdmin\Form\Domain\Rule\Length;
use Devgeek\BeaconAdmin\Form\Domain\Rule\Required;

SelectColumn::make('status')
    ->options(['draft' => 'Draft', 'live' => 'Live'])
    ->selectablePlaceholder(false);

ToggleColumn::make('active')->authorize(ProductAbility::Publish);

TextInputColumn::make('sku')->rules([new Required(), new Length(max: 20)]);
```

## Differences and gaps

- Laravel rule strings become Form's Domain rules, see [validation](../form/validation.md).
- Authorization cannot be switched off silently: the default ability is `RecordAbility::Update` and a missing voter denies.
- Options will need explicit labels. Relation options go through `OptionsProvider`, paginated, limit 50.
- A submitted option will be checked server side, including disabled options.
- The write must be CSRF protected by the LiveComponent request (unverified until the spike).
- Re-rendering one cell only will be dropped; the component re-renders.
- Input masks and arbitrary exposed column methods will be dropped. Option search will be one dedicated, authorized `LiveAction`.
- Errors will appear inline with `aria-invalid`; hook exceptions will show a generic message.
- Concurrent edits are not detected. Optimistic locking is open.
