# Column manager

Context: Table · Phase: deferred · Status: deferred

## Filament concept

A panel lets users show, hide and reorder columns, with immediate or deferred apply and session persistence.
Sources: `tables/column-manager.md`.

## Laravel mechanics

Column state is a Livewire array entangled with a large Alpine component. It merges new and removed columns with the stored state and persists to the session by default.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `ColumnPreferences` | Ordered keys and hidden flags |
| Application | `Command\ApplyColumnPreferences`, `ResetColumnPreferences` | Merge with the definition |
| Application | `Port\TableStateStore` | Persist per user and table |
| Infrastructure | `Session\SessionTableStateStore` | Session adapter |
| UI | `Builder\Column::toggleable()`, `Builder\Table::reorderableColumns()` | Options |
| UI | `Twig\ColumnManager`, Stimulus controller | Checkbox list, drag, keyboard |

## Usage

```php
Table::make('users')
    ->columns([
        TextColumn::make('name'),
        TextColumn::make('email')->toggleable(),
        TextColumn::make('phone')->toggleable(hiddenByDefault: true),
    ])
    ->reorderableColumns()
    ->deferColumnManager(false);
```

## Rules

- Only toggleable columns can be hidden. Unknown or non-toggleable keys in submitted or stored state will be ignored.
- A column hidden by `visible()` or by permission never appears in the manager and cannot be re-enabled by the client.
- New columns will take their default position and visibility; removed ones will be dropped.
- Toggled-off columns take no part in search, sort or summaries; a stale sort is cleared.
- Reorderable columns require a non-empty label.
- Groups show a three-state checkbox.

## Differences and gaps

- Phase 3 will ship the `toggleable` flag and honour `hiddenByDefault`. The manager panel and column reordering come later; until it exists, avoid `hiddenByDefault` on data users must reach.
- Dropdown placement first; modal placement through Action modals later.
- Trigger and apply button customisation will use Action definitions.
- Preferences stored in a database, to follow users across devices, would need a second `TableStateStore` adapter.
- It will be unavailable with card layouts or replaced content.
- Drag behaviour will be rewritten in TypeScript with SortableJS; no Alpine code will be copied.
