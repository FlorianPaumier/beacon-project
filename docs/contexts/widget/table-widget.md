# Table widget

Context: Widget · Phase: 4 · Status: planned

## Filament concept

A widget that shows a table, usually the latest records, on a dashboard or page.
Sources: `display/table-widget.md`.

## Laravel mechanics

A Livewire widget uses the table trait, derives a heading from the class name and uses simple pagination over an Eloquent query.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `WidgetDefinition` | Placement, permission, parameters |
| Application | Table's `Query\FetchTableRows` | Rows, search, sort, pagination |
| Infrastructure | Table's data source, bound by wiring | Widget adds no adapter |
| UI | `TableWidget` | Widget service base class; its `table()` returns a table builder |
| UI | `Live\TableWidgetComponent` | Widget shell around Table's component logic |

## Usage

```php
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Devgeek\BeaconAdmin\Table\UI\Builder\TextColumn;
use Devgeek\BeaconAdmin\Widget\UI\TableWidget;

class LatestOrdersWidget extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest orders')
            ->source(Order::class)
            ->defaultSort('createdAt', 'desc')
            ->defaultPaginationPageOption(5)
            ->poll(30)
            ->columns([
                TextColumn::make('number')->searchable(),
                TextColumn::make('total')->money('EUR'),
                TextColumn::make('status')->badge(),
            ]);
    }
}
```

## Defaults

| Setting | Default |
|---|---|
| Heading | Humanized class name without the `Widget` suffix |
| Pagination | Simple, 5 per page |
| Column span | 1 |
| Polling | Set on the table, not on the widget |

## Rules

- All table rules apply: bounded queries, escaped search, explicit option labels, per record authorization for actions and editable cells.
- The widget permission is checked in addition to table permissions.
- Parameters that scope rows are not writable by the browser and become mandatory criteria.
- Several table widgets on one page need distinct table keys.

## Differences and gaps

- Table features deferred in the Table context are deferred here too.
- Deprecated static heading members are dropped.
- Table widget hooks belong to Panel or Twig blocks.
- `Live\TableWidgetComponent` must reuse Table's live behaviour without Infrastructure access. Whether through a trait or composition is open.
- Links to resource pages are built by the host with route names, since Widget may not use Resource.
