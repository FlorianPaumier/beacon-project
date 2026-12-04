# Table definition and screen

Context: Table · Phase: 3 · Status: planned

## Filament concept

A fluent `Table` object configures data, columns, filters and actions; a host component keeps the screen state.
Sources: `tables/tables-overview.md`.

## Laravel mechanics

The host Livewire component uses the `InteractsWithTable` trait, which holds public properties (search, sort, filters, selection) and many browser-callable methods. An Eloquent query is filtered, searched, sorted, then paginated. The `Table` object also renders its own HTML.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `TableDefinition` | Columns, filters, actions, defaults, stable table key |
| Domain | `TableState` | Search, filters, sort, page, per page |
| Domain | `TableQuery`, `TablePage`, `PageRequest` | Normalized query and bounded result |
| Application | `Query\FetchTableRows`, `FetchTableRowsHandler` | Authorize, normalize state, call the source |
| Application | `Query\NormalizeTableState` | Drop unknown columns, filters, sorts and page sizes |
| Application | `Port\TableDataSource`, `Port\TableStateStore` | Rows; session persistence |
| Infrastructure | `Session\SessionTableStateStore` | Namespaced by table key and user |
| UI | `Builder\Table` | Fluent configuration |
| UI | `Live\TableComponent` | State as `LiveProp`, interactions as `LiveAction` |

`FetchTableRowsHandler` will run these steps in order:

1. Check list permission with `Authorizer`.
2. Normalize `TableState` against `TableDefinition`.
3. Add mandatory scope criteria, then filters, search, sort and a unique tie breaker.
4. Ask `TableDataSource` for one page.

## Usage

```php
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Devgeek\BeaconAdmin\Table\UI\Builder\TextColumn;

$definition = Table::make('products')
    ->source(Product::class)
    ->columns([
        TextColumn::make('name')->searchable()->sortable(),
        TextColumn::make('price')->money('EUR'),
    ])
    ->defaultSort('createdAt', 'desc')
    ->paginationPageOptions([10, 25, 50])
    ->poll(30)
    ->toDefinition();
```

```twig
<twig:Beacon:Table page="{{ pageKey }}" table="products" />
```

How a component finds its definition again (page class plus table key) will follow the component key rules of Schema.

## Table options

| Option | Beacon behaviour |
|---|---|
| `heading`, `description` | `Label` values |
| `striped`, `stackedOnMobile` | CSS modifiers |
| `readOnly` | Removes header, record, bulk and editable-cell writes; enforced on the server |
| `poll` | Off by default; 30 s when called without a value; `null` disables |
| `deferLoading` | Lazy rendering of the component (LiveComponent lazy option, unverified) |
| `identifier` | Required table key; also prefixes URL parameters |
| Date, money and number defaults | Shared formatting settings, overridable per table |

## Differences and gaps

- The definition will not render HTML. Twig will.
- Definitions will be rebuilt on each request; only `TableState` and keys will survive.
- A single table key replaces the separate identifier and query-string identifier.
- A table without a source will throw when built.
- Reading overrides from legacy host methods and arbitrary injected `arguments` will be dropped.
- Custom `content` and `contentFooter` replacements are covered in [layout](layout-and-empty-state.md).
- Render hooks before and after the content belong to Panel; a Twig block will cover standalone tables.
- Table also needs a pagination renderer. `ux-pagination` is experimental and will stay behind a Beacon interface.
