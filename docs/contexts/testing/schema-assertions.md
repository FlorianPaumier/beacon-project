# Schema and form assertions

Context: Testing · Phase: 5 (basics: 1) · Status: built (0.3) for the basics; the rest is planned

## Filament concept
Fill a form, then assert state, errors, which components exist and how they behave, including wizards and repeaters. Sources: `core/testing-schemas.md`.

## Laravel mechanics
Livewire macros from the forms, schemas and infolists packages read `Schema` objects on the component. Several schemas are selected by name. `Repeater::fake()` and `Builder::fake()` replace UUID item keys with numbers.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| UI | `SchemaAssertions` | Trait used by `PageTester` |
| UI | `SchemaInspector` | Rebuild the page's schema definition for the current state |
| Infrastructure | `SequentialItemKeys` | Deterministic repeater item keys in tests |

### Methods

| Group | Methods |
|---|---|
| State | `fillForm(array $state, ?string $form = null)`, `assertStateSet(array\|Closure $state, ?string $schema = null)` |
| Errors | `assertHasFormErrors(array $keys = [], ?string $form = null)`, `assertHasNoFormErrors(...)` |
| Existence | `assertComponentExists(string $key, ?Closure $check = null)`, `assertComponentDoesNotExist(string $key)` |
| Behaviour | `assertComponentVisible`, `assertComponentHidden`, `assertFieldEnabled`, `assertFieldDisabled`, `assertFieldReadOnly` |
| One component | `assertComponentStateSet(string $key, mixed $state)` |
| Wizard | `goToWizardStep(int $step)`, `goToNextWizardStep()`, `goToPreviousWizardStep()`, `assertWizardCurrentStep(int $step)` |

Rules:
- `fillForm` must go through the same live update path as a browser, so dependent fields rebuild between values. Values will be applied in the given order.
- The check closure receives the Domain definition, not a builder. It returns `bool`; the helper fails when it returns `false`.
- A closure passed to `assertStateSet` receives the state array and must assert inside.
- Errors are matched by field state path, and optionally by constraint class. This replaces Filament's rule names.
- One set of component assertions serves forms and read-only entries. There are no separate infolist helpers.
- Actions inside a schema are tested with [action assertions](action-assertions.md).

## Usage

```php
$this->beaconPage(CreatePost::class)
    ->fillForm(['title' => 'Hello World'])
    ->assertStateSet(['slug' => 'hello-world'])
    ->assertFieldDisabled('slug')
    ->assertComponentHidden('internal_notes')
    ->call('create')
    ->assertHasNoFormErrors();

$this->beaconPage(CreatePost::class)
    ->fillForm(['title' => ''])
    ->call('create')
    ->assertHasFormErrors(['title' => NotBlank::class]);
```

## Differences and gaps
- Forms compile to Symfony Form ([ADR 0002](../../architecture/decisions/0002-symfony-form-compile.md), proposed). Mapping state paths to form error paths, especially in repeaters, depends on the spike.
- `SchemaInspector` must reach a page's schema without making it a public live method. How is not designed.
- Component state before and after transformation (`rawState`) is not exposed separately until Form defines it.
- The older per-field and per-entry action helpers are dropped in favour of the single action API.
- Key-based assertions require stable keys; position-derived keys make tests fragile.
- Nested repeaters are deferred, and so are their helpers.
- Built in 0.3: the phase-1 basics, as the traits `Testing\UI\AssertsSchemas` and `Testing\UI\RendersDefinitions` for a `KernelTestCase`. They take a `SchemaDefinition` and, for visibility and text, an optional `EvaluationContext`: `assertComponentExists($schema, $key, ?$check)`, `assertComponentDoesNotExist`, `assertKeysAreUnique`, `assertComponentVisible`, `assertComponentHidden` (a missing key fails both), `assertHeadingShown`, `assertHeadingNotShown`, `assertTextShown`, `assertTextNotShown`, and `renderDefinition()`/`assertRenderFails()`. Visibility and text come from the real render, so closures and hidden ancestors behave as in a page. No `PageTester`, state, errors, fields or wizard helpers yet.

### Not built
The phase 1 basics are complete. The rest is phase 5 with the Testing context, because it needs `PageTester` (phase 4) and Form (phase 2).

| Item | Phase | Reason |
|---|---|---|
| `fillForm`, `assertStateSet`, `assertComponentStateSet` | 5 | Need a page's live state and Form's `rawState` |
| `assertHasFormErrors`, `assertHasNoFormErrors` | 5 | Need Form's mapping from state paths to constraint errors |
| `assertFieldEnabled`, `assertFieldDisabled`, `assertFieldReadOnly` | 5 | Need Form fields; Schema's disabled rule is already decided by `ResolveVisibility` |
| Wizard helpers | 5 | The wizard is a Form feature after phase 2 |
| `SchemaInspector`, `SequentialItemKeys` | 5 | Need a page schema and repeaters |
