# Custom components

Context: Schema · Phase: 1 · Status: partly built

## Filament concept
Users extend schemas with a template, an embedded interactive component, or their own component class with configuration methods and child slots. Sources: `forms/custom-components.md`.

## Laravel mechanics
`View` renders Blade with every public method as a variable. `Livewire` mounts a nested component. Custom classes are built through the container, set `$view`, and may expose methods to JavaScript with `#[Exposed]`.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `ComponentDefinition` | Contract every custom definition implements |
| Domain | `ViewDefinition` | Template name and data for one-off views |
| UI | `Builder\Component` | Base class to subclass; `toDefinition()` is required |
| UI | `Builder\View` | Quick option without a new class |
| UI | `Twig\SchemaComponent` | Renders the template named by the definition |
| UI (console) | `make:beacon:schema-component` | MakerBundle generator (name proposed) |

### A custom component
It will consist of a `final readonly` definition, a builder with `make()`, and a Twig component. Values may be literals or closures. The template will receive only the definition, resolved values, state access and attributes, not every public method.

### Child slots
A custom builder will declare slot names and fill them with `childComponents($components, 'footer')`. The tree walker will treat all slots alike for keys, visibility and lookup.

## Usage
```php
use Devgeek\BeaconAdmin\Schema\UI\Builder\Component;

class Chart extends Component
{
    private string|\Closure|null $heading = null;

    public static function make(string $key): static
    {
        return (new static())->key($key);
    }

    public function heading(string|\Closure $heading): static
    {
        $this->heading = $heading;

        return $this;
    }

    public function toDefinition(): ChartDefinition
    {
        return new ChartDefinition($this->getComponentKey(), $this->heading);
    }
}
```

```twig
<div class="bk-component">
    <h3>{{ component.heading }}</h3>
    {{ beacon_slot(component, 'default') }}
</div>
```
`getComponentKey()` and `beacon_slot()` are proposed names. The constructor shape of the base builder is not fixed.

## Differences and gaps
- Builders are not services. A component needing a service will receive it in a closure, resolved by type.
- Generic JavaScript-callable methods are dropped. Interactive behaviour will use a named `LiveAction` on the host, or a dedicated LiveComponent rendered from the template.
- A nested LiveComponent will receive serializable values only, and must reload and authorize any record itself. It will not see live parent state.
- Publishing and overriding package views will be done with standard Twig bundle overrides.
- Custom browser code will be a Stimulus controller in TypeScript. How host applications and plugins ship controllers is not designed yet.
- Custom input fields belong to [Form custom fields](../form/custom-fields.md).
- Twig output stays auto-escaped; `raw` on user data is not allowed.
- Built in 0.3: `Builder\Component` (abstract; `childComponents($components, ChildSlot)`, and `resolveKey()` for the key to give the definition), `TemplateRenderer` (abstract renderer: visibility, id, slots; the host supplies `supports()`, `template()` and `values()`), and `Builder\View` with `ViewDefinition` and `ViewRenderer` for one-off templates. The template receives `component` (the definition), `id`, `values` and `slots` (`{{ slots.default }}`, safe markup by slot name, no `|raw`). `toDefinition()` takes the optional `?ComponentKey $fallbackKey`, as `DefinesComponent` requires, which the usage sample above omits. Slots are the three of `ChildSlot` (default, header, footer): free slot names are not built. `beacon_slot()`, `Twig\SchemaComponent`, state access in templates and `make:beacon:schema-component` are not built; a renderer extending `TemplateRenderer` replaces `SchemaComponent`.
