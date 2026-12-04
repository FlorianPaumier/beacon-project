# Record actions and selection

Context: Table · Phase: 3 · Status: planned

## Filament concept

Tables host row actions, header actions, toolbar and bulk actions, clickable rows, and a checkbox selection with limits and per record rules.
Sources: `tables/table-actions-and-bulk.md`.

## Laravel mechanics

Actions are mounted through Livewire methods. Selected and deselected keys are public properties, and Alpine drives the checkboxes. Bulk actions receive Eloquent collections, optionally chunked, and can authorize each record with a policy.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `ActionPlacement`, `SelectionRules` | Positions, limits, selectability |
| Domain | Action's `Selection` | Explicit keys, or "all matching" minus exclusions; Table adds no second type |
| Application | `TableActionRecordResolver`, `TableSelectionResolver` | Implement Action's `ActionRecordResolver` and `SelectionResolver` over the scoped data source |
| Application | Action's definitions and bulk pipeline | Confirm, run, report |
| Application | `Port\TableDataSource`, `Authorizer`, `JobDispatcher` | Read, permit, queue |
| Infrastructure | `Doctrine\DoctrineTableDataSource` | Key and chunk queries |
| UI | `Builder\Table`, `Live\TableComponent` | Mount actions by name and record key |

## Usage

```php
use Devgeek\BeaconAdmin\Action\UI\Builder\Action;
use Devgeek\BeaconAdmin\Action\UI\Builder\BulkAction;

Table::make('posts')
    ->recordUrl(fn (Post $record) => ['app_post_show', ['id' => $record->getId()]])
    ->recordActions([
        Action::make('publish')->requiresConfirmation()->authorize(PostAbility::Publish)
            ->action(fn (Post $record, PublishPost $publish) => $publish($record)),
    ])
    ->toolbarActions([
        BulkAction::make('archive')
            ->authorize(PostAbility::ArchiveAny)
            ->authorizeRecords(PostAbility::Archive)
            ->chunkSelectedRecords(100)
            ->action(fn (array $records, ArchivePosts $archive) => $archive($records)),
    ])
    ->maxSelectableRecords(1000);
```

## Server rules

- A record action will reload the record with scope criteria, then call `Authorizer`, on mount and again on execution.
- Selectability rules apply when resolving a selection, not only when drawing checkboxes.
- Bulk actions authorize each record by default. Denied records are skipped and counted.
- Selection is never authorization.
- "All matching" stores no key list. Records are read in chunks of at most 100 in identifier order, up to the configured maximum (proposed 1000). Larger runs need an explicit higher limit and `JobDispatcher`.
- Explicit keys and exclusions are capped by the same maximum.

## Placement

| Area | Notes |
|---|---|
| Record actions | Before or after columns; ungrouped or in an Action group |
| Header actions | Beside the heading or below |
| Toolbar | Appears on selection when it holds only bulk actions |
| Row click | One record URL or one record action; a column's own target wins |

## Differences and gaps

- Selectability is a criteria rule, optionally plus a closure checked on loaded rows. Beacon will not load every filtered record to compute a total.
- Passing only keys, or an unbounded collection, to bulk callbacks is dropped.
- Select current page only and select per group remain options; the second waits for grouping.
- Mirroring the selection into a host property is dropped.
- Action defines modals and execution. It cannot depend on Table, so Table implements Action's `ActionRecordResolver` and `SelectionResolver`.
- Preset delete and edit actions belong to [Action](../action/prebuilt-actions.md); Resource implements `RecordMutator`. Attach actions are deferred.
- Record actions reading the selection will receive it through the same `SelectionResolver`.
- Re-addressing a row action after a re-render uses table key, action name and record key (spike related).
