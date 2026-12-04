# Header, layout and empty state

Context: Table · Phase: 3 · Status: planned

## Filament concept

A table has a header and toolbar, can show records as a table, grid or card layout, and shows a configurable empty state.
Sources: `tables/layout-and-empty-state.md`.

## Laravel mechanics

Layout components (split, stack, grid, panel) replace the HTML table with record cards. Livewire polls or defers loading; Blade views can replace the body or footer. Alpine collapses cards.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `HeaderDefinition`, `EmptyStateDefinition` | Heading, text, icon, actions |
| Domain | `ContentGrid`, `RecordLayout` | Responsive card settings |
| Application | `Query\FetchTableRows` | Distinguishes "no data" from "no match" |
| Infrastructure | none | Twig renders |
| UI | `Builder\Table`, `Builder\Layout\Split`, `Stack`, `Grid`, `Panel` | Fluent API |
| UI | `Twig\TableHeader`, `Twig\EmptyState` | `bk-ta-` markup |

## Usage

```php
use Devgeek\BeaconAdmin\Action\UI\Builder\Action;

Table::make('users')
    ->heading('Users')
    ->description('People who can sign in.')
    ->striped()
    ->stackedOnMobile()
    ->recordClasses(fn (User $record) => ['bk-is-muted' => $record->isDisabled()])
    ->emptyStateHeading('No users yet')
    ->emptyStateDescription('Invite your first teammate.')
    ->emptyStateIcon('heroicons:user-group')
    ->emptyStateActions([Action::make('invite')->url('app_invite')]);
```

## Phasing

| Feature | Phase |
|---|---|
| Heading, description, header actions, toolbar | 3 |
| Empty state and its actions | 3 |
| Striped rows, record classes, stacked on small screens | 3 |
| Loading state and deferred loading | 3 |
| `contentGrid` and card layout components | deferred |
| Collapsible card content | deferred |
| Replacing body or footer | through Twig block overrides |

## Differences and gaps

- Header, empty-state and toolbar actions are hidden and refused on read-only tables.
- The empty state renders only after rows are loaded. With an active search or filter, it will offer to clear them.
- `rootHeadingLevel` stays, so heading order remains accessible.
- Card layouts, when added, will disable the column manager and use the sort select.
- Record classes use `bk-` classes or host CSS. No Tailwind classes will appear in bundle Twig.
- Passing HTML objects as header content will be replaced by a Twig template name.
- Row reordering has its own [page](reordering.md).
- Icon names depend on the Shared `Icon` value and `ux-icons`.
