# Data sources

Context: Table · Phase: 3 · Status: planned

## Filament concept

Rows come from a database query, a relationship, or a closure returning arrays or a paginator from an external API.
Sources: `tables/custom-data.md`, `tables/tables-overview.md`.

## Laravel mechanics

`query()` or `relationship()` gives an Eloquent builder. `records()` replaces it with a closure that receives search, filters, sort and page values and must apply them itself. Without a query, bulk selection is limited to the current page.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `TableQuery` | Criteria, search, sort list, `PageRequest` |
| Domain | `Criteria\Comparison`, `AllOf`, `AnyOf`, `RelationExists` | Storage-neutral conditions |
| Domain | `TablePage` | Rows keyed by record key, `PageRequest`, total or "has more" |
| Application | `Port\TableDataSource` | The only way to read rows |
| Application | `Port\TableCriteriaProvider` | Mandatory criteria merged into every `TableQuery`; implemented by Resource |
| Infrastructure | `Doctrine\DoctrineTableDataSource` | Translates criteria to a `QueryBuilder` with bound parameters |
| Infrastructure | `Array\ArrayTableDataSource` | In-memory rows, for tests and small fixed lists |
| UI | `Builder\Table::source()` | Entity class or data source service |

Proposed `TableDataSource` methods:

| Method | Bound |
|---|---|
| `fetch(TableQuery): TablePage` | One page, size capped |
| `count(TableQuery): int` | Scalar |
| `findByKeys(TableQuery, array $keys): iterable` | Key list capped; scope criteria still apply |
| `keys(TableQuery, int $limit): array` | Explicit limit |

## Usage

A remote API source will implement the port in the host application:

```php
use Devgeek\BeaconAdmin\Table\Application\Port\TableDataSource;
use Devgeek\BeaconAdmin\Table\Domain\TablePage;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;

final class CatalogSource implements TableDataSource
{
    public function fetch(TableQuery $query): TablePage
    {
        $result = $this->client->search($query->search, $query->page->number, $query->page->size);

        // Rows keyed by record key.
        return TablePage::counted($query->page, array_column($result->items, null, 'id'), $result->total);
    }
    // other methods omitted
}
```

```php
Table::make('catalog')->source(CatalogSource::class);
```

`TablePage` will be built only through `counted(PageRequest, rows, total)` or `simple(PageRequest, rows, hasMore)`. Both will throw when there are more rows than the page size, and `counted()` when the total is negative or smaller than the row count.

## Doctrine adapter rules

- Field names will come from definitions and be checked against entity metadata. Client strings will never be concatenated into DQL.
- Dotted names (`author.name`) will become joins. To-many conditions will use `EXISTS` subqueries so keys are not repeated.
- To-many display values will be loaded for the current page keys only, with a per-row limit, to avoid N+1 and unbounded collections.
- Pagination over fetch joins will use the Doctrine paginator (behaviour unverified).

## Differences and gaps

- Builders will not accept query closures: UI may not use Doctrine. Conditions are criteria objects; the extension point for raw DQL inside the Doctrine adapter is still to be designed.
- A custom source must honour criteria, search, filters, sort and page itself. `TablePage` rejects a result larger than the requested page size.
- Array rows get no automatic security scope: the source must restrict them, and actions must authorize.
- A source that cannot list keys will allow current-page selection only.
- Duplicate pivot rows (`allowDuplicates`) are deferred with relation managers.
- A resource scopes this port through `TableCriteriaProvider`. Restrictions that criteria cannot express are still open.
