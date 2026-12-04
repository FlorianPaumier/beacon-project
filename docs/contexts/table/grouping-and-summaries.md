# Grouping and summaries

Context: Table · Phase: deferred · Status: deferred

## Filament concept

Rows can be grouped under headings, and columns can show sums, averages, counts, ranges or distinct values per page, group or whole result.
Sources: `tables/grouping-and-summaries.md`.

## Laravel mechanics

Groups order and scope the Eloquent query, with per-driver date handling gaps. Summarizers wrap the filtered query as a derived table. Custom summarizers without a combined select run one query per group.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `GroupDefinition` | Key, field, label, date flag, collapsible, title rules |
| Domain | `SummaryDefinition`, `SummaryResult` | Aggregate kind and format |
| Application | `Query\FetchSummaries` | One bounded pass for page, group and total |
| Application | `Port\TableDataSource` | Needs an added `aggregate()` method |
| Infrastructure | `Doctrine\DoctrineTableDataSource` | `GROUP BY` queries |
| UI | `Builder\Group`, `Builder\Summary\Sum`, `Average`, `Count`, `Range`, `Values` | Fluent API |
| UI | `Twig\GroupHeader`, `Twig\SummaryRow` | Rows |

## Usage

```php
use Devgeek\BeaconAdmin\Table\UI\Builder\Group;
use Devgeek\BeaconAdmin\Table\UI\Builder\Summary\Sum;

Table::make('orders')
    ->groups([Group::make('status')->label('Status')->collapsible()])
    ->defaultGroup('status')
    ->columns([
        TextColumn::make('total')->money('EUR')->summarize(Sum::make('total')->label('Total')),
    ]);
```

## Rules

- Summaries use the same scope, search and filters as the rows.
- Aggregates are computed in SQL. Group summaries cover only the groups shown on the current page, in one query.
- `Values` will have a maximum number of distinct values and will say when it truncates.
- Group keys received from the browser are checked and bound as parameters.
- Rows stay paginated inside grouping.
- "Groups only" mode will paginate groups.

## Differences and gaps

- A custom summarizer must express an aggregate the adapter can run. Loading all values to compute in PHP, such as a median, is not allowed.
- One query per group is dropped.
- Date grouping needs a platform-neutral expression; Doctrine has no portable `date()` function without a custom one.
- Minimal textual or date difference options of ranges are dropped.
- Counting icon occurrences waits for the first summary release.
- Grouping settings persistence uses `TableStateStore`.
- Grouping is disabled during row reordering.
