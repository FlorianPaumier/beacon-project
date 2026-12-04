# Multi-factor authentication

Context: Auth · Phase: deferred · Status: deferred

## Filament concept

A second factor at login through an authenticator app with recovery codes or an emailed code, managed on the profile page, optionally required. Custom providers are possible. Source: `panels/multi-factor-auth.md`.

## Laravel mechanics

Provider objects registered on the panel, a challenge step inside the Livewire login page, encrypted columns on the user model, cache locks against replay, modal setup actions and a middleware that forces setup.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `MultiFactorPolicy`, `RecoveryCode` | Optional or required; single-use codes |
| Application | `MultiFactorProvider` (proposed port) | Identifier, enabled check, challenge, verify |
| Application | `EnableFactor`, `DisableFactor`, `RegenerateRecoveryCodes` | Management use cases |
| Infrastructure | `SchebTotpProvider`, `SchebEmailProvider` | Adapters over `scheb/2fa-bundle` |
| Infrastructure | `EnforceEnrolmentSubscriber` | Redirects users who must enrol |
| UI | `Page/SetUpMultiFactorPage`, profile section, challenge template | Screens |

The challenge itself will be handled by the 2FA bundle in the firewall, not rebuilt by Beacon. `endroid/qr-code` renders the enrolment code.

## Usage

```php
Auth::make('admin')->login()->profile()->multiFactor(required: true);
```

```yaml
security:
    firewalls:
        admin:
            two_factor:
                auth_form_path: 2fa_login
                check_path: 2fa_login_check
```

```twig
{% extends '@BeaconAdmin/panel/simple.html.twig' %}
```

Bundle configuration keys, the extra packages needed for email codes and backup codes, and how to place its routes under the panel path are all unverified.

## Requirements to meet

- No access to any panel route while the second factor is pending.
- A user who fails the panel access check is never shown the challenge.
- Secrets encrypted at rest; recovery codes stored hashed, consumed once, under a database lock.
- A one-time code cannot be replayed; the accepted time step is recorded in a shared store.
- Emailed codes are hashed, expire, are single use and bound to the session.
- Separate rate limits for challenge attempts, code sending and setup.
- Enabling, disabling and regenerating require the password or a current code.
- Secrets in transit during setup are never writable client state.
- Required enrolment is enforced on live requests too.

## Differences and gaps

- Filament's provider contract returns form components; Beacon's will describe a challenge and leave rendering to the UI layer.
- A very wide time window is not copied; the default tolerance will be small.
- Challenging again before a sensitive action, outside login, is not designed.
- API and other entry points remain the host's job.
- Adding the setup actions in modals depends on the modal action spike.
