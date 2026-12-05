# Component builders

Context: Shared · Phase: 1 · Status: built (0.3)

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
| Domain | `Alignment`, `VerticalAlignment`, `Size`, `IconSize`, `IconPosition`, `FontFamily`, `FontWeight`, `Width`, `SlideOverPosition` | Presentation enums, cases in [Enums](#enums) |
| UI | `Builder/ExtraAttributes` | Allowlist check, merge and escaped printing of extra HTML attributes |
| UI | `Builder/ComponentBuilder` | Abstract base: protected constructor, `setUp()`, `key()`, `when()`, `evaluate`-ready setters |
| UI | `Builder/Concerns/*` | Setter traits listed below |
| Domain | `ButtonDefinition`, `BadgeDefinition`, `ModalDefinition` | Immutable results of `toDefinition()`; a value that may be a closure is typed `X\|\Closure` |
| UI | `Builder/Button`, `Builder/Badge`, `Builder/Modal` | `Button::make('save')->label('Save')->color('danger')->size('sm')->url('/x')->outlined()->disabled()`; `Modal` adds `heading()`, `slideOver()` and `template()` |
| UI | `Render/*`, `Twig/DefinitionExtension` | Render a definition, see [design system](design-system.md#rendering-definitions) |

`make()` is declared by each concrete builder, because signatures differ (a name, a label or nothing). It calls `setUp()` before returning. A subclassable builder that uses `new static()` carries `@phpstan-consistent-constructor`.

### Keys
- A key will be explicit (`->key('billing')`) or derived from the builder name and its position in the parent.
- Position-derived keys break when siblings are reordered. Any component that holds an action or state will need a name-based or explicit key.
- Duplicate keys in one tree will throw. Schema owns the tree, so Schema enforces this.

### Setter traits

| Trait | Setters |
|---|---|
| `CanSetLabel` | `label()`, `hiddenLabel()` |
| `CanSetColor` | `color()`, see [colors](colors.md) |
| `CanSetSize` | `size()` |
| `CanSetIcon` | `icon()`, `iconPosition()`, `iconSize()`, `iconColor()` |
| `CanSetTooltip` | `tooltip()` |
| `CanSetBadge` | `badge()`, `badgeColor()`, `badgeTooltip()` |
| `CanSetPlaceholder` | `placeholder()` |
| `CanSetAlignment` | `alignment()`, `alignStart()`, `alignCenter()`, `alignEnd()`, `verticalAlignment()` |
| `CanSetTypography` | `weight()`, `fontFamily()`, `lineClamp()`, `wrap()` |
| `CanSetWidth` | `width()` |
| `CanBeCopied` | `copyable()`, `copyableState()`, `copyMessage()`, `copyMessageDuration()` |
| `CanSetExtraAttributes` | `extraAttributes(array, bool $merge = false)` |

### Enums
All are string-backed; a setter accepts the enum, its value, or a closure.

| Enum | Cases (value) |
|---|---|
| `Size` | `Small` (`sm`), `Medium` (`md`) |
| `IconSize` | `ExtraSmall` (`xs`), `Small`, `Medium`, `Large`, `ExtraLarge` (`xl`), `DoubleExtraLarge` (`2xl`) |
| `IconPosition` | `Before`, `After` |
| `Alignment` | `Start`, `Center`, `End`, `Justify`, `Between` |
| `VerticalAlignment` | `Start`, `Center`, `End` |
| `FontFamily` | `Sans`, `Serif`, `Mono` |
| `FontWeight` | `Thin`, `ExtraLight` (`extralight`), `Light`, `Normal`, `Medium`, `SemiBold` (`semibold`), `Bold`, `ExtraBold` (`extrabold`), `Black` |
| `Width` | `ExtraSmall` (`xs`) to `SevenExtraLarge` (`7xl`) by `Small`, `Medium`, `Large`, `ExtraLarge`, `TwoExtraLarge` (`2xl`) and so on, then `Prose`, `Full`, `Screen` |
| `SlideOverPosition` | `Start`, `End` |

`TextSize` and `TextWeight` stay in Schema, for its text component.

Traits are UI code. The definitions they compile to will carry the same values as constructor properties. Column spans and ordering are layout rules and belong to Schema. Number, money, date and timezone formats will be bundle configuration read by formatters, not static class state.

## Usage

```php
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

class StatusPill extends ComponentBuilder
{
    use CanSetColor, CanSetIcon, CanSetLabel;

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
- `extraAttributes()` names are checked against an allowlist (`class`, `id`, `role`, `title`, `tabindex`, `lang`, `dir`, `hidden`, `data-*`, `aria-*`): `style`, `on*` handlers and URL attributes such as `href` throw `InvalidArgumentException`. Values must be scalars and are escaped when printed by `ExtraAttributes::toHtml()` or Twig, unlike parts of Filament. `merge: true` keeps earlier attributes and joins the classes; a closure is stored untouched and checked when printed.
- Filament names builder traits and enum contracts alike. Beacon keeps `Has*` for the contracts and names the builder traits `CanSet*`. `CanSetLabel`, `CanSetColor`, `CanSetSize`, `CanSetIcon`, `CanSetTooltip`, `CanSetBadge`, `CanSetPlaceholder`, `CanSetAlignment`, `CanSetTypography`, `CanSetWidth`, `CanBeCopied` and `CanSetExtraAttributes` exist; each other trait arrives with its first component. `Button` uses `CanSetTooltip` and `CanSetBadge`; `Modal` uses `CanSetWidth`; `hiddenLabel()` makes an icon-only button or badge.
