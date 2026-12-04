# Authentication and panel access

Context: Auth · Phase: 5 · Status: planned

## Filament concept

Each panel can offer login and logout, use its own guard, and decide which users may enter. Pages and responses can be replaced. Source: `panels/authentication.md`.

## Laravel mechanics

Livewire login page with its own rate limiting and timing equalisation, a panel guard and password broker, middleware that calls `canAccessPanel()` on the user model, response contracts bound in the container, and Laravel auth events.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `AuthSettings` | Per `PanelId`: firewall name, enabled features, home target |
| Domain | `PanelAbility` | `Access` |
| Application | `ResolveLoginRedirect` | Target page after login |
| Infrastructure | `PanelAccessSubscriber` | Checks `Access` on every panel request |
| Infrastructure | `LoginSuccessRedirector` | Success handler for `form_login` |
| UI | `Controller/LoginController`, `Form/LoginType` | Renders the form on the simple layout |
| UI | `Security/PanelAccessVoter` (abstract) | Host extends it |
| UI | `Builder/Auth` | Per-panel settings |

Authentication itself is Symfony's `form_login`, `logout` and `login_throttling` (needs `symfony/rate-limiter`). The login form is a normal POST, not a live component.

## Usage

```php
Auth::make('admin')->firewall('admin')->login()->revealablePassword(false);
```

```yaml
security:
    firewalls:
        admin:
            pattern: ^/admin
            form_login:
                login_path: beacon_admin_auth_login
                check_path: beacon_admin_auth_login
                enable_csrf: true
            logout:
                path: beacon_admin_auth_logout
                enable_csrf: true
            login_throttling:
                max_attempts: 5
    access_control:
        - { path: ^/admin/login$, roles: PUBLIC_ACCESS }
        - { path: ^/admin, roles: ROLE_ADMIN }
```

```twig
{% extends '@BeaconAdmin/panel/simple.html.twig' %}
```

Whether `form_login` accepts route names for these keys together with loader-defined routes is expected but unverified.

## Rules

- The host writes the firewall. Beacon ships a recipe and a check, and never injects configuration.
- Login and logout paths follow the panel path. Nothing assumes `/admin`.
- The default post-login target is the panel home from definitions; a saved target path is honoured only for local URLs.
- Panel access is a voter decision, denied by default, in every environment. There is no "allow in development" shortcut.
- A user who may not enter the panel should get the same failure as a bad password, through a `UserCheckerInterface` or an authentication event. The exact hook is unverified.
- Logout is POST with CSRF.
- The session identifier is renewed at login (Symfony's session fixation protection).

## Differences and gaps

- Response contracts become authentication success and failure handlers and events.
- Login by username is user provider configuration.
- Timing equalisation to hide account existence is not guaranteed by Symfony defaults; to be measured.
- Other authentication methods (single sign-on, login link) are configured in Symfony and work if the access check passes.
- MFA is [deferred](multi-factor.md); other entry points must be protected by the host.
