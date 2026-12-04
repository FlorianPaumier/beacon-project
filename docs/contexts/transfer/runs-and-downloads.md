# Runs and downloads

Context: Transfer · Phase: 5 · Status: deferred

## Filament concept
Imports and exports run as background chunks with progress counters, then notify the user with the result and links to download exported files or failed rows. Sources: `actions/import.md`, `actions/export.md`.

## Laravel mechanics
Queue job batches and chains, job middleware against overlap, Eloquent run models with pruning, signed routes with policy or owner checks, and queued database notifications.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `TransferRun` | Direction, owner, definition name, file reference, totals, dates |
| Domain | `FailedRow` | Original data without sensitive columns, error message |
| Domain | `ChunkRef`, `Progress` | Idempotent chunk identity and counters |
| Application | `RecordChunkResultHandler` | Update counters once per chunk; detect completion |
| Application | `CompleteTransferHandler` | Close the run and notify |
| Application | `DownloadTransferFileHandler` | Authorize and open a file stream |
| Application | `Port\TransferRunStore`, `Port\TransferFileStore` (proposed) | Persistence and private files |
| Application | `Port\ActorContext` (Shared, proposed) | Run as the initiating user |
| Infrastructure | `DoctrineTransferRunStore`, `LocalTransferFileStore`, `FlysystemTransferFileStore` | Adapters |
| UI | `Controller\DownloadExportController`, `DownloadFailedRowsController` | Streamed responses |

### Lifecycle
1. Start: authorize, create the run, dispatch chunk messages through `JobDispatcher`.
2. Each chunk: restore the user, authorize again, process, record the result under its `ChunkRef`.
3. When all chunks are recorded, complete once.
4. Send success, warning (partial) or danger (nothing succeeded), with `NotificationLink` downloads: stored (and broadcast) when queued, a toast when synchronous.

There is no job batch equivalent to rely on, so completion is derived from the run store. Counter updates must be atomic.

### Downloads
For every request the controller's use case will: require a logged-in user, reload the run through a query scoped to that user, ask `Authorizer` for the download ability, and take the file path from the run. A signed URL (with expiry) is an extra, never the permission.

## Usage
```php
$link = NotificationLink::make('Download CSV')
    ->route('beacon_export_download', ['id' => $run->id, 'format' => 'csv'])
    ->markAsRead();
```

## Differences and gaps
| Topic | Beacon |
|---|---|
| Owner-only fallback when no policy exists | A bundle voter grants the owner; applications may replace it |
| Per-importer job tuning (queue, backoff, tags) | Messenger routing and retry configuration |
| Overlap protection | Idempotent chunks; a lock if needed (`symfony/lock` is not in [dependencies](../../dependencies.md)) |
| Run events (started, chunk processed, completed) | Published through a port to be named when built |
| Test fakes | Testing context; Messenger test transport |
| Panel and tenant restoration in workers | Needs Auth tenancy design; Transfer cannot reference Panel or Auth |

- A worker has no security token. Without `ActorContext`, authorization cannot work, so a run must fail closed. A deleted or disabled user stops the run.
- `Authorizer::can()` takes no user. Evaluating voters for a restored user is unverified.
- Run, chunk and file retention need a pruning command.
- Workers and web servers must share the file storage.
- Failed-row files hold untrusted values: formula protection applies, and sensitive columns are never stored.
- Unexpected exceptions are logged; the user sees a generic message.
- Messages carry no closures, entities or file contents beyond the chunk's row range.
