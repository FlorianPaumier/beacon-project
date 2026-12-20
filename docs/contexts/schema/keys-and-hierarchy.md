# Keys and hierarchy

Context: Schema · Phase: 1 · Status: built in 0.3

## Filament concept
Components form a tree of schemas, components and named child schemas. Keys identify components; state paths address data. Sources: `forms/schema-keys-and-hierarchy.md`.

## Laravel mechanics
Keys feed `wire:key`, `wire:partial`, Alpine scopes and Livewire test helpers. Layout keys default to a slug of the heading or label. Relative paths (`../`, leading `/`) are resolved in both PHP and JavaScript.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Shared Domain | `ComponentKey` | Value object for one key |
| Domain | `ComponentPath` | Absolute key: parent keys joined with `.` |
| Domain | `StatePath` | Absolute or relative data address |
| Domain | `ChildSlot` | Name of a child list: `default`, `header`, `footer`, ... |
| Domain | `HeadingLevel` | Semantic heading depth |
| Application | `ComponentLocator` | Find by key, state path or predicate |
| Application | `KeyCollisionGuard` | Throws when two components share an absolute key |
| UI | `Builder\Component::key()` | Sets an explicit key |

### Key rules
- A field's key will default to its state path.
- A layout that will be targeted (component action, wizard, tabs, collapsible section, custom component) will need a stable key. Beacon will derive one from the declared position and type only as a fallback.
- Keys will not be derived from translated labels, so changing the locale or wording cannot change them.
- A key may be declared non-inheritable, so it does not prefix its descendants.
- Duplicate absolute keys will throw at build time.
- Keys and state path segments will accept a strict character allowlist and reject everything else, not strip it.

### Relative resolution
| Input | Result |
|---|---|
| `/data.price` | Absolute |
| `../subtotal` | One container level up per `../` |
| `''` or `.` | The container's own path |
| `price` | `{containerPath}.price` |

### Repeated items
Inside a repeater, the item identifier will be part of both key and state path. It will be a stable string, never the row position, so reordering keeps the same component.

### Headings
A schema will start at level 2 by default. Each section with a heading will push its children one level down; beyond level 6 a paragraph will be used.

## Usage
```php
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;

$schema->headingLevel(3)->components([
    Section::make('Billing')->key('billing')->schema([
        // fields here get keys under the state path
    ]),
]);
```

```twig
<div {{ attributes.defaults({id: component.htmlId, class: 'bk-component'}) }}>
    {% block content %}{% endblock %}
</div>
```

## Differences and gaps
- Keys are mandatory input from the server side. A key sent by the browser will only be used as a lookup in the freshly built tree; an unknown, hidden or disabled target will be refused.
- Component metadata (`meta()`) and extra HTML attributes will be kept as plain arrays.
- Per-component wrapper view overrides will be replaced by Twig template overrides; the mechanism is not designed yet.
- Finding rows by key after reordering is a Phase 0 spike item.
- Built in 0.3: `ComponentPath`, `StatePath`, `ChildSlot` (default, header, footer), `HeadingLevel`, `KeyCollisionGuard` and `ComponentLocator`. `key()` lives on the shared `ComponentBuilder`. The schema root adds no segment to absolute keys. A builder without a key gets `type-position` (such as `section-0`), counted across all slots of its parent. Rendering gives each component the HTML id `bk-` + its absolute key (`ComponentPath::htmlId()`). Also built: non-inheritable keys (a definition implements `KeyInheritance`; `Group::nonInheritableKey()` leaves the group's key out of its descendants' absolute keys, and collisions are still refused) and `ComponentLocator::findWhere()`, which takes a predicate over `PlacedComponent` (definition, absolute key, state path, ancestors). Not built: repeater item keys, which belong to the repeater in Form (phase 2); `ComponentKey` and `ComponentPath` already accept the stable item identifier they will use.
