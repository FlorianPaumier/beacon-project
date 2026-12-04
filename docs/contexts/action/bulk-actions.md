# Bulk actions

Context: Action · Phase: 3 · Status: planned

## Filament concept
A `BulkAction` runs over selected table rows, optionally authorizing each record, reports partial failures and clears the selection. `BulkActionGroup` is its dropdown. Sources: `actions/action-groups.md`, `actions/prebuilt-actions.md`, `actions/actions-overview.md`.

## Laravel mechanics
Selected keys are tracked in Alpine, resolved to an Eloquent collection, lazy collection or query builder, and passed to the closure as `$records`. Per-record Gate checks are opt-in, and records can be skipped from hydration for mass queries.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `BulkActionDefinition` | Action plus batch size, maximum count, deselect flag, record ability |
| Domain | `Selection` | Explicit keys, or "all matching" with a filter reference and excluded keys |
| Domain | `BulkReport` | Total, succeeded, refused, failed, grouped messages; derived status |
| Application | `RunBulkAction`, `RunBulkActionHandler` | Authorize, resolve in batches, run, report |
| Application | `Port\SelectionResolver` (proposed) | Yield bounded batches of records through the scoped query; implemented by Table |
| Application | `Port\ModalFormFactory` | Bulk modal forms |
| UI | `Builder\BulkAction`, `Builder\BulkActionGroup` | Fluent builders |
| UI | TypeScript `selection` controller (owned by Table, proposed) | Show bulk triggers only when rows are selected |

### Run order
1. Rebuild the definition; authorize the bulk ability against the subject class.
2. Throttle, then validate the modal form.
3. Ask `SelectionResolver` for batches. Keys outside the scoped query are not returned and count as failed.
4. For **every** reloaded record, ask `Authorizer` for the record ability. Refused records are skipped.
5. Pass the authorized batch to the handler, which may report failures per record.
6. Success only if all records succeeded; otherwise a warning (partial) or danger (none) notification.

## Usage
```php
BulkActionGroup::make([
    BulkAction::make('publish')
        ->authorize(PostAbility::PublishAny)
        ->authorizeRecords(PostAbility::Publish)
        ->chunkSelectedRecords(100)
        ->deselectRecordsAfterCompletion()
        ->action(function (array $records, BulkRun $run, PublishPost $publish): void {
            foreach ($records as $record) {
                if (!$publish($record)) {
                    $run->reportFailure($record, 'Could not publish.');
                }
            }
        }),
]);
```

## Differences and gaps
| Topic | Beacon |
|---|---|
| `authorizeIndividualRecords` opt-in | Replaced by mandatory `authorizeRecords()` |
| `fetchSelectedRecords(false)` and mass queries | Dropped: records could be changed without being reloaded and authorized |
| `getSelectedRecordsQuery`, `$recordsQuery` | Dropped. Handlers receive authorized batches only |
| `$records` as a collection | One call per batch, receiving a list |
| `accessSelectedRecords` | Implied by `BulkAction` |
| Bulk action outside a table | Possible for any host that provides a `SelectionResolver` |

- Each run will have a maximum record count. "All matching" must never load an unbounded set.
- A transaction wraps either the whole run or nothing. Per-batch transactions are an open choice.
- Counts and messages will not reveal anything about records outside the user's scope.
- Queued bulk runs (through `JobDispatcher`) are deferred to Phase 5. A worker has no logged-in user, so the actor must be restored before `Authorizer` can answer.
- Selection across pages and its LiveComponent payload size must be designed with Table.
- Prebuilt bulk delete, force delete and restore follow [prebuilt actions](prebuilt-actions.md). Detach and dissociate wait for relation managers. Bulk export is in [Transfer](../transfer/export.md).
