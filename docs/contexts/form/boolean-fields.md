# Boolean fields

Context: Form · Phase: 2 · Status: planned

## Filament concept
A checkbox and a switch for true or false values, with acceptance rules, inline labels and, for the switch, colors and icons. Sources: `forms/checkbox-toggle.md`.

## Laravel mechanics
A boolean state cast and the `boolean`, `accepted` and `declined` rules. The switch is a Blade component with Alpine state entangled with Livewire.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `CheckboxDefinition` | Acceptance flags, inline label |
| Domain | `ToggleDefinition` | Adds on and off color and icon |
| Shared Domain | `Color`, `Icon` | Visuals |
| UI | `Builder\Checkbox`, `Builder\Toggle` | Fluent builders |
| UI | `FormType\BooleanCompiler` | `CheckboxType`; `IsTrue` or `IsFalse` |
| UI | Form theme block `bk_toggle` | Native checkbox styled as a switch |

### Rules
- The default value will be `false`.
- Both are inline by default; `inline(false)` stacks the label above.
- `required()` and `accepted()` will both mean the box must be ticked. `declined()` requires it unticked.
- A tri-state answer needs an [option field](option-fields.md) with explicit yes and no labels.
- "Only one row may be selected" inside a repeater uses `distinct()`; see [repeater](repeater.md).

## Usage
```php
Checkbox::make('terms')->label('I accept the terms')->accepted();

Toggle::make('is_active')
    ->default(true)
    ->onColor(Color::success())
    ->offColor(Color::danger())
    ->live();
```

```twig
<label class="bk-toggle">
    <input type="checkbox" role="switch" class="bk-toggle-input"
           {{ block('widget_attributes') }}{% if checked %} checked{% endif %}>
    <span class="bk-toggle-track" aria-hidden="true"></span>
</label>
```
The `Color` factory names are proposals.

## Differences and gaps
- The switch will work without a Stimulus controller, using a native checkbox.
- An unchecked box sends nothing; Symfony's checkbox type treats that as false. Behaviour through LiveComponent state is unverified and needs a test.
- A disabled toggle ignores submitted values.
- Toggle columns that save directly from a list belong to Table and need their own permission check.
- Forced single selection (`fixIndistinctState()`) is covered with the repeater.
