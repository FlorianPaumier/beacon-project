# Key-value and code entries

Context: Infolist · Phase: 3 · Status: planned

## Filament concept

`KeyValueEntry` shows a flat map as a two-column table. `CodeEntry` shows syntax highlighted source or JSON.
Sources: `display/infolist-entries.md`.

## Laravel mechanics

Key-value state is usually an Eloquent array cast. Code highlighting needs the optional Phiki PHP package and light and dark themes.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `KeyValueEntryOptions` | Column labels, empty text |
| Domain | `CodeEntryOptions` | Language, JSON flags, copy (deferred) |
| Application | `Query\BuildInfolistView` | Normalize arrays, encode nested values |
| Infrastructure | none in Phase 3 | A highlighter adapter is deferred |
| UI | `Builder\KeyValueEntry`, `Builder\CodeEntry` | Fluent API |
| UI | `Twig\KeyValueEntry`, `Twig\CodeEntry` | Table with row headers; `pre` block |

## Usage

```php
use Devgeek\BeaconAdmin\Infolist\UI\Builder\KeyValueEntry;

KeyValueEntry::make('metadata')
    ->keyLabel('Property')
    ->valueLabel('Value')
    ->placeholder('No entries');
```

Deferred form:

```php
CodeEntry::make('payload')->language('json')->copyable();
```

## Phasing

| Feature | Phase |
|---|---|
| Key-value table | 3 |
| Code entry as plain escaped text with copy | deferred |
| Syntax highlighting and themes | deferred |

## Differences and gaps

- Nested values will be encoded as JSON text and escaped.
- A maximum number of rows will apply (proposed 200), with a visible truncation notice.
- Secrets in maps are not detected. Hosts must filter sensitive keys before display.
- `emptyMessage` becomes `placeholder`.
- No PHP highlighter has been chosen or verified. A browser highlighter would add a dependency not listed in [dependencies](../../dependencies.md).
- A highlighter port will be proposed only when the code entry is scheduled.
- Copying needs a secure context.
- Tables use `th scope="row"` for keys and `th scope="col"` for headers.
- The view entry is described under [custom entries](custom-entries.md).
