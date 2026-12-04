# Charts

Context: Widget · Phase: 4 · Status: planned

## Filament concept

One chart widget covers bar, line, pie, doughnut, radar, polar area, bubble and scatter charts, with heading, options, filters, empty state and live updates.
Sources: `display/charts.md`.

## Laravel mechanics

A Livewire component returns Chart.js data, memoizes it, compares a checksum and dispatches an update event. Options may be raw JavaScript. Filters are a public select value or a form schema. Alpine drives the canvas.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `ChartType`, `ChartData`, `ChartDataset` | Typed, size-limited data |
| Domain | `ChartFilter` | Allowed values with explicit labels |
| Application | `Query\BuildChart` | Validate filter, build data, detect empty |
| Infrastructure | none | Host repositories provide data |
| UI | `ChartWidget` | Widget service base class |
| UI | `Live\ChartWidgetComponent` | Filter prop, polling |
| UI | `Twig\Chart` | Uses `symfony/ux-chartjs` (optional) |

## Usage

```php
use Devgeek\BeaconAdmin\Widget\Domain\ChartData;
use Devgeek\BeaconAdmin\Widget\Domain\ChartType;
use Devgeek\BeaconAdmin\Widget\Domain\WidgetContext;
use Devgeek\BeaconAdmin\Widget\UI\ChartWidget;

class PostsChart extends ChartWidget
{
    protected string $heading = 'Posts';
    protected string $description = 'Posts published per month.';

    public function __construct(private PostRepository $posts) {}

    public function type(): ChartType { return ChartType::Bar; }

    public function filters(): array { return ['month' => 'Last month', 'year' => 'This year']; }

    protected function data(?string $filter, WidgetContext $context): ChartData
    {
        $series = $this->posts->countsPerPeriod($filter ?? 'year');

        return ChartData::of($series->labels, ['Posts' => $series->values]);
    }

    protected function options(): array { return ['plugins' => ['legend' => ['display' => false]]]; }
}
```

## Options

`heading`, `description`, `color`, `maxHeight`, `collapsible`, `pollingInterval`, assistive text, and empty state heading, text, icon and actions.

## Rules

- The filter value is checked against the declared options; anything else falls back to the default.
- Data must be aggregated. Proposed caps: 20 datasets and 1000 points each.
- The canvas gets an accessible name from heading and description, plus an optional text alternative.

## Differences and gaps

- Raw JavaScript option strings are dropped. Options are PHP arrays; callbacks are added by a host Stimulus controller on the chart events (unverified).
- Deprecated per-type classes are dropped.
- Filter forms with fields are deferred. Widget may not use Form; a later version could open them through Action's `ModalFormFactory`.
- Polling is 30 s by default.
- Updating a chart without recreating the canvas across re-renders is unverified.
- Chart.js plugins are registered by the host application.
- Without `ux-chartjs`, using a chart widget throws a clear error.
- A trend helper package has no Beacon equivalent; hosts write repository queries.
