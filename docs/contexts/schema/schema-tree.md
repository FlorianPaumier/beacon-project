# Schema tree

Context: Schema · Phase: 1 · Status: built in 0.3

## Filament concept
A schema holds a tree of components that is rendered, filled, validated and read back as one unit. Forms, infolists, filters and modals are all schemas. Sources: `forms/schemas-overview.md`, `forms/schemas-livewire-integration.md`.

## Laravel mechanics
A Livewire component implements `HasSchemas` and declares each schema as a method. Properties such as `$this->form` are resolved by magic getters. Schemas are cached per request, closures receive `$livewire`, `$model` and `$record`, and Blade renders the tree.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `ComponentDefinition` (interface) | Component contract: key, state path, visibility, child slots. Action and Form definitions will implement it |
| Domain | `SchemaDefinition` | Root: ordered components, columns, state path, operation |
| Domain | `Operation` | `create`, `edit`, `view`, or a custom string value object |
| Application | `BuildSchema` | Compiles builders to a definition for one request |
| Application | `ComponentLocator` | Finds a component by absolute key |
| Application | `ValueEvaluator` (Shared port) | Resolves closures with the evaluation context |
| UI | `Builder\Schema`, `Builder\Component` (abstract) | Fluent `make()` objects |
| UI | `Twig\SchemaComponent` | Walks the tree and renders each node |
| UI | `SchemaHost` (trait) | Used by a root LiveComponent to declare and rebuild its named schemas |

### Lifecycle on each request
1. The root LiveComponent will restore its serializable state.
2. It will call the page's schema methods to get fresh builders.
3. `BuildSchema` will compile them; closures stay unresolved until needed.
4. Visibility and other lazy values will be resolved once per pass and cached for that pass only.
5. A `LiveAction` that targets a component will locate it by key in the rebuilt tree, then check that it is visible, enabled and permitted.

Definitions will never be serialized.

### Evaluation context
Closures will receive parameters by type, then by name: `StateReader`, `StateWriter`, `Operation`, the current record (by its class), the schema definition, and application services. An unresolvable parameter will throw.

## Usage
```php
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;

public function productSchema(Schema $schema): Schema
{
    return $schema
        ->statePath('data')
        ->columns(2)
        ->components([
            Section::make('Details')->schema([
                Text::make(fn (Product $product): string => $product->getSku()),
            ]),
        ]);
}
```

```twig
{# inside the root LiveComponent template #}
<twig:Beacon:Schema :schema="this.schema('product')" />
```
The Twig component name is a proposal.

## Differences and gaps
- Schemas will be declared and located by explicit name. No magic property getters.
- A bare string in a component list will become a `Text`. Raw HTML objects will not be accepted implicitly; use `Html` explicitly.
- Global defaults (`configureUsing()`) are not carried over as static state. A tagged `ComponentConfigurator` service is a possible replacement and is deferred.
- Per-schema date, number and currency format defaults will come from the locale and bundle configuration; per-schema overrides are deferred.
- Lazy-loaded child schemas are deferred. LiveComponent offers deferred rendering for whole components; its use for a subtree is unverified.
- Re-rendering one schema or one component alone is dropped: the root LiveComponent will re-render as a whole.
- Disabling a whole schema will mean no value from it is accepted. Returning an empty state array is not copied.
- Translatable-content drivers are dropped for now.
- Built in 0.3: `ComponentDefinition` (key, state path, visibility, child slots), `SchemaDefinition` (components, heading level, state path), `Builder\Schema` and `ComponentLocator`. Builders share `Shared\UI\Builder\ComponentBuilder` and a `DefinesComponent` interface instead of an abstract `Builder\Component`. `SchemaRenderer` runs `KeyCollisionGuard`, starts at the schema's heading level and renders the components through `bk_render()`, so children may be any definition a renderer supports. Also built: `Operation` (`create`, `edit`, `view` or a custom lowercase name; `Schema::operation()` stores it on `SchemaDefinition`), `BuildSchema` (runs a factory that makes the definition, refuses duplicate keys, returns a `BuiltSchema` with the definition, the `ComponentLocator` and the state declarations) and the `Schema\UI\Live\SchemaHost` trait. A host declares `schemas()` (name to closure that receives a `Schema` builder) and `schemaEvaluator()`, and may override `schemaOperation()` and `stateSource()`. It rebuilds every schema on each request, exposes `schema($name)` and `schemaContext()` to the template (render with `bk_render(this.schema('product'), this.schemaContext())`, so state rules get the `StateReader` and `visibleOn`/`hiddenOn` the `Operation`; without it a state rule throws and `visibleOn` hides), `submittedState()` to its actions and `locateComponent()`, which refuses an unknown key (404) and a component hidden or disabled by itself or an ancestor (403), as decided by `ResolveVisibility`. `Schema::toDefinition()` runs `KeyCollisionGuard` and throws `DuplicateComponentKey` on a shared absolute key. There is no `Schema` Twig component: `bk_render()` and the renderers replace it. Not built (later): caching schemas beyond one request (phase 2, with the LiveComponent spike, because a cached tree holds closures that cannot be serialised).
- Spike: rebuilding the tree and locating a component by key inside a repeater row must be proven (see [ADR 0001](../../architecture/decisions/0001-livecomponent.md)).
