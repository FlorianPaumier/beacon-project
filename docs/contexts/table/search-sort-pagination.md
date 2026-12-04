# Search, sort and pagination

Context: Table · Phase: 3 · Status: planned

## Filament concept

A toolbar search and per-column searches narrow rows, headers sort them, and page controls split them. State can persist in the session.
Sources: `tables/search-sort-pagination.md`.

## Laravel mechanics

Livewire properties hold search, sort and page size. Terms become `LIKE` conditions on Eloquent columns or relations, with escaping. Pagination is length aware, simple or cursor based, and may offer an "all" page size.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `SearchTerm` | Trimmed, length-limited, split into words |
| Domain | `SortRule`, `SortDirection` | Column key and `asc` or `desc` |
| Domain | `PageSizePolicy` | Options, default, hard maximum; validates itself and creates `PageRequest` |
| Domain | `PageRequest`, `PaginationMode` | Page and size, both at least 1; `Counted` or `Simple` |
| Application | `Query\NormalizeTableState` | Whitelist columns, directions, sizes |
| Application | `Port\TableDataSource`, `Port\TableStateStore` | Read; persist |
| Infrastructure | `Doctrine\DoctrineTableDataSource`, `Doctrine\LikePattern` | Escaped, bound patterns |
| UI | `Builder\Table`, `Live\TableComponent` | Options, `LiveProp` state |

## Usage

```php
use Devgeek\BeaconAdmin\Table\Domain\PaginationMode;

Table::make('orders')
    ->searchDebounce(300)
    ->searchPlaceholder('Search orders')
    ->defaultSort('createdAt', 'desc')
    ->paginationPageOptions([10, 25, 50])
    ->defaultPaginationPageOption(10)
    ->paginationMode(PaginationMode::Simple)
    ->persistSortInSession();

TextColumn::make('customer.name')->searchable(individual: true, global: false)->sortable();
```

## Search rules

- Every word must match at least one searchable field (AND of ORs). `splitSearchTerms(false)` keeps the phrase.
- `%`, `_` and the escape character will be escaped in every `LIKE`, including per-column searches, with an explicit `ESCAPE '!'` clause. SQL Server also needs `[` escaped.
- Proposed limits: 100 characters and 8 words.
- Case handling depends on the platform; the adapter will lower both sides where needed.

## Sort rules

- Only sortable, visible columns are accepted. Anything else falls back to the default sort.
- The identifier will always be appended as the last sort key.
- Header clicks cycle ascending, descending, default. Small screens get a sort select.

## Pagination rules

| Rule | Proposal |
|---|---|
| Default options | 5, 10, 25, 50; default 10 |
| Hard maximum | 100 per page, bundle configuration |
| Unlisted size | Replaced by the default |
| Page number | At least 1; out of range shows the last page in counted mode |

`PageSizePolicy(options, default, hardMax)` will throw unless the options are a non-empty list of distinct sizes between 1 and `hardMax`, and the default is one of them. Client page and size become a `PageRequest` only through it.

Search, sort, filter or size changes reset the page.

## Differences and gaps

- `paginated(false)` and the `all` page size will be dropped: every query is bounded.
- Page sizes are always enforced; the opt-in flag disappears.
- Disabling the key tie breaker will be dropped.
- Cursor pagination is deferred.
- A custom search callback becomes a data source or adapter extension, not a builder closure.
- External search engines will need their own `TableDataSource`.
- Session keys will include user and table key; tenant scoping is deferred with Auth.
- URL binding of search, sort and page uses `LiveProp` URL options (unverified).
