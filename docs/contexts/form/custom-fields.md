# Custom fields

Context: Form · Phase: 2 · Status: planned

## Filament concept
Users add their own inputs through a field subclass, a quick view-based field, or an embedded interactive component. Sources: `forms/custom-components.md`, `forms/hidden-and-misc-fields.md`.

## Laravel mechanics
A field subclass sets a Blade view and binds it with `wire:model` or entangled Alpine state. `ViewField` only needs a view. `LivewireField` nests a component bound to the field's state.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `FieldDefinition` | Contract the custom definition implements |
| Domain | `FieldCommon` | Name, state path, label, `RuleSet`, presentation; composed into every field definition |
| Domain | `ViewFieldDefinition` | Template, data, value type |
| UI | `Builder\Field` | Base class to subclass |
| UI | `Builder\ViewField` | Quick custom template |
| UI | `FormType\FieldCompiler` | Implement and tag it to map the field to a form type |
| UI | Form theme block or Twig template | Rendering |

### A custom field needs
1. A `final readonly` definition holding a `FieldCommon`.
2. A builder with `make()` and `toDefinition()`.
3. A `FieldCompiler` choosing the Symfony form type, constraints and transformers.
4. A theme block that renders inside the shared wrapper.
5. Tests.

An existing Symfony form type can be reused by returning it from the compiler. `ViewField` will compile to a text-valued type unless told otherwise.

## Usage
```php
use Devgeek\BeaconAdmin\Form\UI\Builder\Field;

class Rating extends Field
{
    private int $max = 5;

    public function max(int $max): static
    {
        $this->max = $max;

        return $this;
    }

    public function toDefinition(): RatingDefinition
    {
        // Base method: carries name, label and rules.
        return new RatingDefinition($this->buildCommon(), $this->max);
    }
}

ViewField::make('rating')->template('form/rating.html.twig')->data(['max' => 5]);
```

```twig
<div class="bk-rating">
    {% for score in 1..max %}
        <label><input type="radio" name="{{ full_name }}" value="{{ score }}"
                      data-model="{{ full_name }}"{% if value == score %} checked{% endif %}> {{ score }}</label>
    {% endfor %}
</div>
```
The model binding attribute for nested form names is unverified.

## Differences and gaps
- A custom template will never replace validation: the compiler must declare constraints.
- Third-party form types stay available only through a compiler, keeping one form system.
- A field embedding a nested LiveComponent is deferred. Two-way binding between parent and child state is unverified, and the child would need its own authorization.
- Field actions will be Action components in slots, so no special contract for exposing state is planned.
- Custom browser behaviour is a Stimulus controller in TypeScript.
- Schema-only components are covered in [Schema custom components](../schema/custom-components.md).
