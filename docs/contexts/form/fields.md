# Fields

Context: Form · Phase: 2 · Status: planned

## Filament concept
Every input is a schema component with a name, label, hint, help text, required mark, validation, slots and a shared wrapper. Sources: `forms/form-fields-overview.md`, `forms/hidden-and-misc-fields.md`.

## Laravel mechanics
`Field` extends the schema component, is resolved from the container, binds with `wire:model`, adds Laravel rules, and can load or save an Eloquent relation named like the field. Blade renders the wrapper.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `FieldDefinition` (interface, extends Schema's `ComponentDefinition`) | Exposes `FieldCommon` |
| Domain | `FieldCommon` | Name, state path, label, `RuleSet`, presentation |
| Domain | `FieldPresentation` | Hint, help text, placeholder, affixes, required mark, autofocus |
| Domain | `HiddenDefinition` | Value carried without a visible control |
| Application | `CollectFields` | Lists the fields that take part in this pass |
| UI | `Builder\Field` (abstract) | `make(name)`, shared setters, `toDefinition()` |
| UI | `Builder\Hidden` | Hidden input |
| UI | `FormType\FieldCompiler` (interface) | One compiler per field type |
| UI | Form theme | Wrapper: label, slots, control, errors |

### Shared API
| Method | Effect |
|---|---|
| `label()`, `hiddenLabel()`, `inlineLabel()` | Label; hidden labels stay readable by screen readers |
| `hint()`, `hintIcon()`, `helperText()`, `placeholder()` | Guidance |
| `required()`, `markAsRequired()` | Rule plus mark, or mark only |
| `default()`, `dehydrated()`, `saved()` | See [Schema state](../schema/state.md) |
| `disabled()`, `hidden()`, `live()` | See [visibility](../schema/visibility.md) and [reactivity](../schema/reactivity.md) |
| `prefix()`, `suffix()` | Affixes, with icons |
| `belowContent()`, `afterLabel()` and the other slots | Any schema component, including actions |
| `inputAttributes()`, `wrapperAttributes()` | Extra HTML attributes |

The name will be the default state path and form property path; dots address nested data. `make()` without a name will throw. Without `label()`, the field label will be derived from the name and passed to the Translator. This does not apply to [option labels](option-fields.md).

## Usage
```php
use Devgeek\BeaconAdmin\Form\UI\Builder\TextInput;

TextInput::make('name')
    ->label('Full name')
    ->hint('Legal name')
    ->helperText('Shown on invoices.')
    ->required()
    ->autofocus();
```

```twig
<div class="bk-field">
    {{ form_label(form) }}
    <div class="bk-field-content">{{ form_widget(form) }}</div>
    {{ form_help(form) }}
    {{ form_errors(form) }}
</div>
```

## Differences and gaps
- Errors, help text and required state will be linked with `aria-describedby` and `aria-invalid`.
- A hidden input is editable by the user. Do not use it for owner, tenant or price values; set those on the server.
- The deprecated `Placeholder` field is dropped; use Schema's `Text`. `MultiSelect` is dropped; use `multiple()`.
- Content fakers for editor fields are deferred with the [editors](editors.md).
- Hint actions are Action components placed in the `afterLabel()` slot.
- Labels will be escaped. Raw HTML labels are dropped.
