# Row reordering

Context: Table · Phase: deferred · Status: deferred

## Filament concept

Users enter a reorder mode and drag rows, or move them with the keyboard, to save an order column.
Sources: `tables/layout-and-empty-state.md`.

## Laravel mechanics

A Livewire method receives the ordered keys and writes them with one SQL `CASE` update. Reorder mode loads all records unless paginated reordering is enabled. SortableJS runs through Alpine.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `ReorderSettings` | Position field, direction, ability |
| Application | `Command\ReorderRows`, `ReorderRowsHandler` | Authorize, check keys, write |
| Application | `Port\RowOrderWriter` (proposed) | Persist positions in one transaction |
| Infrastructure | `Doctrine\DoctrineRowOrderWriter` | Bounded update |
| UI | `Builder\Table::reorderable()` | Fluent option |
| UI | `Live\TableComponent::reorder()`, Stimulus controller with SortableJS | Drag and keyboard moves |

## Usage

```php
Table::make('slides')
    ->reorderable('position')
    ->authorizeReorder(SlideAbility::Reorder);
```

## Rules

- Reorder mode will stay paginated. A page will be reordered within its own range of positions.
- The submitted keys must be exactly the keys of that page, reloaded with scope criteria.
- The server will check the table ability and each moved record.
- The list will not exceed the page size limit.
- Search, filters and other sorts will be suspended in reorder mode, as will grouping and polling.
- Read-only tables will refuse the call.

## Differences and gaps

- Loading every record for reordering is dropped.
- Moving a row across pages needs a separate "move to position" action, not designed yet.
- Keyboard up and down buttons and a live region are required.
- Hooks before and after reordering will be closures resolved by `ValueEvaluator`.
- Concurrent reordering by two users is unresolved.
- `stof/doctrine-extensions-bundle` offers sortable behaviour; whether to rely on it is open and unverified.
