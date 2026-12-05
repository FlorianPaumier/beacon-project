# Panel context

![Illustration for the panel context](../../images/contexts/panel.webp)

## Responsibility

Panel will own panel configuration, the application shell, navigation, custom pages, global search, render hooks, theme and plugins.

## Allowed dependencies

Shared, Schema, Action, Notification, Form, Widget. See [contexts](../../architecture/contexts.md).

Panel must never reference Resource, Table, Auth or Transfer. Resources reach the menu through `NavigationContributor` and the search box through `GlobalSearchProvider`. Auth adds its own pages and menu entries from outside.

## Ports

| Port | Status | Purpose |
|---|---|---|
| `NavigationContributor` | in [ports](../../architecture/ports.md) | Add menu entries; Resource implements it |
| `GlobalSearchProvider` | in [ports](../../architecture/ports.md) | Return search results |
| `UserMenuContributor` | proposed | Add user menu entries (Auth) |
| `PanelPlugin` | proposed | Extend a panel from a bundle |
| `RenderHookContributor` | proposed | Add fragments at named points |
| `RouteContributor` | proposed | Let other contexts add routes inside a panel |
| `AvatarProvider` | proposed | Build a user's avatar URL |

Panel will also consume `Authorizer`, `UrlGenerator`, `ValueEvaluator`, `HtmlSanitizer` and `RealtimePublisher`. The bell is Notification's inbox component. Panel also implements Widget's `WidgetPageContextProvider`.

## Pages

| Page | Phase | Status |
|---|---|---|
| [Panel configuration](panel-configuration.md) | 4 | planned |
| [Routing, firewall and deployment security](routing-and-security.md) | 4 | planned |
| [Shell and frontend](shell.md) | 4 | planned |
| [Navigation](navigation.md) | 4 | planned |
| [Clusters](clusters.md) | deferred | deferred |
| [User menu](user-menu.md) | 4 | planned |
| [Custom pages](custom-pages.md) | 4 | planned |
| [Global search](global-search.md) | 4 | planned |
| [Theming and branding](theming.md) | 4 | planned |
| [Panel assets](assets.md) | 4 | planned |
| [Render hooks](render-hooks.md) | 4 | planned |
| [Events](events.md) | 4 | planned |
| [Plugins](plugins.md) | 5 | planned |
| [Official plugins](official-plugins.md) | deferred | deferred |
| [Upgrade tooling](upgrade-tooling.md) | deferred | dropped |

Generator commands are described in [Resource makers](../resource/makers.md), because Resource owns the makers.

## Security rules for every page here

- Every route and every `LiveAction` of a panel is behind the host application's firewall and checks permission on the server.
- Hiding an entry never counts as access control.
- Menus, breadcrumbs, search and the user menu are filtered through `Authorizer` in the Application layer, so no template can skip the check.
- Route names come from definitions. No template builds a name from the current route.
