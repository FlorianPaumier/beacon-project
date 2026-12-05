# Value evaluation

Context: Shared · Phase: 1 · Status: built (0.3)

## Filament concept
Most settings accept a literal or a closure. The closure declares what it needs as parameters and the framework injects them. Sources: `core/utility-injection.md`, `core/component-base-and-evaluation.md`.

## Laravel mechanics
`EvaluatesClosures::evaluate()` resolves each parameter by name, then caller-provided type, then family defaults, then the component itself, then the service container (never an unbound Eloquent model), then the default value or null. Otherwise it throws `BindingResolutionException`. Common names include `$livewire`, `$record`, `$state`, `$get`, `$set`, `$operation`.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `EvaluationContext` | Immutable bag of named values and typed objects supplied by the caller |
| Domain | `UnresolvableParameter` | Exception naming the component key, parameter and declared type |
| Application | `Port/ValueEvaluator` | `evaluate(mixed $value, EvaluationContext $context): mixed` |
| Application | `Port/ServiceArgumentResolver` | Offer a service for a declared type |
| Infrastructure | `ArgumentResolverChain` | Implements `ValueEvaluator`, modelled on controller argument resolvers |
| Infrastructure | `LocatorServiceArgumentResolver` | Implements `ServiceArgumentResolver` over a service locator |

### Resolution order
Only `\Closure` instances will be evaluated. Strings and arrays that look callable are returned unchanged.

| Step | Source | Condition |
|---|---|---|
| 1 | Typed objects in the context | Parameter has a class type that matches an entry; when several match and none is exact, the parameter is ambiguous: a named value (step 2) may still resolve it, else `UnresolvableParameter` |
| 2 | Named values in the context | Parameter name matches; the value may be `null`; a declared type must accept it |
| 3 | `ServiceArgumentResolver` | Parameter has a class type the locator offers |
| 4 | Parameter default | A default exists |
| 5 | `null` | The type is nullable and not `mixed` (`?Foo`, `?int`); `mixed` and untyped parameters never fall back to `null` |
| 6 | Throw `UnresolvableParameter` | Everything else |

Scalar types never match at step 1. Union and intersection types will throw unless a name matches; this can be relaxed later.

A name may map to a lazy supplier, so costly values are computed only when a closure asks for them.

### Names
Shared defines the mechanism only. Each context adds names to the context it passes in.

| Name | Supplied by |
|---|---|
| `$component` and other self names (`$column`, `$action`, `$filter`) | The owning context |
| `$record`, `$state`, `$rawState`, `$get`, `$set`, `$operation`, `$old`, `$parentRepeaterItemIndex` | Schema |
| `$data`, `$arguments`, `$selectedRecords` | Action |
| `$column`, `$table`, row position | Table |
| `$options`, `$originalData` | Transfer |

### When evaluation happens
Builders will store closures untouched in definitions. A use case or a UI component holding the evaluator resolves them at render or execution time. Builders and definitions never call a container. Definitions are rebuilt on every request and never serialized.

### Which services are injectable
The locator holds only the services listed under `beacon_admin.closure_services`. A private service that did not opt in cannot be injected. Doctrine entities are never created or fetched by the resolver: a record is injected only when the caller supplies it.

## Usage

```php
// A closure declares what it needs; a service is injected by type.
->label(fn (?Invoice $record, TranslatorInterface $translator) => $record?->number
    ?? $translator->trans('invoice.new'))
```

```php
$label = $evaluator->evaluate(
    $definition->label,
    EvaluationContext::empty()
        ->withTyped($invoice)          // matches `?Invoice $anyName`
        ->withNamed('record', $invoice),
);
```

`Invoice` is a host application class. `TranslatorInterface` must be in the locator for this to work.

## Differences and gaps
- **Order differs from Filament**: Beacon resolves by type first, then by name, as [layers](../../architecture/layers.md) states. Ported closures that rely on a name winning over a type may receive another value.
- Two context objects of the same class would be ambiguous at step 1. `withTyped()` will keep one entry per class, so callers pass the second one by name with a distinct type, or by name only.
- There is no request-wide container fallback.
- The host page component will not be injected by default. Closures should depend on state accessors, not on the delivery mechanism.
- Evaluation errors appear only when the closure first runs. Tests must render every branch they care about.
- Closures run during rendering, possibly once per row. Keep them cheap; per-request memoisation is not designed yet.
