# Component builders

Context: Shared · Phase: 1 · Status: planned

## Filament concept
Every configurable object shares one fluent base: `make()`, a `setUp()` defaults hook, global defaults, macros and reusable setter traits. A second base class adds view rendering. Sources: `core/component-base-and-evaluation.md`, `core/support-core.md`.

## Laravel mechanics
`Component` mixes conditionable, configurable, macroable and tappable traits. `ComponentManager` is a scoped container binding that stores `configureUsing()` callbacks and runs `setUp()` down the class hierarchy. `ViewComponent` is `Htmlable` and exposes its public methods to a Blade view. Livewire clients are blocked from calling methods that return components.

## Beacon design
Beacon will split Filament's one object into three: a mutable builder, an immutable definition and a Twig or Live component that renders it ([ADR 0003](../../architecture/decisions/0003-domain-ui-split.md)).

| Layer | Class | Role |
|---|---|---|
| Domain | `ComponentKey` | Stable, serializable identifier used to find a component on the next request |
| Domain | `Label` | Literal or translatable text, see [labels](labels-and-translations.md) |
| Domain | `Alignment`, `VerticalAlignment`, `Size`, `TextSize`, `IconSize`, `IconPosition`, `FontFamily`, `FontWeight`, `Width`, `SlideOverPosition` | Presentation enums |
| UI | `Builder/ComponentBuilder` | Abstract base: protected constructor, `setUp()`, `key()`, `when()`, `evaluate`-ready setters |
| UI | `Builder/Concerns/*` | Setter traits listed below |

`make()` will be declared by each concrete builder, because signatures differ (a name, a label or nothing). It will call `setUp()` before returning.

### Keys
- A key will be explicit (`->key('billing')`) or derived from the builder name and its position in the parent.
- Position-derived keys break when siblings are reordered. Any component that holds an action or state will need a name-based or explicit key.
- Duplicate keys in one tree will throw. Schema owns the tree, so Schema enforces this.

### Setter traits

| Trait | Setters |
|---|---|
| `HasLabel` | `label()`, `hiddenLabel()` |
| `HasColor` | `color()`, see [colors](colors.md) |
| `HasIcon` | `icon()`, `iconPosition()`, `iconSize()`, `iconColor()` |
| `HasTooltip` | `tooltip()` |
| `HasBadge` | `badge()`, `badgeColor()`, `badgeTooltip()` |
| `HasPlaceholder` | `placeholder()` |
| `HasAlignment` | `alignment()`, `alignStart()`, `alignCenter()`, `alignEnd()`, `verticalAlignment()` |
| `HasTypography` | `weight()`, `fontFamily()`, `lineClamp()`, `wrap()` |
| `HasWidth` | `width()` |
| `CanBeCopied` | `copyable()`, `copyableState()`, `copyMessage()`, `copyMessageDuration()` |
| `HasExtraAttributes` | `extraAttributes(array, bool $merge = false)` |

Traits are UI code. The definitions they compile to will carry the same values as constructor properties. Column spans and ordering are layout rules and belong to Schema. Number, money, date and timezone formats will be bundle configuration read by formatters, not static class state.

## Usage

```php
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

class StatusPill extends ComponentBuilder
{
    use HasColor, HasIcon, HasLabel;

    public static function make(string $name): static
    {
        $builder = new static($name);
        $builder->setUp();

        return $builder;
    }

    protected function setUp(): void
    {
        $this->color('gray');
    }

    public function toDefinition(): StatusPillDefinition { /* ... */ }
}

$definition = StatusPill::make('status')->label('Status')->toDefinition();
```

`StatusPill` and its definition are examples of user code, not bundle classes.

## Differences and gaps
- **Global defaults** (`configureUsing`) are not in v0.1. They rely on mutable static or request-scoped state, and builders are not services. Users will subclass instead. A tagged configurator applied while a page builds its schema is a possible later design; it is deferred.
- **Macros** are dropped. Subclassing is typed and visible to static analysis.
- **Trait lifecycle hooks** (`callHook`) are dropped. Contexts will use explicit methods or events.
- **Views on the base object** are dropped. Builders will not render, and no public method will be exposed to a template automatically. Replacing a template is done on the Twig component, see [design system](design-system.md).
- `extraAttributes()` values will be escaped by Twig, unlike parts of Filament. Attribute names are still developer-trusted: never build them from user input.
- Builder trait names such as `HasLabel` collide with the enum contracts of the same name. Keep them in different namespaces, or rename the traits before implementation.
