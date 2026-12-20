# Routing, firewall and deployment security

Context: Panel · Phase: 4 · Status: planned

## Filament concept

Each panel registers its routes under a path with a middleware stack, an authenticated group and optional tenant groups. A deployment checklist and a security model go with it. Sources: `panels/routing-and-middleware.md`, `panels/deployment-and-security.md`.

## Laravel mechanics

A routes file loops over panels and names routes `filament.{panel}.*`. Middleware sets the current panel and authenticates. Later requests go to Livewire, so only persistent middleware runs again. Public component methods are callable from the browser, and some model properties are restored without the original query scope. Deployments publish assets, cache components and may set a release token.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `RouteDefinition`, `RouteName` | Name, path, methods and required ability, derived from definitions |
| Application | `RouteContributor` (proposed port) | Other contexts add routes inside a panel |
| Application | `CheckPanelSecurity` | Lists panel routes that lack protection |
| Infrastructure | `PanelRouteLoader` | Turns definitions into Symfony routes under the panel path |
| Infrastructure | `PanelRequestSubscriber` | Sets the panel context and checks panel access |
| UI | `Command/CheckPanelCommand` | `beacon:panel:check` |

`UrlGenerator` (Shared) will build every URL from a definition.

## Usage

```yaml
# config/routes/beacon.yaml (host application)
beacon_admin:
    resource: .
    type: beacon
```

```yaml
# config/packages/security.yaml (host application, written by the host)
security:
    firewalls:
        admin:
            pattern: ^/admin
    access_control:
        - { path: ^/admin/login$, roles: PUBLIC_ACCESS }
        - { path: ^/admin, roles: ROLE_ADMIN }
```

## Route names

Names will follow `beacon_{panel}_{owner}_{page}`, for example `beacon_admin_customer_edit`. They are computed once, in Domain, from the panel and the page definition. Templates and PHP will ask for "the edit page of this resource" and never append a suffix to the current route name.

## Firewall rules

- The host application owns the firewall. The bundle will ship a documented recipe and will never inject or rewrite firewall configuration.
- Every Beacon route, including login, upload, export download and live component endpoints, will sit under the panel path. No route may hardcode `/admin` or ignore the configured path.
- Live component requests use their own endpoint, which by default lies outside the panel path. Beacon will import it under the panel path so the same firewall applies. Each component declares that route with `#[AsLiveComponent(route: ...)]` ([details](../../architecture/open-questions.md#livecomponent)).
- A firewall alone is not enough. Each controller and `LiveAction` will call `Authorizer` too.
- `beacon:panel:check` will fail when a panel route matches no firewall or is public without being declared public. How to read the firewall map reliably is unverified.

## State and request integrity

- Live props are client-held. Identifiers and the panel identifier will be non-writable props, and records will be reloaded through the scoped query on every request.
- No check may rely on a hook that runs only on the first page load.
- Uploads and other state-changing endpoints need CSRF protection; state changes never use GET. The built-in protection of live component requests is unverified.
- Sensitive entity fields will never become live props. Only fields present in the form are bound.
- Colours, CSS variables and extra HTML attributes are trusted configuration. User values must be validated by the host. User HTML goes through `HtmlSanitizer`; user URLs need a scheme allow-list.

## Deployment

Normal Symfony steps apply: `composer install --no-dev`, migrations, `cache:warmup`, `asset-map:compile`, and workers restarted when Messenger is used. A page left open across an incompatible deploy may send state the new code cannot read; Beacon will then answer with an error that asks for a reload and will run no action.

## Differences and gaps

- There are no panel middleware lists. Use firewalls, event subscribers and attributes.
- A default allow is gone: with no granting voter, access is refused.
- Host constraints and multiple domains are deferred.
- Content Security Policy support through `nelmio/security-bundle` is optional and unverified.
