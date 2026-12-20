# Visibility and disabling

Context: Schema · Phase: 1 · Status: built in 0.3

## Filament concept
Components and schemas can be hidden or disabled by condition, by operation, or by a browser-side expression. This also controls what is validated and submitted. Sources: `forms/visibility-and-conditions.md`.

## Laravel mechanics
Closures read state with `$get`. Hidden components keep an empty wrapper for Livewire DOM diffing. `visibleJs` and `hiddenJs` are Alpine expressions inside a disabled `fieldset`. Visibility results are cached during a render pass.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `Visibility` | Hidden and visible conditions, operation filters |
| Domain | `Disablement` | Disabled condition and operation filters |
| Domain | `ClientCondition` | Declarative rule: path, comparison, literal value |
| Application | `ResolveVisibility` | Evaluates once per pass, combining parents |
| UI | `Builder\Component::hidden()`, `visible()`, `disabled()` | Declaration |
| UI | Stimulus `bk-condition` controller | Applies a `ClientCondition` without a round trip |

### Rules
- Hidden wins: a component is hidden if `hidden` is true or `visible` is false.
- A hidden or disabled parent will make all descendants hidden or disabled.
- `hiddenOn()` and `visibleOn()` will match the schema's `Operation`.
- `whenTruthy()` will require every listed path to be truthy; `whenFalsy()` every path to be falsy.
- `hiddenWhenAllChildComponentsHidden()` will be available on layouts.
- Hidden components will not be compiled into the form, so they cannot be submitted, unless `dehydratedWhenHidden()`.
- Disabled fields will compile as disabled form children, which ignore submitted values.

## Usage
```php
TextInput::make('company')->visibleOn(Operation::create());
Section::make('Advanced')->hidden(fn (StateReader $state): bool => ! $state->boolean('advanced'));
TextInput::make('vat')->whenTruthy('is_company');
TextInput::make('code')->disabledOn(Operation::edit());

// browser only, no server round trip
TextInput::make('other')->visibleInBrowserWhen('type', equals: 'other');
```

```twig
<fieldset class="bk-conditional"
          data-controller="bk-condition"
          data-bk-condition-rule-value="{{ component.clientRule|json_encode }}">
    {% block content %}{% endblock %}
</fieldset>
```

## Differences and gaps
- `visibleJs()` and `hiddenJs()` strings are dropped. `ClientCondition` supports a fixed set of comparisons (equals, in, truthy, falsy). The method name above is a proposal.
- A `ClientCondition` is cosmetic. It will not remove the field from validation or submission; add a server condition when that matters.
- Restricting by page class (`hiddenOn(SomeComponent::class)`) is dropped. Schema cannot know page classes; use an operation or a closure.
- Hiding and disabling are not authorization. Sensitive changes will need an `Authorizer` check in the use case.
- Submitted data for disabled or hidden fields must be proven ignored by tests, including after a visibility change within one session (unverified).
- A hidden field's old value stays in LiveComponent state, but the browser cannot change it (`AcceptState` puts back the baseline value of a hidden component). Clearing it when the field becomes hidden is not built: it needs an update hook, so it belongs to phase 2 with [reactivity](reactivity.md) (`afterStateUpdated`).
- Built in 0.3: `Visibility` stores `hidden`, `visible`, `hiddenOn`, `visibleOn`, `whenTruthy`, `whenFalsy`, `hiddenWhenAllChildrenHidden` and an optional `ClientCondition`; `Disablement` stores `disabled` and `disabledOn`, and a definition opts in by implementing `Disableable` (layouts do: Group, Section, Grid, Flex, Fieldset, FusedGroup; a custom `Builder\Component` has `disabled()` too, its definition implements the interface). `Operation` is `create`, `edit`, `view` or a lowercase custom name, read from the `EvaluationContext` by type. Builders: `hidden()`, `visible()`, `hiddenOn()`, `visibleOn()`, `whenTruthy()`, `whenFalsy()`, `visibleInBrowserWhen()` (exactly one of `equals` or `in`), `visibleInBrowserWhenTruthy()`, `visibleInBrowserWhenFalsy()`, `hiddenWhenAllChildComponentsHidden()`, `disabled()`, `disabledOn()`. `ResolveVisibility` decides from the context's `Operation` and `StateReader`; `resolve()` walks a schema once, returns a `VisibilityPass` by absolute path, combines parents (a hidden parent hides its descendants without evaluating them, a disabled parent disables them) and runs each closure at most once; children take their paths from `ComponentPath::base()` (the `KeyInheritance` rule of `ComponentWalker`), and asking a pass about a path it does not know throws `OutOfBoundsException`. `isHiddenWithin()` and `isDisabledWithin()` apply the same rules to one component and its ancestors; `isDisabled()` reads `Disablement` and, for a `HoldsState` component, its `StatePolicy` disabled flag. `AcceptState`, `DehydrateState` (through its closures) and `SchemaHost` (`submittedState()`, `locateComponent()`) all decide with them, so a value under a disabled container is put back and left out of the submitted data, and a hidden subtree is never evaluated. Renderers go through `ComponentRendering::isHidden()`: hidden if `hidden` is true or `visible` is false, or an operation or state rule hides it, or the layout asks to hide without visible children and has none (no child at all counts); a hidden component renders nothing and its children are never evaluated. A child that is disabled or has a browser rule is wrapped in `<fieldset class="bk-conditional" disabled data-controller="bk-condition" ...>`; the rule travels as a JSON Stimulus value, escaped by Twig, its path resolved on the server to the absolute state path (without the leading `/`) against the container the component sits in, and the native `disabled` fieldset disables every control inside, nested parents included. Only children rendered by a parent or a `Schema` are wrapped, not a definition handed to `bk_render()` alone.
- Rules of thumb that tests pin down: a `visibleOn` filter hides the component when the context has no `Operation`; `hiddenOn` and `disabledOn` do nothing without one; a state condition without a `StateReader` in the context throws `LogicException`; a closure for `hidden`, `visible` or `disabled` must return a bool. Truthiness is PHP's: `"0"`, `""`, `[]` and `null` are falsy.
- Server stays authoritative: a `ClientCondition` never reaches `ResolveVisibility`. A field it hides on screen stays in the page, in validation and in `DehydrateState` output (tested); a field hidden by a server condition is dropped when the caller passes `VisibilityPass::isHidden()` to `DehydrateState`. The browser cannot grant what the server refuses.
- Also built: `dehydratedWhenHidden()` on every builder that holds state (`HasState`, which Form fields use; layouts hold no value), and disabling of `Tabs` (everything inside) and `Tab` (its panel: the tab button stays selectable so a user can still read it; controls inside get `disabled`). Security: a hidden component is locked by `AcceptState` (its value is put back from the baseline, the hidden check runs first so nothing under a hidden component is evaluated), and `DehydrateState` keeps a hidden `dehydratedWhenHidden` value only when the component is not disabled (the `isDisabled` closure, else the policy's flag), so a forged value cannot reach the output. Not built: compiling disabled fields into Form types (Form, phase 2) and clearing a hidden field's old value (phase 2, see above). The controller looks only inside its `.bk-schema` (it does nothing outside one) for a control with that exact `data-bk-state-path` or `name`. `hiddenWhenAllChildComponentsHidden()` is on every builder that hides, but is meant for layouts. Without its `isDisabled` closure, `DehydrateState` reads only the component's own `StatePolicy` disabled flag; the host (`SchemaHost`) always passes one that reads the ancestors too.
