# Validation

Context: Form · Phase: 2 · Status: planned

## Filament concept
Each field collects rules, messages and attribute names; hidden fields are skipped; errors appear in the field wrapper. Sources: `forms/validation.md`.

## Laravel mechanics
Rules are Laravel rule strings, objects or closures, validated by the Livewire validator under the field's state path. `unique` and `exists` query a table or an Eloquent model.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `Rule` (value objects) | Closed set of framework-free rules: required, length, range, pattern, comparison, ... |
| Domain | `CustomRule(string $id)` | The one extension point: names a rule registered by the host |
| Domain | `RuleSet` | Rules and custom messages of one value; reused by Table editable columns and Transfer import |
| Application | `Port\ValueValidator` | `validate(value, RuleSet, context)`: errors for one value |
| Application | `ValueLookup` (**proposed port**) | Scoped "is this value taken / present" |
| Infrastructure | `Doctrine\DoctrineValueLookup` | Bound-parameter query with scope |
| UI | `Validation\ConstraintRegistry` | Turns rules into Validator constraints; holds the host's constraints by id |
| UI | `Validation\SymfonyValueValidator` | Implements `ValueValidator`; in UI because it needs the registry |
| UI | `Builder\Field` rule methods | Fluent declaration |

### Mapping
| Beacon method | Symfony constraint |
|---|---|
| `required()` | `NotBlank` (`IsTrue` for a required boolean) |
| `length()`, `minLength()`, `maxLength()` | `Length`; `Count` for lists |
| `minValue()`, `maxValue()`, `multipleOf()` | `Range`, `DivisibleBy` |
| `email()`, `url()`, `ip()`, `uuid()`, `ulid()`, `json()` | `Email`, `Url`, `Ip`, `Uuid`, `Ulid`, `Json` |
| `regex()`, `notRegex()`, `alpha()` and similar | `Regex` |
| `in()`, `notIn()` | `Choice`; custom for negation |
| `enum()` | `Choice` or the enum form type |
| `same()`, `different()`, `gt()`, `lt()`, `after()`, `before()` | Comparison constraint, resolved from submitted data by a form-level check |
| `requiredIf()`, `requiredWith()`, `prohibitedIf()` and similar | Form-level callback |
| `distinct()` | Collection-level check on the repeater |
| `currentPassword()` | `UserPassword` |
| `unique()`, `exists()` | Custom constraint over `ValueLookup`, or `UniqueEntity` |
| `rule(string $id)` | `CustomRule`; the registry supplies the constraint or callback. An unknown id throws |

Relative paths in comparisons will resolve from the field's position, so they work in rows. Without `required()`, an empty value will pass optional rules. Non-dehydrated visible fields stay validated unless `validatedWhenNotDehydrated(false)`.

## Usage
```php
TextInput::make('slug')->required()->maxLength(64)->regex('/^[a-z0-9-]+$/')
    ->validationMessages(['regex' => 'Use lowercase letters, digits and dashes.']);

TextInput::make('password')->password()->minLength(12)->rule('not_compromised_password'); // registered in the constraint registry

DatePicker::make('ends_on')->after('starts_on');
```

## Differences and gaps
- Pipe-separated rule strings and table names are dropped.
- Uniqueness checks will respect the same scope as the host's queries and will ignore the current object only when given its identifier by the server. A database unique index is still needed against races.
- Constraints already declared on the bound class will also apply.
- Messages will go through the Translator. HTML error messages are dropped.
- `showAllValidationMessages()` will be kept; the default shows the first error.
- `UniqueEntity` on form data that is not an entity depends on the installed version (unverified).
- `activeUrl`, `macAddress` and `prohibits` shortcuts are deferred; use `rule()`.
- Symfony constraint objects never enter a definition. The registration API is not designed.
- Submitted option values are checked as described in [option fields](option-fields.md).
