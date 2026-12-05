# Auth context

![Illustration for the auth context](../../images/contexts/auth.webp)

## Responsibility

Auth will own login and logout screens, panel access, registration, password reset, email verification, the profile page, multi-factor authentication and tenancy.

Symfony Security does the authentication. Auth supplies screens, use cases and a recipe; the host application owns its firewall, user class and user provider.

## Allowed dependencies

Shared, Schema, Action, Notification, Form, Panel. See [contexts](../../architecture/contexts.md). Auth must not reference Resource, Table or Transfer.

## Ports

| Port | Status | Purpose |
|---|---|---|
| `Authorizer` (Shared) | used | Panel access and tenant decisions |
| `NotificationSender` (Notification) | used | In-app messages |
| `UserMenuContributor` (Panel) | proposed | Profile and logout entries |
| `RouteContributor` (Panel) | proposed | Auth routes inside the panel path |
| `AccountStore` | proposed | Create and update user accounts |
| `AccountMailer` | proposed | Reset, verification and change mails |
| `PasswordResetTokens`, `EmailVerifier` | proposed | Wrap the SymfonyCasts bundles |
| `MultiFactorProvider` | proposed, deferred | A second factor |
| `TenantContext` (Shared) | proposed, deferred | Current tenant for other contexts |

## Pages

| Page | Phase | Status |
|---|---|---|
| [Authentication and panel access](authentication.md) | 5 | planned |
| [Registration and account recovery](registration-and-recovery.md) | 5 | planned |
| [Profile](profile.md) | 5 | planned |
| [Multi-factor authentication](multi-factor.md) | deferred | deferred |
| [Tenancy](tenancy.md) | deferred | deferred |

## Order of work

Auth arrives in Phase 5, after the application shell. Phase 4 panels will be protected by a firewall that the host configures, with its own login page.

## Security rules for every page here

- Every auth route lives under the panel path and is covered by the firewall, with public access declared explicitly.
- Redirect targets after login or logout come from definitions and match what the firewall configures.
- Sensitive operations are rate limited and reveal nothing about whether an account exists.
