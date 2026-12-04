# Widgets

Context: Widget · Phase: 4 · Status: planned

## Filament concept

A widget is a self-contained block (stats, chart, table or custom view) with sort order, grid span, lazy loading, polling and a visibility check.
Sources: `display/widgets-overview.md`, `display/README.md`.

## Laravel mechanics

Each widget is a Livewire component with static `canView()`, checked on boot and on hydration. Panels discover widget classes. `make()` passes locked public properties. A generator command creates classes and views.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `WidgetDefinition` | Key, sort, span, start, lazy, polling interval, parameters |
| Domain | `WidgetContext` | Values given by the host page |
| Application | `Query\ListVisibleWidgets` | Filter by permission and sort |
| Application | `Authorizer` | The only permission check |
| Infrastructure | `Registry\TaggedWidgetRegistry` | Finds tagged widget services |
| UI | `AbstractWidget` | Base class of host widget services: data, view, permission |
| UI | `Builder\WidgetConfiguration` | Fluent placement of a widget class; `toDefinition()` returns `WidgetDefinition` |
| UI | `Live\WidgetComponent` | Child component for one widget |
| UI | `Twig\WidgetShell` | Grid placement and loading placeholder |

## Usage

```php
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Widget\Domain\WidgetContext;
use Devgeek\BeaconAdmin\Widget\UI\AbstractWidget;

class PostCountWidget extends AbstractWidget
{
    protected string $template = 'admin/widgets/post_count.html.twig';

    public function __construct(private PostRepository $posts) {}

    public function canView(Authorizer $authorizer): bool
    {
        return $authorizer->can(RecordAbility::ViewAny, Post::class);
    }

    protected function data(WidgetContext $context): array
    {
        return ['count' => $this->posts->count([])];
    }
}
```

Placement is configured apart from the service:

```php
WidgetConfiguration::make(PostCountWidget::class)->columnSpan(2)->sort(1);
```

## Options

| Option | Default |
|---|---|
| `sort` | 0 |
| `columnSpan` | 1, or full for stats; per breakpoint allowed |
| `columnStart` | none |
| `lazy` | true |
| `placeholderHeight` | none |
| `pollingInterval` | `null` for custom widgets |

## Differences and gaps

- Widgets are services with constructor injection, never built with `make()`; the builder only describes placement and parameters. `canView()` is not static.
- A widget that fails `canView()` is not listed, and a direct request to it is refused with 403. No data is read before the check, including for placeholders.
- Only the widget key and signed, non-writable parameters survive a request; the server rebuilds the definition.
- Parameters are scalar values or record keys, never serialized entities.
- `canView()` does not authorize records the widget shows.
- Default account and product information widgets are dropped; an account widget may be proposed by Auth or Panel.
- Registration per panel belongs to Panel. Generators (`make:beacon:widget`) belong to Resource.
- Render hooks belong to Panel.
- LiveComponent lazy loading and its security hooks are unverified.
