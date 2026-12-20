# State

Context: Schema · Phase: 1 · Status: built in 0.3

## Filament concept
A schema stores values by dot path, fills them from defaults or a record, transforms them with casts, validates, then returns the cleaned data. Sources: `forms/state-management.md`.

## Laravel mechanics
State lives in public Livewire properties. `fill()` hydrates, `getState()` validates and dehydrates, state casts convert between wire values and PHP values, and layout components can load and save a singular Eloquent relation. Closures use `Get` and `Set`.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `StatePath` | Address of one value |
| Domain | `StateTree` | Immutable nested values |
| Domain | `StatePolicy` | Flags per component: dehydrated, saved, validated, kept when hidden |
| Domain | `StateReader`, `StateWriter` (interfaces) | What closures use to read and change state |
| Application | `HydrateState` | Defaults or source data, then hooks |
| Application | `DehydrateState` | Drops excluded paths, applies output transforms |
| UI | `Builder\Component::statePath()`, `default()` | Declaration |

State itself will live in a writable `LiveProp` array on the root LiveComponent. Value conversion for fields (dates, numbers, enums, booleans) will be done by Symfony data transformers in Form; Schema will not duplicate it. See [form compile](../form/form-compile.md).

### Order of work
Fill: take source values or defaults, hydrate children depth first, run `afterStateHydrated`, set missing paths to `null`.

Read: Form will validate, then `DehydrateState` will remove non-dehydrated paths, run `dehydrateStateUsing`, and return a new array. If two components share a path, the path stays while one of them is dehydrated.

### Rules
- A layout without a state path will pass its parent's path through; `Group::make()->statePath('address')` will namespace its children.
- A hidden component will be neither validated nor returned, unless `dehydratedWhenHidden()`.
- A disabled component will not be saved. Its submitted value will be ignored.
- `StateReader` will offer typed readers (`string()`, `integer()`, `boolean()`, `date()`, `enum()`, `filled()`, `blank()`) and will reject a value of the wrong shape.
- `StateWriter::set()` will not run the target's update hook unless asked.

## Usage
```php
use Devgeek\BeaconAdmin\Form\UI\Builder\TextInput;
use Devgeek\BeaconAdmin\Schema\Domain\StateReader;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;

Group::make()->statePath('address')->schema([
    TextInput::make('city')
        ->default('Paris')
        ->formatStateUsing(fn (?string $state): string => trim((string) $state))
        ->dehydrated(fn (StateReader $state): bool => $state->boolean('/data.ships')),
]);
```
The sample is written from a page, which may use both contexts; Schema itself will not reference Form.

## Differences and gaps
- Custom casts (`stateCast()`) will become custom data transformers on Form fields. Non-form schemas will use `formatStateUsing()` only.
- Constant (read-only) state for infolists will be a value source passed to the schema, not a writable property.
- Singular relations on layout components will move to Form data mapping with an embedded form type, with Doctrine owning persistence.
- Saving will not happen as a side effect of reading state. The use case that receives the data will persist it explicitly.
- `$old` values will be passed to update hooks only; see [reactivity](reactivity.md).
- An item limit will be checked before building item schemas, to bound work on hostile input.
- State is client data. Anything not declared by the compiled form will be rejected or ignored; the exact behaviour for stale values of hidden fields is unverified.
- Built in 0.3: `StateTree` (immutable nested values by absolute `StatePath`), `StatePolicy` (dehydrated, disabled, validated, kept when hidden), `StateReader` with typed readers (`string()`, `integer()`, `boolean()`, `date()`, `enum()`, `filled()`, `blank()`, which throw `InvalidStateValue` on a wrong shape) and `StateWriter`, both implemented by `Application\StateStore` with relative paths. A definition that owns a value implements `HoldsState` (default, policy, `afterStateHydrated`, `dehydrateStateUsing`). `CollectStateDeclarations` lists the values of a schema, `HydrateState` fills them (source, else default, else `null`; undeclared source keys are dropped; hooks run children first) and `DehydrateState` drops non-dehydrated, disabled and hidden paths, keeps a shared path while one component is kept, and applies the transforms. Also built: the `HasState` builder trait (`statePath()`, `default()`, `afterStateHydrated()`, `dehydrateStateUsing()`, `dehydrated()`, `dehydratedWhenHidden()`; Form field builders use it), `HookInvoker` (hooks, transforms and conditions are called by position unless a host passes its own caller) and `AcceptState`. The root component holds one writable `LiveProp` array, `state`, through the `SchemaHost` trait: `#[PostMount]` fills it from `stateSource()` and the defaults, and `#[PostHydrate]` runs `AcceptState` on every request. `AcceptState` keeps only paths that a component of the rebuilt schema declares (any shape below a declared value is kept), throws `UnknownStatePath` for anything else, which the host turns into a 400, and puts back the value of a disabled component from the baseline (the source and defaults). Hook closures run through `ValueEvaluator` in a host: `StateReader`, `StateWriter`, `Operation` by type, and the value as `$state`. Which template, class or key to use never travels in the state; the other props of a page are not writable. Not built: `afterStateUpdated` (see [reactivity](reactivity.md), phase 2), and clearing the old value of a field that becomes hidden (it stays in `state` and is left out of `submittedState()`; phase 2, with reactivity). Security: `AcceptState` also locks a hidden component (its value is restored from the baseline, hidden checked first so nothing below it is evaluated), and `DehydrateState` never keeps a disabled component, even a hidden one marked `dehydratedWhenHidden`.
