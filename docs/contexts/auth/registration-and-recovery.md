# Registration and account recovery

Context: Auth · Phase: 5 · Status: planned

## Filament concept

Optional sign-up, password reset request and reset, email verification, and verification of an email change with a way to block it. Source: `panels/authentication.md`.

## Laravel mechanics

Livewire pages with rate limits, the password broker, signed routes, queued notifications that refuse delivery if the recipient changed, a verified-email middleware and registration events.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `RegistrationData`, `EmailAddress` | Validated input |
| Application | `RegisterAccount`, `RequestPasswordReset`, `ResetPassword`, `VerifyEmail` | Use cases |
| Application | `AccountStore`, `AccountMailer`, `PasswordResetTokens`, `EmailVerifier` (proposed ports) | Boundaries |
| Application | `Event/AccountRegistered`, `Event/EmailChanged` | Extension points |
| Infrastructure | `ResetPasswordBundleTokens` | `symfonycasts/reset-password-bundle` |
| Infrastructure | `VerifyEmailBundleVerifier` | `symfonycasts/verify-email-bundle` |
| Infrastructure | `MailerAccountMailer` | Symfony Mailer, optionally through Messenger |
| UI | `Controller/RegisterController`, `PasswordResetController`, `EmailVerificationController` | Screens and links |
| UI | `Form/RegistrationType`, `ResetPasswordType` | Overridable forms |

All three features are off by default. Their packages are optional. Symfony Mailer is not yet in the dependency list.

## Usage

```php
Auth::make('admin')
    ->login()
    ->registration()
    ->passwordReset()
    ->emailVerification(required: true);
```

```twig
<a href="{{ beacon_auth_path('password_reset_request') }}">{{ 'login.forgot'|trans({}, 'beacon_auth') }}</a>
```

## Flows

| Flow | Steps |
|---|---|
| Registration | Rate limit, validate, create inside a transaction, dispatch event, send verification, log in |
| Reset request | Rate limit, create token if the account may use the panel, always answer "sent" |
| Reset | Validate token and password, store the hash, invalidate the token and other sessions |
| Verification | Signed, expiring link; check it matches the current address; mark verified |
| Email change | Keep the old address; link to the new one; notice with a block link to the old one |

## Rules

- Responses, messages and, as far as possible, timing do not reveal whether an account exists.
- Rate limits use `symfony/rate-limiter`, keyed by IP and by address.
- Passwords use `UserPasswordHasherInterface` and Validator password constraints.
- Registration grants no panel access by itself; the access voter still decides.
- Links expire and are single use where the action changes state. A mail scanner following a GET link must not complete a change; confirmation uses a POST.
- Queued mails check that the recipient is still the intended one before sending.
- When verification is required, a subscriber enforces it on every panel request, including live ones.

## Differences and gaps

- Email-change verification is not covered out of the box by the verification bundle; its design is unverified and may arrive later.
- Invalidating other sessions after a reset depends on the user class and user provider comparison; must be tested.
- The host provides the user entity and the `AccountStore` adapter, or uses a Doctrine default (to be decided).
- Bot protection is the host's concern.
