# Transfer context

![Illustration for the transfer context](../../images/contexts/transfer.webp)

Namespace: `Devgeek\BeaconAdmin\Transfer\<Layer>`. Nothing here is built. The whole context is deferred.

## Responsibility

Transfer will own CSV import, CSV and XLSX export, their column definitions, background runs, progress, failed rows and file downloads.

## Allowed dependencies

Transfer, Shared, Schema, Action, Form, Table, Notification. See [contexts](../../architecture/contexts.md).

The import and export modals build their fields with Schema and Form.

## Ports

| Port | Owner | Status | Used for |
|---|---|---|---|
| `ModalFormFactory` | Action | listed in [ports](../../architecture/ports.md) | Modal forms |
| `ValueValidator` | Form | listed | Import row values |
| `TableDataSource` | Table | listed | Export rows |
| `Authorizer` | Shared | listed | Every start, job, row and download |
| `JobDispatcher` | Shared | listed | Background chunks |
| `UrlGenerator` | Shared | listed | Download links |
| `NotificationSender`, `NotificationStore`, `NotificationBroadcaster` | Notification | listed | Started and completed messages |
| `SpreadsheetReader`, `SpreadsheetWriter` | Transfer | **proposed** | Streamed file formats |
| `TransferRunStore` | Transfer | **proposed** | Runs, progress, failed rows |
| `TransferFileStore` | Transfer | **proposed** | Private files; revisit whether Form's `FileStorage` is enough |
| `ImportTarget` | Transfer | **proposed** | Find and save records through a scoped query |
| `ActorContext` | Shared | **proposed** | Restore the initiating user inside a worker |

## Pages

| Page | Concept | Phase | Status |
|---|---|---|---|
| [import](import.md) | Importers, mapping, row pipeline | 5 | deferred |
| [export](export.md) | Exporters, column selection, formats | 5 | deferred |
| [runs-and-downloads](runs-and-downloads.md) | Jobs, progress, completion, downloads | 5 | deferred |
