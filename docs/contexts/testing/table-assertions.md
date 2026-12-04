# Table assertions

Context: Testing · Phase: 5 · Status: planned

## Filament concept
Assert visible records and their order, column configuration and values, search, sort, filters, summaries and row or bulk actions. Sources: `core/testing-tables.md`, `core/testing-resources.md`.

## Laravel mechanics
Livewire macros from the tables package match `wire:key` values in rendered HTML, set public properties such as the search term, and inspect column objects. Older table-specific action helpers exist beside the unified API.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| UI | `TableAssertions` | Trait used by `PageTester` |
| UI | `TableInspector` | Rebuild the table definition and resolve one record through the page's scoped query |

### Methods

| Group | Methods |
|---|---|
| Records | `assertCanSeeRecords(iterable $records, bool $inOrder = false)`, `assertCanNotSeeRecords`, `assertRecordCount(int $total)`, `goToPage(int $page)`, `loadTable()` |
| Query | `searchTable(string $term = '')`, `searchColumns(array $terms)`, `sortTable(string $column, SortDirection $direction)`, `filterTable(string $name, mixed $value = true)`, `removeFilter(string $name)`, `resetFilters()` |
| Columns | `assertColumnExists(string $name, ?Closure $check = null)`, `assertColumnVisible`, `assertColumnHidden`, `assertColumnRendered`, `assertColumnState(string $name, mixed $state, $record)`, `assertColumnFormattedState`, `assertColumnDescription`, `toggleAllColumns(bool $on = true)` |
| Filters | `assertFilterExists`, `assertFilterVisible`, `assertFilterHidden` |
| Selection | `selectRecords(iterable $records)`, then [action assertions](action-assertions.md) with `bulk()` |
| Summaries | `assertSummary(string $column, string $summarizer, mixed $expected)` |

Rules:
- Rows are found by `data-bk-record`, cells by `data-bk-column` ([test harness](test-harness.md)). Record identifiers come from the identifier Table assigns, not from a guessed property.
- Record assertions see the current page only. `assertRecordCount` is the total matching the query.
- Query methods drive the same live properties as the browser.
- `filterTable` fails if the filter does not exist.
- Column state is checked for a record only if the scoped query returns it, so a leak cannot pass silently.
- Expected ordering should be produced by the database, since collation differs from PHP sorting.
- Array data sources must work with the same assertions.

## Usage

```php
$this->beaconPage(ListPosts::class)
    ->assertCanSeeRecords($posts)
    ->searchTable($first->getTitle())
    ->assertCanSeeRecords([$first])
    ->assertCanNotSeeRecords($others)
    ->searchTable()
    ->sortTable('title', SortDirection::Descending)
    ->assertCanSeeRecords($sortedByDatabase, inOrder: true)
    ->filterTable('published')
    ->assertColumnState('author.name', 'Ada', $first);
```

## Differences and gaps
- Only the unified action API is offered; the table-specific action helpers are not ported.
- Extra attribute and select option assertions are replaced by the check closure on `assertColumnExists`.
- Summaries, column toggling, per-column search and deferred loading are asserted only once Table designs them.
- Editable columns and clicking a column action need Table's design first.
- `SortDirection` belongs to Table ([layers](../../architecture/layers.md)); its case names are assumed.
- Relation manager tables need the owner parameters decided by Resource.
