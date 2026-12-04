# Profile

Context: Auth · Phase: 5 · Status: planned

## Filament concept

A page where the signed-in user edits name, email and password, in a simple or full layout, with MFA management when enabled. Source: `panels/authentication.md`.

## Laravel mechanics

A Livewire page with a schema form, rate limiting, a current-password rule, a transaction, hooks, and a session password hash update so the user stays logged in.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `ProfileChange` | Submitted changes and whether they are sensitive |
| Application | `UpdateProfile` | Rate limit, re-check password, persist, send mails |
| Application | `AccountStore` (proposed port) | Persistence |
| Application | `UserMenuContributor` (Panel, proposed) | Profile and logout entries |
| Infrastructure | `DoctrineAccountStore` | Default adapter |
| Infrastructure | `ProfileUserMenuContributor` | Adds the entries |
| UI | `Page/ProfilePage` | Panel page the host may extend |

## Usage

```php
Auth::make('admin')->profile(ProfilePage::class, layout: LayoutKind::Full);
```

```php
final class StaffProfilePage extends ProfilePage
{
    public function schema(): Schema
    {
        return Schema::make()->components([
            $this->nameField(),
            $this->emailField(),
            TextInput::make('phone'),
            $this->newPasswordField(),
            $this->currentPasswordField(),
        ]);
    }
}
```

```twig
<twig:Beacon:Panel:Page :page="page" />
```

Form builder names are placeholders until the Form pages fix them.

## Behaviour

- The edited account is always the authenticated user. No identifier is read from the browser.
- The current password is required when the email or password changes, with Symfony's `UserPassword` constraint, checked on the server.
- The password is hashed only when filled and never sent back to the form.
- Changing the password keeps this session signed in and ends others.
- Changing the email resets verification, or follows the change-verification flow in [recovery](registration-and-recovery.md).
- Only declared fields are written. Roles and permissions are never profile fields.
- Saves are rate limited per user.
- A uniqueness race on email is caught at the database constraint.

## Security

Password fields must not remain in live component state that is sent to the browser. If the compiled form in a live component would keep them, this page will use a classic form post instead. The behaviour is a spike question.

## Differences and gaps

- Lifecycle hooks become overridable methods and events.
- Avatar upload relies on Form uploads and `FileStorage`.
- MFA management appears here once [MFA](multi-factor.md) exists.
- Account deletion is not part of the Filament page and is not planned.
- Keeping the current session while ending others depends on how the user class implements Symfony's user comparison; unverified.
