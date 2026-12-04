# User menu

Context: Panel · Phase: 4 · Status: planned

## Filament concept

An avatar dropdown with a profile entry, custom entries in groups, the theme switcher and logout. Source: `panels/user-menu.md`.

## Laravel mechanics

Items are action objects registered on the panel, with reserved keys for profile and logout. Livewire topbar and sidebar components host them so that action handlers work. Avatar and display name come from interfaces on the user model, with a remote avatar service as fallback.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `UserMenuEntry` | Key, label, icon, sort, group, target or action key, method, ability |
| Domain | `UserIdentity` | Display name and avatar URL |
| Application | `UserMenuContributor` (proposed port) | Auth adds profile and logout entries |
| Application | `BuildUserMenu` | Merges, authorizes, sorts and groups |
| Application | `AvatarProvider` (proposed port) | Avatar URL for a user |
| Infrastructure | `InitialsAvatarProvider` | Local SVG from initials, no external call |
| UI | `Builder/UserMenuItem` | `make()` and `toDefinition()` |
| UI | `Twig/UserMenu` | Dropdown rendered in topbar or sidebar |

## Usage

```php
Panel::make('admin')
    ->userMenuPosition(UserMenuPosition::Sidebar)
    ->userMenuItems([
        UserMenuItem::make('settings')
            ->label('Settings')
            ->page(SettingsPage::class)
            ->icon('lucide:cog'),
        UserMenuItem::make('stop_impersonating')
            ->label('Stop impersonating')
            ->route('app_impersonate_exit')
            ->post()
            ->sort(10),
    ]);
```

```twig
<twig:Beacon:Panel:UserMenu :menu="shell.userMenu" />
```

## Behaviour

- Entries with a negative sort appear above the theme switcher, others below.
- Reusing a key replaces that entry; this is how a host relabels or hides profile and logout.
- Without a contributed profile entry, the menu shows a plain header with the user's name.
- Display name comes from an optional interface on the host's user class, otherwise `getUserIdentifier()`.
- Logout is a POST form with a CSRF token. The URL comes from the firewall's logout configuration, not from a hardcoded path.

## Security

- Entries pass through `Authorizer` in `BuildUserMenu`, like [navigation](navigation.md).
- An entry that runs an action will use the Action pipeline, which checks permission again on execution.
- State-changing links must use POST with CSRF.
- Avatar URLs supplied by users must pass a scheme allow-list.

## Differences and gaps

- There is one entry builder. The legacy second builder of Filament is not ported.
- Sending the user's name to a third-party avatar service is dropped by default. A host may supply its own `AvatarProvider`.
- Entries that open a modal need a live component to host the action. This depends on the modal action spike.
- Tenant switching has its own menu; see [tenancy](../auth/tenancy.md).
- How to obtain the logout URL inside a Twig component (Symfony's `logout_path()` or `logout_url()`) is expected to work but unverified with a custom firewall name.
