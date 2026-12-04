# Notification and transfer assertions

Context: Testing · Phase: 5 · Status: planned

## Filament concept
Assert which notifications were sent, test one import or export row without a queue, and fake the dispatch of a whole import or export. Sources: `core/testing-notifications.md`, `core/testing-import-export.md`.

## Laravel mechanics
Notification helpers read the session. `Importer::test()` and `Exporter::test()` run a single row; `ImportAction::fake()` and `ExportAction::fake()` swap the dispatcher so no queued job runs.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Application | `Port/SentNotificationLog` | Read what was sent (proposed port) |
| Application | `Port/DispatchedJobLog` | Read what was queued (proposed port) |
| Infrastructure | `RecordingNotificationSender` | Implements `NotificationSender` and the log |
| Infrastructure | `RecordingJobDispatcher` | Implements `JobDispatcher` and the log |
| UI | `NotificationAssertions` | `assertNotified(?string $title = null)`, `assertNotNotified(?string $title = null)` |
| UI | `ImportRowTester` | Run one row through Transfer's import use case |
| UI | `ExportRowTester` | Map one record through an exporter |
| UI | `TransferAssertions` | `assertImportQueued`, `assertExportQueued`, `assertNothingQueued` |

### Notifications
- Matching by title compares the `Label` key or literal, not translated text.
- Passing a callable will allow checks on status and body.
- Database and broadcast delivery are tested against `NotificationStore` and `NotificationBroadcaster` in their own phase.

### Import rows
`ImportRowTester` offers `import(array $row)`, `assertImported()`, `assertSkipped()`, `assertHasErrors(array $fields)`, `assertHasNoErrors(array $fields = [])`, `assertRowFailure(?string $message = null)`, `getRecord()`. By default each declared column maps to a header of the same name; a given map replaces it. Errors use column names, not file headers. `assertImported()` does not prove a row was stored when the importer saves in its own way.

### Export rows
`export(object $record)` returns values in column map order. It will not apply the export query, so relations and aggregates must be prepared by the test.

### Queued work
With the recording dispatcher, the action still validates the form, reads the file, applies row limits and records the transfer. No row is processed, no file written, no completion notification sent. A recorded export carries the criteria and, for bulk exports, the selected identifiers separately.

## Usage

```php
$this->importRow(ProductImporter::class, columnMap: ['sku' => 'Product code'])
    ->import(['Product code' => 'MUG-001'])
    ->assertImported();

$this->beaconPage(ListProducts::class)
    ->callAction(ActionTarget::make('export')->inTable())
    ->assertExportQueued(ProductExporter::class);
```

## Differences and gaps
- Exact whole-notification matching is replaced by title plus an optional callable.
- There is no static or free-function assertion outside a test case.
- Row testers write to the real test database; isolation is the host's job.
- Revoking permission between opening and submitting an import should be tested with [action assertions](action-assertions.md).
- All Transfer class names and the job message shape are decided by Transfer.
- Queued work could also be inspected with Messenger's in-memory transport; the recording fake keeps tests independent of Messenger, which is optional.
