# Tenancy

Context: Auth · Phase: deferred · Status: deferred

## Filament concept

Users belong to several tenants and switch between them. The tenant appears in the URL or domain, resources are scoped to it, new records are linked to it, and tenant registration, profile and billing pages exist. Source: `panels/tenancy.md`.

## Laravel mechanics

User and model contracts, a tenant route group with an identifying middleware, Eloquent global scopes added at runtime, model observers for association, persistent Livewire middleware and billing providers. Some Livewire-restored models escape the scope.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `TenantId`, `TenancySettings` | Identifier; slug field, route prefix, switcher |
| Application | `TenantContext` (proposed Shared port) | Current tenant, read by any context |
| Application | `TenantDirectory` (proposed port) | A user's tenants and default |
| Application | `Authorizer` | `TenantAbility::Access` |
| Infrastructure | `TenantRequestSubscriber` | Resolves and authorizes the tenant per request |
| Infrastructure | `DoctrineTenantFilter` | SQL filter for tenant-owned entities |
| UI | `Live/TenantSwitcher`, `Page/RegisterTenantPage`, `Page/TenantProfilePage` | Screens |

Auth cannot reference Resource, and Resource cannot reference Auth. Both will meet on `TenantContext` in Shared: Resource applies it inside `RecordStore` and associates new records.

## Usage

```php
Auth::make('admin')->tenancy(
    Tenancy::make(Team::class)->slug('slug')->routePrefix('team')->profile(TeamProfilePage::class),
);
```

```php
final class TeamVoter extends TenantAccessVoter
{
    protected function canAccess(object $tenant, UserInterface $user): bool
    {
        return $tenant->hasMember($user);
    }
}
```

```twig
<twig:Beacon:Auth:TenantSwitcher />
```

## Rules

- A missing or forbidden tenant answers 404.
- Membership is checked on every request, live ones included; the tenant is never a writable live prop.
- A live state created under one tenant or panel is rejected under another.
- Reads, writes, uniqueness checks, option lists, uploads, exports and search are all tenant-limited.
- New records get the tenant from the server.
- Missing tenant context means no rows, not all rows.
- Messages carry the tenant identifier and set the context in the handler.
- Creating a tenant requires its own ability.

## Differences and gaps

- Doctrine SQL filters do not cover native queries, and already-managed entities can bypass them. Isolation tests are required.
- Automatic association for many-to-many relations is not designed.
- Tenant domains need host and cookie configuration; deferred within this feature.
- Billing and subscription gates are dropped.
- The tenant menu needs a Panel extension point for chrome, not yet named.
- Route changes for a tenant prefix affect every context's URL generation, so the panel route names should allow a tenant parameter from the start.
