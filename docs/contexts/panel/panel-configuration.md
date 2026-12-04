# Panel configuration

Context: Panel · Phase: 4 · Status: planned

## Filament concept

A panel is the root object of an admin UI: identifier, URL path, registered components, branding, layout and features. A facade gives access to the current panel. Sources: `panels/panel-configuration.md`, `panels/facade-and-manager.md`, `panels/README.md`.

## Laravel mechanics

A service provider subclass configures a fluent `Panel`. A registry stores panels, a scoped `FilamentManager` (facade `Filament`) holds the current panel and tenant, and a middleware boots the panel per request. Discovery scans directories and can be cached.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `PanelId`, `PanelDefinition` | Immutable identifier, path, branding, layout and feature flags |
| Domain | `LayoutOptions`, `FeatureOptions` | Sidebar, topbar, content width, breadcrumbs, search |
| Application | `PanelRegistry` | Holds definitions; resolves by identifier; rejects duplicates |
| Application | `PanelContext` | Current panel of the request or job, passed explicitly |
| Infrastructure | `RequestPanelResolver` | Reads the panel identifier from a route attribute |
| UI | `Builder/Panel` | `make()` and `toDefinition()` |
| UI | `AbstractPanelConfigurator` | Class the host extends; autoconfigured as a tagged service |

Facade methods will become injected services. Nothing will offer a global static accessor.

Resources are not listed on the panel. They are tagged services that declare which panel they belong to, and Resource finds them. This keeps Panel unaware of Resource. Pages and widgets will be registered the same way, with an optional explicit list.

Component discovery will use Symfony autoconfiguration, resolved when the container compiles. No separate component cache or cache command is needed.

## Usage

```php
use Devgeek\BeaconAdmin\Panel\UI\AbstractPanelConfigurator;
use Devgeek\BeaconAdmin\Panel\UI\Builder\Panel;

final class AdminPanel extends AbstractPanelConfigurator
{
    public function configure(): Panel
    {
        return Panel::make('admin')
            ->path('/admin')
            ->brandName('Acme Admin')
            ->navigationGroups(['Shop', 'Settings'])
            ->collapsibleSidebar()
            ->breadcrumbs()
            ->globalSearch();
    }
}
```

```twig
<twig:Beacon:Panel:Layout>
    {% block content %}{% endblock %}
</twig:Beacon:Panel:Layout>
```

## Settings and where they go

| Filament setting group | Beacon home |
|---|---|
| Identifier, path, host constraint | `PanelDefinition`; see [routing](routing-and-security.md) |
| Brand, colours, fonts, dark mode | [Theming](theming.md) |
| Navigation, sidebar, topbar | [Navigation](navigation.md), [shell](shell.md) |
| Login, registration, profile, MFA, tenancy | [Auth](../auth/index.md), configured there |
| Middleware, guard | Symfony firewall and event subscribers, in the host application |
| Redirect after create or save | Resource configuration; see [resource pages](../resource/pages.md) |
| Database transactions | Resource save pipeline, on by default |
| Error notifications, unsaved-changes alert | [Shell](shell.md) |

## Differences and gaps

- Authentication options will not live on the panel, because Panel may not depend on Auth. Auth will keep its own per-panel configuration keyed by `PanelId`.
- Multiple panels are deferred. Definitions, route names and the registry will carry a `PanelId` from the start so that adding a second panel needs no rename.
- There will be no "default panel" fallback. Code outside a request (console, messages) will pass a `PanelId`.
- Settings that accept closures will be resolved by `ValueEvaluator` on each request. The route path will be a literal, because routes are compiled and cached.
- Strict authorization is not an option: Beacon will deny when no voter grants access.
- The current panel in a Messenger handler must travel inside the message. This will be tested with the first queued feature.
