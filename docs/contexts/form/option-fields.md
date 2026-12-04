# Option fields

Context: Form · Phase: 2 · Status: spike

## Filament concept
Fields that pick from a list: select (native or searchable, single or multiple), radio, checkbox list, toggle buttons, polymorphic select and table-based pickers. Sources: `forms/selects.md`, `forms/hidden-and-misc-fields.md`.

## Laravel mechanics
Options are arrays, enums, closures or an Eloquent relation with a title column. A JavaScript select calls Livewire methods for search and labels. The `in` rule is derived from options; relations sync after save. Modals create or edit an option.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `Option` | Value, label (blank rejected), disabled flag, group |
| Domain | `OptionSource` | Closed: `StaticOptions(list<Option>)`, `EnumOptions`, `ProvidedOptions(labeller)` |
| Domain | `OptionLimit` | At least 1, at most the configured hard maximum |
| Domain | `OptionsQuery`, `OptionsPage` | Search term (capped length), page (at least 1), `OptionLimit`; result with a "more" flag |
| Domain | `SelectedValues` | Values to look up, at most `maxItems` or the hard maximum |
| Domain | `SelectDefinition`, `RadioDefinition`, `CheckboxListDefinition`, `ToggleButtonsDefinition` | Field definitions |
| Application | `OptionsProvider` (port) | `search(OptionsQuery)` and `findByValues(values)` |
| Application | `SearchOptions` | Permission check, bounds, then the provider |
| Infrastructure | `Doctrine\DoctrineOptionsProvider`, `ArrayOptionsProvider` | Adapters |
| UI | `Builder\Select`, `Radio`, `CheckboxList`, `ToggleButtons` | Fluent builders |
| UI | `FormType\ChoiceCompiler` | `ChoiceType` or enum type; autocomplete through `ux-autocomplete` |
| UI | `Controller\OptionSearchController` or a `LiveAction` | Search requests |

### Explicit labels
- A static list is written `[value => label]` and compiles to `StaticOptions`. Enum lists compile to `EnumOptions`; records to `ProvidedOptions`. There is no other source.
- Records and enum cases will need `optionLabel()` (or, for enums, a label contract implemented by the enum). Without one, compiling will throw.
- Beacon will never guess a label from an entity property, `__toString()`, a column name or an enum case name. The compiler will always set the choice label itself.

### Bounded queries
- Every query will have a limit: 50 by default, with a configured hard maximum that a field cannot exceed.
- `preload()` loads at most one limit; if more exist, the field must be searchable or the build fails loudly rather than silently truncating.
- Search will bind parameters, escape wildcards, search only declared fields, and cap term length. Requests are debounced.
- `findByValues()` takes `SelectedValues`, so it cannot exceed the field's `maxItems()` or the hard maximum.
- Submitted values will be validated by looking them up through the same scoped query, not only against the first page. Disabled options are refused.

## Usage
```php
Select::make('status')->options(['draft' => 'Draft', 'published' => 'Published'])->required();

Select::make('author')
    ->entity(User::class)
    ->optionLabel(fn (User $user): string => $user->getDisplayName())
    ->searchable(['displayName', 'email'])
    ->scope(ActiveAuthors::class)
    ->limit(25);

CheckboxList::make('roles')->entity(Role::class)
    ->optionLabel(fn (Role $role): string => $role->getName())
    ->maxItems(10);
```
`entity()` and `scope()` are proposals. The definition holds only the scope's class string (or storage-neutral criteria). `ActiveAuthors` implements a scope interface of the Doctrine adapter, in `Form/Infrastructure`; no Doctrine type reaches UI or Domain.

### Features
Planned: `multiple()`, `native()`, `searchable()`, `placeholder()`, `disableOptionWhen()`, `descriptions()`, `columns()`, `inline()`, `grouped()`, `boolean('Yes', 'No')`, `minItems()`, `maxItems()`, `bulkToggleable()`, colors, icons.

## Differences and gaps
- Option search is a public endpoint: it will sit behind the firewall, resolve the field from a server-built schema by key, and check `Authorizer`. The client will never name a class, field or label.
- HTML option labels (`allowHtml()`) are dropped.
- Creating or editing an option in a modal is deferred; it will be an Action using `ModalFormFactory`, with its own permission check on the selected object.
- Polymorphic select, pivot data, drag reordering and table-based pickers are deferred. A table picker cannot live here, since Form may not use Table.
- Relations persist through Doctrine data mapping.
- Spike: a dependent select keeps its value after a failed submit.
- Custom search URLs with `ux-autocomplete` are unverified.
