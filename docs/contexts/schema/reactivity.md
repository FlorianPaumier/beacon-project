# Reactivity

Context: Schema · Phase: 2 · Status: spike

## Filament concept
A component can send its value to the server on change, blur or after a delay, run a hook, and refresh part of the page. Some effects can run in the browser only. Sources: `forms/reactivity-and-live.md`, `forms/schemas-livewire-integration.md`.

## Laravel mechanics
`live()` becomes `wire:model.live`, `.blur` or `.debounce`. Livewire property hooks call `afterStateUpdated`. Partial rendering and `wire:poll` refresh single components. `*Js` methods are evaluated with `eval` in Alpine.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `UpdateMode` | `deferred`, `change`, `blur`, with optional debounce in milliseconds |
| Domain | `UpdateHooks` | Ordered closures attached to a component |
| Application | `RunUpdateHooks` | Finds the changed path, runs its hooks, then ancestors' |
| UI | `Builder\Component::live()`, `afterStateUpdated()` | Declaration |
| UI | `SchemaHost` | Receives the LiveProp update and calls the use case |
| UI | Twig theme | Emits `data-model` with the chosen modifiers |

### Rules
- The default will be deferred: values travel with the next action.
- `live()` on a layout or schema will apply to descendants unless one overrides it.
- A field read by another field's closure will need to be live for the dependent field to update before submit.
- Hooks will run once per changed path per request, receive the previous value as `$old`, and bubble to parent components (so a repeater sees changes in its rows).
- After hooks run, the tree will be rebuilt so closures see new values.
- Schema methods will therefore need to be cheap and free of side effects.

### Dependent fields
The compiled Symfony Form will be rebuilt from current state on each render and submit, using form events. A child value that is no longer valid will be cleared by the parent's hook. This is a Phase 0 spike item: the dependent value must survive a failed submit.

### Polling
A schema may declare an interval; the root LiveComponent will poll. Mercure push is optional through the `RealtimePublisher` port.

## Usage
```php
Select::make('type')
    ->options(['post' => 'Post', 'page' => 'Page'])
    ->live()
    ->afterStateUpdated(fn (StateWriter $state) => $state->set('subtype', null));

TextInput::make('title')->live(onBlur: true);
TextInput::make('search')->live(debounce: 500);
```

```twig
<input data-model="on(change)|{{ modelName }}">
<input data-model="debounce(500)|{{ modelName }}">
```
The `data-model` modifier syntax must be checked against the installed LiveComponent version (unverified).

## Differences and gaps
- Partial rendering options (render one component, skip render) are dropped. The whole root component will re-render. Measure payload and latency in the spike.
- Per-component polling is dropped; polling is per root component.
- `afterStateUpdatedJs()` and JavaScript content expressions are dropped: Beacon will not evaluate strings in the browser. Use a small Stimulus controller, or the declarative conditions in [visibility](visibility.md).
- Calling arbitrary component methods from the browser is dropped. Interactive behaviour will be a named `LiveAction`.
- Every `LiveAction` is a public endpoint. It will locate the target in the rebuilt tree, refuse hidden or disabled targets, and check permission through `Authorizer`.
- Deprecated aliases (`reactive()`, `lazy()`) will not exist.
