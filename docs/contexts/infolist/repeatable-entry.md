# Repeatable entry

Context: Infolist · Phase: 3 · Status: planned

## Filament concept

A repeatable entry renders one child schema per item of a list or relation, as cards, a grid or a table.
Sources: `display/infolist-repeatable-custom.md`.

## Laravel mechanics

The state may be an array, collection, generator or Eloquent relation. Each item gets a cloned child schema. An optional item limit throws when exceeded but does not limit what the database loads.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `RepeatableEntryOptions`, `ItemColumn` | Layout, limit, table headers |
| Application | `Query\BuildInfolistView` | One child view per item |
| Application | `Port\RelatedStateProvider` | Slice of items and total count |
| Infrastructure | `Doctrine\DoctrineRelatedStateProvider` | Query with `setMaxResults` |
| UI | `Builder\RepeatableEntry`, `Builder\ItemColumn` | Fluent API |
| UI | `Twig\RepeatableEntry` | List or table markup |

## Usage

```php
use Devgeek\BeaconAdmin\Infolist\UI\Builder\ItemColumn;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\RepeatableEntry;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\TextEntry;

RepeatableEntry::make('comments')
    ->table([ItemColumn::make('Author')->width('12rem'), ItemColumn::make('Content')->wrapHeader()])
    ->schema([TextEntry::make('author.name'), TextEntry::make('content')])
    ->limit(25);
```

## Options

| Option | Behaviour |
|---|---|
| `schema` | Child entries of one item |
| `grid` | Cards per breakpoint |
| `contained` | Card styling, on by default |
| `table` | Columns map to children by position; counts must match |
| `limit` | Items read and shown, proposed default 25, hard maximum 100 |
| `placeholder` | Empty text |

## Rules

- The limit applies in the query, not after loading the collection.
- When more items exist, the entry shows how many are hidden.
- Related items are filtered by view permission through `Authorizer`; the hidden count must not reveal forbidden records, so permission rules belong in the query where possible.
- Nested repeatables are limited to one level in v0.1.
- Item keys are stable identifiers, never raw array keys used as paths.

## Differences and gaps

- `maxItemsForProcessing` is replaced by the query limit. It truncates and does not throw.
- Paging through a long relation inside an infolist is not offered; use a table, which belongs to Resource relation managers.
- Filament skips extra children in table mode; Beacon will throw on a mismatch.
- Non-component children throw.
- Generators are consumed up to the limit only.
- Small screens stack table rows with visible labels.
- Filtering and ordering of related items need an option on the provider, not yet designed.
