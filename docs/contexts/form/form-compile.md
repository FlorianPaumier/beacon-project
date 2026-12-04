# Form compile

Context: Form · Phase: 2 · Status: spike

## Filament concept
The schema itself fills, validates and returns form data, and saves related records. Sources: `forms/form-fields-overview.md`, `forms/state-management.md`, `forms/schemas-livewire-integration.md`.

## Laravel mechanics
A Livewire component uses a schema trait, calls `fill()` on mount and `getState()` on submit. Rules go to the Livewire validator; relations are saved through Eloquent hooks on fields and layouts.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `FormDefinition` | Fields found in a schema, with paths and policies |
| Application | `CollectFields` | Applies visibility and disabling before compile |
| Application | `PrepareFormData` | Initial values, then dehydration of submitted data |
| UI | `FormType\SchemaFormType` | Builds a Symfony Form from the definition |
| UI | `FormType\FieldCompiler` (tagged services) | Field definition to type, options, constraints, transformers |
| UI | `FormType\SymfonyModalFormFactory` | Implements Action's `ModalFormFactory`; no Symfony type in the port signature |
| UI | `Live\FormHost` (trait) | Wraps `ComponentWithFormTrait` for the root component |

[ADR 0002](../../architecture/decisions/0002-symfony-form-compile.md) fixes that the compiler lives in `Form/UI/FormType`.

### Steps
1. Build the schema and keep visible fields.
2. Add one form child per field. Layouts without a state path add nothing; a state path adds a nested compound child.
3. On submit, Symfony Form will transform and the Validator will check.
4. `PrepareFormData` will apply Schema's dehydration policy and return clean data.
5. The caller persists. Form will not flush on its own.

### Relations
- Related values will be mapped through the property path of the form data, backed by Doctrine associations.
- Collections will use `by_reference: false` with adders and removers; `orphanRemoval` is set on the entity where wanted.
- A layout bound to one related object (Filament's layout `relationship()`) will compile to a nested compound child with a `data_class`. When its condition is false, removal must be declared explicitly.
- Choosing related records is covered by [option fields](option-fields.md).

## Usage
```php
use Devgeek\BeaconAdmin\Form\UI\Builder\TextInput;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;

public function form(Schema $schema): Schema
{
    return $schema->statePath('data')->components([
        TextInput::make('title')->required(),
        Group::make()->statePath('profile')->schema([TextInput::make('bio')]),
    ]);
}
```

```twig
{{ form_start(form, {attr: {'data-action': 'live#action:prevent', 'data-live-action-param': 'save'}}) }}
    <twig:Beacon:Schema :schema="this.schema('form')" :form="form" />
{{ form_end(form) }}
```
The `LiveAction` wiring syntax is unverified.

## Differences and gaps
- Binding directly to a Doctrine entity changes it before validation. Whether pages bind to entities or to arrays or DTOs is open and should be decided in the spike.
- `getStateOnly()` and `getStateExcept()` are dropped; filter the returned array.
- Automatic relation saving hooks on fields are dropped in favour of data mapping.
- Mutate-before-fill, create and save hooks will live in the host's use case.
- Behaviour with no Form equivalent will need custom types or form events.
- Spike: dependent fields, and recompilation after a visibility change.
