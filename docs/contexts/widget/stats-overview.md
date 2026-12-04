# Stats overview

Context: Widget · Phase: 4 · Status: planned

## Filament concept

A grid of cards, each with label, value, description, icon, color, link and optional sparkline.
Sources: `display/stats-overview.md`.

## Laravel mechanics

A Livewire widget builds `Stat` components, polls every 5 seconds by default, and dispatches a browser event for sparklines whose data checksum changed. Chart.js draws them through Alpine.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `StatDefinition` | Key, label, value, description, icons, colors, URL, sparkline |
| Domain | `Sparkline` | Bounded list of numbers |
| Application | `Query\BuildStats` | Evaluate closures, apply placeholders |
| Infrastructure | none | Host repositories provide figures |
| UI | `StatsOverviewWidget`, `Builder\Stat` | Widget service base class; fluent stat builder |
| UI | `Twig\StatsGrid`, `Twig\Stat`, Stimulus sparkline controller | `bk-wi-stats` markup |

## Usage

```php
use Devgeek\BeaconAdmin\Widget\Domain\WidgetContext;
use Devgeek\BeaconAdmin\Widget\UI\Builder\Stat;
use Devgeek\BeaconAdmin\Widget\UI\StatsOverviewWidget;

class OrderStats extends StatsOverviewWidget
{
    protected ?int $pollingInterval = 60;

    public function __construct(private OrderRepository $orders) {}

    protected function stats(WidgetContext $context): array
    {
        return [
            Stat::make('Orders', fn () => $this->orders->countOpen())
                ->description('Open this week')
                ->color('success')
                ->sparkline($this->orders->dailyCounts(days: 14)),
            Stat::make('Refunds', null)->placeholder('-'),
        ];
    }
}
```

## Options

| Option | Behaviour |
|---|---|
| `heading`, `description`, `columns` | Section header and grid; automatic columns by default |
| `descriptionIcon`, `descriptionColor` | Defaults to the stat color |
| `url`, `openUrlInNewTab` | Card becomes a link |
| `placeholder` | Shown for empty values; zero is not empty |
| `key` | Stable identity when order changes |

## Differences and gaps

- Default polling is 30 s, not 5 s.
- Figures must come from aggregate queries; sparkline points are capped (proposed 100).
- Click handlers written as extra attributes with server method strings are dropped. Use `url` or an Action.
- Extra attribute values are escaped.
- Updating one sparkline without redrawing needs a Stimulus controller that survives re-renders (unverified).
- Global stat defaults will use a decorated builder or bundle configuration, not static callbacks.
- Sparklines are decorative: label, value and description must carry the information.
- The deprecated cards method is dropped.
