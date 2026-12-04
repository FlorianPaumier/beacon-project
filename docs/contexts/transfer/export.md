# Export

Context: Transfer · Phase: 5 · Status: deferred

## Filament concept
An action or bulk action exports table records, or a selection, to CSV or XLSX. Users choose and rename columns; an exporter class defines them. Source: `actions/export.md`.

## Laravel mechanics
An `Exporter` per Eloquent model, a serialized query passed to queued jobs, relationship aggregates and eager loading, Laravel storage disks and OpenSpout for XLSX.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `ExportColumnDefinition` | Name, label, enabled by default, formatting, formula guard |
| Domain | `ExportFormat` | Csv, Xlsx |
| Domain | `ExportRequest` | Exporter name, column map, formats, options, filter state or selected keys |
| Domain | `FormulaGuard` | Neutralise dangerous leading characters |
| Application | `Exporter` | Contract: columns, base scope, abilities, file name, completion text |
| Application | `StartExportHandler`, `ExportChunkHandler`, `FinishExportHandler` | Run the export |
| Application | `Port\SpreadsheetWriter` (proposed) | Streamed writing and part assembly |
| Infrastructure | `OpenSpoutWriter` | CSV and XLSX |
| UI | `Builder\ExportColumn`, `Builder\ExportAction`, `Builder\ExportBulkAction` | Builders on Action's builders |
| UI | `Command\MakeExporterCommand` | `make:beacon:exporter` |

### Data access and authorization
- Rows will be read through Table's `TableDataSource`, in bounded batches, with `TableCriteriaProvider` criteria and the exporter's scope applied on top of the user's filters.
- Starting requires the export ability. Each job restores the user and checks it again.
- Every record is authorized for viewing before it is written. Refused records are skipped and counted.
- Selected keys are resolved again through the scoped query; unknown keys are ignored and counted.

### Options
| Action | Column |
|---|---|
| `exporter`, `chunkSize` (100), `maxRows`, `formats`, `fileName`, `options`, `columnMapping`, `columnMappingColumns`, `enableVisibleTableColumnsByDefault`, `modifyScopeUsing` | `label`, `enabledByDefault`, `visible`, `state`, `default`, `formatStateUsing`, `limit`, `words`, `prefix`, `suffix`, `listAsJson`, `separator`, `distinctList`, aggregates, `preventFormulaInjection` |

## Usage
```php
ExportAction::make('export')
    ->authorize(RecordAbility::Export)
    ->exporter(ProductExporter::class)
    ->formats([ExportFormat::Csv])
    ->maxRows(100000);

ExportBulkAction::make('exportSelected')
    ->authorize(RecordAbility::Export)
    ->authorizeRecords(RecordAbility::View)
    ->exporter(ProductExporter::class);
```

## Differences and gaps
| Topic | Beacon |
|---|---|
| Serialized query in the job | Dropped. Jobs carry names, filter state and keys; the query is rebuilt |
| No per-record authorization | Each record authorized |
| Formula protection opt-in | On by default; opt out per column |
| `modifyQueryUsing` | Scope hook on the data source request; it can only narrow |
| Delimiter on the action (ignored in the source) | Defined on the exporter only |
| Custom format classes | Deferred |
| XLSX styling hooks | Offered by the adapter; the OpenSpout 5 style API is unverified |
| Test export of one record | Testing context |

- `TableDataSource` is designed for pages. Stable iteration over many rows (keyset batches) must be agreed with Table.
- Rows added or removed during a run may appear or not; an export is not a snapshot.
- Relationship aggregates and eager loading depend on what the data source supports.
- Per-record checks add cost on large exports. Measure; do not remove them.
- The column selection form goes through `ModalFormFactory`.
- The bulk action receives a selection, not hydrated records, and reads them in chunks inside the jobs.
