# Filter layout and state

Context: Table · Phase: 3 · Status: planned

## Filament concept

Table settings decide where the filter form appears, whether changes wait for an Apply button, whether state persists, and how active filters are listed.
Sources: `tables/filters-layout-and-state.md`.

## Laravel mechanics

Livewire keeps an applied state and a deferred state. The deferred form re-renders partially. Session persistence uses tenant-aware keys. Alpine opens dropdowns and side panels.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `FilterLayout`, `FilterSettings` | Placement, deferral, columns |
| Domain | `FilterState` | Defined in [filters](filters.md) |
| Application | `Command\CommitFilterDraft`, `RemoveFilter`, `ResetFilters` | State transitions |
| Application | `Port\TableStateStore` | Optional persistence |
| Infrastructure | `Session\SessionTableStateStore` | Session adapter |
| UI | `Live\TableComponent` | Draft and applied `LiveProp` values |
| UI | `Twig\FilterPanel`, `Twig\FilterIndicators` | Markup, `bk-ta-filters` |

## Usage

```php
use Devgeek\BeaconAdmin\Table\Domain\FilterLayout;

Table::make('posts')
    ->filters([$status, $featured], layout: FilterLayout::AboveContentCollapsible)
    ->filtersFormColumns(3)
    ->deferFilters(false)
    ->persistFiltersInSession()
    ->deselectAllRecordsWhenFiltered();
```

## Layouts

| Layout | Phase 3 |
|---|---|
| Dropdown (default) | yes |
| Modal | yes, using Action modals |
| Above content, collapsible or not | yes |
| Below content | yes |
| Before or after content side panels | later |
| Hidden (defaults still apply) | yes |

## Behaviour

- Filters are deferred by default. Apply copies the draft into the applied state; removing a badge or resetting applies at once.
- Any applied change resets the page and, by default, clears the selection.
- The trigger badge counts indicators.
- "Remove all" keeps indicators marked as not removable, and also clears searches.
- Invalid restored state (unknown filter, wrong type, bad encoding) is discarded.

## Differences and gaps

- Draft values live only in the component; a failed validation keeps them and leaves the applied state untouched.
- Rearranging filter groups with layout components (`filtersFormSchema`) will use Schema layout and may come after Phase 3.
- Customising apply, reset and trigger buttons will use Action definitions.
- Turning off selection clearing also changes how "select all" works; see [selection](actions-and-selection.md). A bulk run must always use the applied state it was selected under.
- Filter state in the URL is off by default and enabled per table.
- Session persistence is keyed by user and table; tenant keys are deferred.
- Partial re-render of the form alone is dropped.
