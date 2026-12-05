# Visibility and disabling

Context: Schema · Phase: 1 · Status: partly built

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
- A hidden field's old value stays in LiveComponent state. Clear it in an update hook if it matters.
- Built in 0.3: `Visibility` stores `hidden` and `visible` as `bool|Closure`, set by `hidden()` and `visible()` on the layout builders. The renderers evaluate them through `ValueScope` (`ComponentRendering::isHidden()`): hidden if `hidden` is true or `visible` is false, and a hidden component renders nothing, its children are never evaluated. The context is the caller's `EvaluationContext`, unchanged. `Disablement`, `ClientCondition`, operation filters, `ResolveVisibility` and inheritance from parents are not built.
