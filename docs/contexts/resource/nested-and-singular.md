# Nested and singular resources

Context: Resource · Phase: deferred · Status: deferred

## Filament concept

Child resources have their own pages under a parent record's URL. A singular screen manages exactly one record with no list. Source: `panels/nested-and-singular-resources.md`.

## Laravel mechanics

A child names its parent resource, a registration object derives the relationship names and route parameter, records are resolved through the parent relationship, and every ancestor is authorized. Singular screens are custom pages with a form and no automatic policy checks.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `ParentRelation` | Parent resource, association, inverse association, route parameter |
| Domain | `RecordPath` | Ordered ancestor identifiers |
| Application | `ResolveRecordPath` | Loads and authorizes each ancestor, then the child within it |
| Infrastructure | `ResourceRouteLoader` | Nests paths and route names |
| UI | `Builder/Resource::childOf()` | Declaration |
| UI | `Page/SingleRecordPage` | Form page for one record |

## Usage

```php
Resource::make(Lesson::class)
    ->childOf(CourseResource::class, association: 'lessons', inverse: 'course');
```

```php
final class StoreProfilePage extends SingleRecordPage
{
    protected function record(): ?object
    {
        return $this->stores->forCurrentUser();
    }

    protected function ability(): RecordAbility
    {
        return RecordAbility::Update;
    }
}
```

```twig
<twig:Beacon:Panel:Breadcrumbs :items="page.breadcrumbs" />
```

## Rules

- Each ancestor is loaded through its own scope, must belong to its predecessor and must pass the view ability, on every request.
- A child that does not belong to the parent in the URL gives 404.
- A new child is linked to the parent by the server. A parent value submitted by the browser is ignored.
- Parent identifiers are non-writable live props.
- A singular page chooses its record on the server, never from a request parameter, and authorizes reads and writes. Unlike a plain custom page, it will require an ability.
- Nested resources get no top-level menu entry and are left out of global search.

## Navigation after actions

The child index is the parent's relation screen, or the parent's view page. This depends on [relation managers](relation-managers.md), so both ship together.

## Differences and gaps

- Parent route parameters are passed explicitly when generating URLs.
- More than one level of nesting is not designed.
- Automatic inference of association names from class names is replaced by Doctrine metadata, and fails when ambiguous.
- A singular page with create-on-first-save must guard against two concurrent creations, for instance with a unique constraint.
- Until then, a [custom page](../panel/custom-pages.md) with explicit checks covers singular screens.
