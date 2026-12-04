# Columns

Context: Table · Phase: 3 · Status: planned

## Filament concept

A column renders one cell per record, with label, state, formatting, links, visibility, sorting and search. Columns can be grouped under a shared header.
Sources: `tables/columns.md`.

## Laravel mechanics

Columns are view components named after an Eloquent attribute or dotted relation. Closures receive `$record` and `$state`. The table eager loads relations, applies relationship aggregates and clones the column for each row. Livewire methods handle column clicks.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `ColumnDefinition` | Key, path, label, flags, typed options |
| Domain | `ColumnGroupDefinition` | Header spanning columns |
| Domain | `AggregateSpec` | Count, exists, sum, average, min, max of a relation |
| Domain | `CellView` | Resolved state, formatted value, URL, tooltip, color |
| Application | `Query\BuildRowViews` | Evaluate closures per record into `CellView` |
| Infrastructure | `Doctrine\DoctrineTableDataSource` | Joins and aggregate subqueries for the page |
| UI | `Builder\Column` and subclasses | Fluent API |
| UI | `Twig\Cell` | Renders a `CellView` |

## Usage

```php
use Devgeek\BeaconAdmin\Table\UI\Builder\ColumnGroup;
use Devgeek\BeaconAdmin\Table\UI\Builder\TextColumn;

TextColumn::make('author.name')
    ->label('Author')
    ->searchable()
    ->sortable()
    ->toggleable(hiddenByDefault: true)
    ->hiddenFrom('md')
    ->url(fn (Post $record) => ['app_user_show', ['id' => $record->getAuthor()->getId()]])
    ->tooltip(fn (Post $record) => $record->getAuthor()->getEmail());

ColumnGroup::make('Dates', [
    TextColumn::make('createdAt')->dateTime(),
    TextColumn::make('updatedAt')->dateTime(),
])->alignCenter();
```

## Common options

| Group | Options |
|---|---|
| Identity and state | `label`, `state`, `default`, `placeholder`, `separator`, `distinctList` |
| Visibility | `hidden`, `visible`, `hiddenFrom`, `visibleFrom`, `toggleable` |
| Data | `sortable(columns)`, `searchable(fields)`, `counts`, `exists`, `sum`, `avg`, `min`, `max` |
| Layout | alignment, `width`, `grow`, `wrapHeader`, `inline`, extra attributes |
| Interaction | `url`, `openUrlInNewTab`, `action`, `disabled`, `disabledClick`, `tooltip`, `headerTooltip` |

A column URL or action will take priority over the record URL or action.

## Differences and gaps

- Columns will not be cloned. Closures will receive the record as an argument through `ValueEvaluator`.
- Static visibility will be evaluated without a record, so `hidden` closures must not require one.
- A hidden column will take no part in search, sort or aggregates, and its state will not be sent to the browser. CSS breakpoints (`hiddenFrom`) are cosmetic only and must not protect data.
- URLs will allow only relative, `http`, `https`, `mailto` and `tel` targets. Extra attribute values will be escaped.
- Column actions run through the Action pipeline, with the record reloaded and authorized.
- Hiding by host component class (`hiddenOn`) will be dropped; use `visible()` with a closure.
- Custom sort and search query closures become criteria or adapter extensions (see [data sources](data-sources.md)).
- Column labels default to a humanized name. Translation will go through `Label`.
- JSON path search is not designed yet.
