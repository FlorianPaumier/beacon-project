# Widget frontend

Context: Widget · Phase: 4 · Status: planned

## Filament concept

Widgets share a grid wrapper. Charts and sparklines are lazy-loaded browser components with theme-aware colors, loading states and live data events.
Sources: `display/widgets-frontend.md`.

## Laravel mechanics

Blade views wrap Livewire widgets. Alpine components build Chart.js instances, read colors from hidden elements and CSS variables, and listen for Livewire events. The canvas is excluded from re-rendering.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | none | No browser concern |
| Application | none | No browser concern |
| Infrastructure | none | No browser concern |
| UI | `Twig\WidgetShell`, `Twig\Stat`, `Twig\Chart` | Markup |
| UI | `assets/styles/widget.css` | `bk-wi-` classes (path proposed) |
| UI | Stimulus `chart-theme` controller | Colors and `--chart-*` properties for Chart.js |
| UI | Stimulus `sparkline` controller | Small line chart |

## Usage

```css
.bk-wi-chart { --chart-line-tension: 0.3; --chart-bar-border-radius: 0; }
.bk-wi-stat { --stat-chart-fill: none; }
```

```twig
<div class="bk-wi-chart" role="img" aria-label="{{ chart.accessibleName }}">
    {{ render_chart(chart.model, {'aria-hidden': 'true'}) }}
</div>
```

The `render_chart` function comes from `ux-chartjs`; its use here is unverified.

## Behaviour

| Concern | Plan |
|---|---|
| Lazy loading | Placeholder with a polite status; decorative content hidden from assistive technology |
| Polling | LiveComponent polling; skipped when the interval is `null` |
| Data updates | Chart updated in place when data changes |
| Theme changes | Controller reapplies colors on light or dark switch |
| Resize | Observer on the container |
| Cleanup | Chart destroyed on disconnect, including Turbo navigation |

## Differences and gaps

- No Alpine code is copied; behaviour is rewritten in TypeScript.
- Explicit chart options from PHP win over CSS-derived values.
- Chart.js is only loaded on pages with charts (loading strategy unverified).
- Time scales need a date adapter not listed in [dependencies](../../dependencies.md).
- Global browser variables for plugins are replaced by `ux-chartjs` events in the host application.
- Interaction between chart canvas, Turbo cache and LiveComponent morphing must be tested.
- Compiled assets depend on the TypeScript decision of Phase 0.
