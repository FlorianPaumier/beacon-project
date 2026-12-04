# Resource authorization

Context: Resource · Phase: 4 · Status: planned

## Filament concept

Each resource operation asks a permission rule for the model, for the whole resource or for one record. Pages, actions, navigation and relation screens follow the answer. Source: `panels/resource-authorization.md`.

## Laravel mechanics

Model policies with methods such as `viewAny`, `update` or `deleteAny`. A missing policy or method allows the operation unless strict mode is on. Bulk operations check only the `*Any` method unless per-record checks are requested. Inline editable columns do not consult policies.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | Shared's `RecordAbility` | The abilities checked on resources, see [security](../shared/security.md) |
| Domain | `ResourceSubject` | Resource key, entity class, optional record |
| Application | `Authorizer` (Shared port) | Single entry point |
| Application | `AuthorizeResource` | Used by every use case |
| Infrastructure | none | Shared's adapter calls Symfony's checker |
| UI | `Security/ResourceVoter` (abstract) | Base class the host extends |

The voter sits in UI because it extends a Symfony class and Domain stays pure.

## Usage

```php
final class CustomerVoter extends ResourceVoter
{
    protected function entityClass(): string
    {
        return Customer::class;
    }

    protected function can(RecordAbility $ability, ?object $record, UserInterface $user): bool
    {
        return match ($ability) {
            RecordAbility::ViewAny, RecordAbility::Create => $this->isStaff($user),
            RecordAbility::View, RecordAbility::Update => $this->isStaff($user) && $record?->getTeam() === $user->getTeam(),
            default => false,
        };
    }
}
```

```twig
{% if beacon_can('update', resource, record) %}
    <twig:Beacon:Action:Trigger name="edit" />
{% endif %}
```

`beacon_can()` will map the name to a `RecordAbility` case and throw on an unknown one.

## Checks

| Moment | Ability |
|---|---|
| Menu entry, list page | `ViewAny` |
| View, edit, create pages | `View`, `Update`, `Create` with the record |
| Single delete, replicate, toggle, inline edit | The matching ability on that record |
| Bulk action | The bulk ability, then the record ability on each selected record |
| Export | `ViewAny` and `Export`, then the scope; `View` on each record |
| Column or field marked with a permission | Checked on the server for display and for writes |

## Rules

- No voter granting means denied.
- Every server action checks again, on a record reloaded through the [scoped query](record-access.md).
- Hiding or disabling a control is cosmetic.
- Custom actions on a resource must declare an ability; one without it will be refused (proposed).
- A permission option that is declared must be enforced; Beacon will not offer one that nothing reads.
- Decisions go through Symfony's checker, so the role hierarchy applies.
- Skipping authorization for a resource requires an explicit voter, not a flag.

## Differences and gaps

- Per-record bulk checks are the default here and cost more. Large selections will need chunking or a documented opt-out per action.
- Response messages explaining a denial are not designed.
- Nested resources will require access to every ancestor.
- Field-level permissions need support from Form, Table and Infolist definitions through Shared types.
