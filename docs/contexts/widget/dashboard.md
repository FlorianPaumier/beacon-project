# Dashboard grid and page filters

Context: Widget · Phase: 4 · Status: planned

## Filament concept

The dashboard page places registered widgets in a responsive grid, optionally with page-wide filters shown as a form or in an action modal. Hosts can add several dashboards.
Sources: `display/dashboard.md`.

## Laravel mechanics

The dashboard is a Livewire panel page. Filters are a public array bound to the URL and session, passed to widgets as a reactive property. The form variant applies live and is not validated; the action variant applies on submit.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `DashboardLayout` | Columns per breakpoint, ordered widget keys |
| Domain | `PageFilters` | Read-only map of validated values |
| Application | `Query\BuildDashboard` | Visible widgets in order |
| Infrastructure | `Registry\TaggedWidgetRegistry` | Widget lookup |
| UI | `Builder\DashboardGrid` | Fluent layout |
| UI | `Twig\DashboardGrid` | CSS grid of widgets |

Panel will own the rest: the dashboard page class, route, navigation entry, access check, filter form, filter action, session and URL persistence. Panel may use Form and Widget; Widget may use neither Panel nor Form.

## Usage

```php
use Devgeek\BeaconAdmin\Widget\UI\Builder\DashboardGrid;

DashboardGrid::make()
    ->columns(['md' => 4, 'xl' => 5])
    ->widgets([RevenueChart::class, LatestInvoicesWidget::class]);
```

Reading page filters in a widget:

```php
protected function data(WidgetContext $context): array
{
    $since = $context->filters->date('startDate');

    return ['total' => $this->invoices->totalSince($since)];
}
```

## Rules

- Panel validates filter values with Symfony Form constraints before building `PageFilters`, in both variants, including values arriving from the URL.
- Invalid values keep the previous filters and show errors.
- Widgets treat filters as input and bind them as query parameters.
- Widgets receive updated filters from the page. Child prop updates in LiveComponent are unverified.
- A date range filter should have a bounded default.

## Differences and gaps

- Unvalidated live filters are dropped.
- Several dashboards are several Panel pages, each with its own grid.
- The deprecated visible-widgets helpers are dropped.
- Per-widget span refers to the page grid.
- Persisted filters are keyed by user and dashboard; tenant keys are deferred.
- Panel documentation needs a page covering the dashboard page and its filters.

See the release guides for [widget loading](../../releases/0.34.0.md), [statistics](../../releases/0.35.0.md), [charts](../../releases/0.36.0.md) and [tables](../../releases/0.37.0.md).
