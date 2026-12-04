# Import

Context: Transfer · Phase: 5 · Status: deferred

## Filament concept
An action uploads a CSV, maps its headers to the columns of an importer class, and imports rows in background chunks, collecting failed rows for download. Source: `actions/import.md`.

## Laravel mechanics
An `Importer` per Eloquent model with Laravel validation rules, hooks and relationship resolution; a Livewire file upload; queued job batches; `imports` and `failed_import_rows` tables.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `ImportColumnDefinition` | Name, label, mapping requirement, cast, guesses, examples, sensitive flag |
| Domain | `ColumnMap`, `CastType`, `RowResult` | Mapping, casts, imported or skipped or failed |
| Application | `Importer` | Contract: columns, record lookup, abilities, completion text |
| Application | `StartImportHandler` | Authorize, inspect the file, check limits, create the run, dispatch |
| Application | `ImportChunkHandler`, `ImportRowHandler` | Process rows; validate through Form's `ValueValidator` |
| Application | `Port\SpreadsheetReader` (proposed) | Headers, count, bounded row ranges |
| Application | `Port\ImportTarget` (proposed) | Find through the scoped query, create, save |
| Infrastructure | `OpenSpoutReader`, `DoctrineImportTarget` | `openspout/openspout` (optional third-party library); Doctrine |
| UI | `Builder\ImportColumn`, `Builder\ImportAction` | Column builder; action built on Action's builder |
| UI | `Command\MakeImporterCommand` | `make:beacon:importer` |

### Row pipeline
remap by `ColumnMap`, cast, find the record in the scoped query, **authorize** (create on the class, or update on the found record), check mapping required for new records, validate, fill, save, save associations. Hooks surround validate, fill, save, create and update.

### Column options
| Methods | Purpose |
|---|---|
| `requiredMapping`, `requiredMappingForNewRecordsOnly` | Mapping rules |
| `rules`, `nestedRecursiveRules` | Form's Domain rules on the cast value |
| `numeric`, `integer`, `boolean`, `array`, `enum`, `castStateUsing` | Casting |
| `relationship`, `fillRecordUsing`, `saveRelationshipsUsing`, `ignoreBlankState` | Writing |
| `guess`, `example`, `exampleHeader`, `helperText`, `sensitive` | Mapping help and privacy |

### Action options
`importer`, `chunkSize` (100), `maxRows`, `headerOffset`, `csvDelimiter`, `csvEncoding`, `options`, `fileRules`.

## Usage
```php
ImportAction::make('import')
    ->authorize(RecordAbility::Import)
    ->importer(ProductImporter::class)
    ->maxRows(10000)
    ->chunkSize(250);

// inside ProductImporter
public function columns(): array
{
    return [
        ImportColumn::make('sku')->requiredMapping()->rules([new Required()])->toDefinition(),
        ImportColumn::make('price')->numeric(decimalPlaces: 2)->guess(['cost'])->toDefinition(),
    ];
}
```
`Importer` lives in Application, so its columns are definitions. Their rules are Form's `RuleSet`; no Symfony constraint object appears. `CustomRule` ids resolve as in [validation](../form/validation.md).

## Differences and gaps
| Topic | Beacon |
|---|---|
| No per-record authorization by default | Every row is authorized against the record reloaded through the scoped query |
| Default lookup by primary key | Importer must declare its lookup explicitly; no silent default |
| Rules as strings | Domain rule objects |
| Model class guessed from importer name | Declared explicitly |
| Generator from database columns | From Doctrine metadata, later |
| Custom job class | Dropped; extend through hooks and `JobDispatcher` configuration |
| Excel import | Not in scope: the source is CSV only |

- Upload checks (type, size, duplicate headers) run on the server; files are private and the path is never taken from the browser.
- The row limit is enforced before any job is dispatched, while streaming.
- A failed Doctrine flush can close the entity manager. Transaction and reset strategy per row or chunk is unverified.
- Encoding detection and delimiter guessing need our own code or a verified OpenSpout option (unverified).
- `RecordStore` belongs to Resource and cannot be used. `ImportTarget` needs the same scoping rules, supplied by the importer.
- Modal fields (upload, mapping, options) go through `ModalFormFactory`. Mapping selects depend on the uploaded file.
